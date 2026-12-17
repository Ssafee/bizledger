<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Customer;
use App\Models\FbrConnection;
use App\Models\FbrSubmission;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\TaxRate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class FbrTest extends TestCase
{
    use RefreshDatabase;

    private const NUMBER = '1234567DI1747119701593';

    /** What the faked gateway answers to an invoice call. */
    private mixed $answer = null;

    private int $posts = 0;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        Http::fake([
            '*/pdi/v1/provinces' => Http::response([['stateProvinceCode' => 8, 'stateProvinceDesc' => 'SINDH'], ['stateProvinceCode' => 7, 'stateProvinceDesc' => 'PUNJAB']]),
            '*/pdi/v1/transtypecode' => Http::response([['transactioN_TYPE_ID' => 75, 'transactioN_DESC' => 'Goods at standard rate (default)']]),
            '*/pdi/v2/HS_UOM*' => Http::response([['uoM_ID' => 77, 'description' => 'Numbers, pieces, units']]),
            '*/di_data/*' => function ($request) {
                $this->posts += (int) str_contains($request->url(), '/di/post'); // calls that throw are not in Http::recorded()

                return is_callable($this->answer) ? ($this->answer)() : $this->answer;
            },
        ]);
        $this->answer = self::valid();
    }

    private static function valid()
    {
        return Http::response(['invoiceNumber' => self::NUMBER, 'dated' => '2025-05-13 12:01:41', 'validationResponse' => ['statusCode' => '00', 'status' => 'Valid', 'error' => '', 'invoiceStatuses' => []]]);
    }

    private function fbrCompany(array $connection = [], bool $allowed = true): Company
    {
        $company = $this->company(['strn' => '0000000000000', 'federal_sales_tax_enabled' => true, 'address' => '1 Test Road', 'province' => 'Punjab']);
        $company->forceFill(['fbr_allowed' => $allowed])->save();
        $this->in($company, function () use ($connection) {
            FbrConnection::create($connection + ['is_enabled' => true, 'environment' => 'production', 'seller_registration' => '1234567',
                'sandbox_token' => 'sandbox-secret', 'production_token' => 'live-secret']);
            $rate = ['jurisdiction' => 'Pakistan', 'effective_from' => '2020-01-01'];
            TaxRate::create($rate + ['name' => 'GST', 'tax_type' => TaxRate::FEDERAL, 'rate' => '18']);
            TaxRate::create($rate + ['name' => 'Further', 'tax_type' => TaxRate::FURTHER, 'rate' => '4']);
        });

        return $company;
    }

    private function buyer(Company $company, array $attributes = []): Customer
    {
        return $this->customer($company, $attributes + ['name' => 'Buyer', 'ntn' => '7654321-0', 'billing_address' => '2 Buyer Road', 'province' => 'Sindh', 'fbr_registration_type' => 'Registered']);
    }

    private function line(Company $company, array $overrides = []): array
    {
        return $overrides + ['name' => 'Sheet', 'quantity' => '2', 'unit_price' => '100', 'discount_type' => 'fixed', 'discount_value' => '10',
            'tax_rate_id' => $this->in($company, fn () => TaxRate::where('name', 'GST')->value('id')),
            'hs_code' => '6302.2100', 'fbr_uom' => 'Numbers, pieces, units', 'fbr_sale_type' => 'Goods at standard rate (default)'];
    }

    private function taxInvoice(Company $company, array $overrides = [], array $line = []): Invoice
    {
        return $this->invoice($company, [$this->line($company, $line)], $overrides + ['invoice_type' => 'sales_tax'], $this->buyer($company));
    }

    public function test_only_the_super_admin_can_switch_fbr_on_and_off(): void
    {
        $company = $this->fbrCompany(allowed: false);
        $owner = $this->owner($company);
        foreach (['/app/fbr', '/app/fbr/guide', '/app/fbr/units'] as $url) {
            $this->actingAs($owner)->get($url)->assertForbidden();
        }
        $this->get('/app/dashboard')->assertDontSee('FBR Integration');
        $this->patch("/admin/companies/{$company->id}/fbr", ['allowed' => 1])->assertForbidden();
        $this->put('/app/company/profile', ['name' => 'X', 'fbr_allowed' => 1]);
        $this->assertFalse($company->fresh()->fbr_allowed);

        $admin = $this->admin();
        $this->actingAs($admin)->patch("/admin/companies/{$company->id}/fbr", ['allowed' => 1])->assertSessionHas('success');
        $this->get("/admin/companies/{$company->id}")->assertOk()->assertSee('Real invoices go to FBR')->assertDontSee('live-secret');
        $this->assertDatabaseHas('activity_logs', ['company_id' => $company->id, 'action' => 'FBR integration allowed']);
        $this->actingAs($owner->fresh())->get('/app/fbr')->assertOk()->assertSee('FBR Integration');

        // Switched off: new invoices still save, and nothing goes to FBR.
        $this->actingAs($admin)->patch("/admin/companies/{$company->id}/fbr", ['allowed' => 0]);
        $this->assertNull($this->taxInvoice($company->fresh())->fbr_status);
        $this->assertSame(0, $this->posts);
    }

    public function test_owner_connects_and_tokens_stay_secret(): void
    {
        $company = $this->fbrCompany();
        $this->in($company, fn () => FbrConnection::query()->delete());
        $form = ['is_enabled' => 1, 'environment' => 'sandbox', 'seller_registration' => '1234567-8', 'auto_submit' => 1];
        $this->actingAs($this->owner($company))->put('/app/fbr', $form)->assertSessionHasErrors('sandbox_token');
        $this->put('/app/fbr', ['sandbox_token' => 'Bearer my-secret'] + $form)->assertSessionHasNoErrors()->assertSessionHas('success');
        $row = DB::table('fbr_connections')->where('company_id', $company->id)->first();
        $this->assertSame('1234567', $row->seller_registration);
        $this->assertStringNotContainsString('my-secret', $row->sandbox_token);
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/pdi/v1/provinces') && $r->hasHeader('Authorization', 'Bearer my-secret'));

        // An empty box keeps the saved token; the page and the log never show it.
        $this->put('/app/fbr', $form)->assertSessionHasNoErrors();
        $this->assertSame('my-secret', $this->in($company, fn () => FbrConnection::first()->sandbox_token));
        $this->get('/app/fbr')->assertOk()->assertDontSee('my-secret');
        $this->assertStringNotContainsString('my-secret', DB::table('activity_logs')->get()->toJson());
        $this->put('/app/fbr', ['sandbox_token' => 'leaky one', 'environment' => 'x'] + $form)->assertSessionHasErrors();
        $this->assertStringNotContainsString('leaky one', json_encode(session()->all()));

        $this->delete('/app/fbr')->assertSessionHas('success');
        $this->assertNull(DB::table('fbr_connections')->where('company_id', $company->id)->value('sandbox_token'));
    }

    public function test_issuing_registers_the_invoice_with_the_right_data(): void
    {
        $company = $this->fbrCompany();
        $invoice = $this->taxInvoice($company, ['apply_further_tax' => 1]);

        // 200 - 10 = 190; 18% = 34.20; further 4% = 7.60.
        $this->assertSame(['41.80', '231.80'], [$invoice->tax_total, $invoice->grand_total]);
        $this->assertSame(['sent', self::NUMBER], [$invoice->fbr_status, $invoice->fbr_invoice_number]);
        Http::assertSent(function ($request) {
            if (! str_ends_with($request->url(), 'https://gw.fbr.gov.pk/di_data/v1/di/postinvoicedata')) {
                return false;
            }
            $d = $request->data();
            $this->assertTrue($request->hasHeader('Authorization', 'Bearer live-secret'));
            $this->assertSame(['Sale Invoice', today()->toDateString(), '1234567', 'PUNJAB', '7654321', 'SINDH', 'Registered'],
                [$d['invoiceType'], $d['invoiceDate'], $d['sellerNTNCNIC'], $d['sellerProvince'], $d['buyerNTNCNIC'], $d['buyerProvince'], $d['buyerRegistrationType']]);
            $this->assertArrayNotHasKey('scenarioId', $d);
            $this->assertEquals(['6302.2100', '18%', 2, 190, 34.2, 7.6, 10, 231.8, 'Goods at standard rate (default)'], [
                $d['items'][0]['hsCode'], $d['items'][0]['rate'], $d['items'][0]['quantity'], $d['items'][0]['valueSalesExcludingST'],
                $d['items'][0]['salesTaxApplicable'], $d['items'][0]['furtherTax'], $d['items'][0]['discount'], $d['items'][0]['totalValues'], $d['items'][0]['saleType'],
            ]);

            return true;
        });
        // The new product remembers its FBR details.
        $this->assertSame('6302.2100', $this->in($company, fn () => Product::first()->hs_code));
        $this->getJson('/app/products/search?q=sheet')->assertJson([['hs_code' => '6302.2100', 'fbr_uom' => 'Numbers, pieces, units']]);

        $this->get("/app/invoices/{$invoice->id}")->assertOk()->assertSee(self::NUMBER);
        $this->get("/app/invoices/{$invoice->id}/print")->assertOk()->assertSee(self::NUMBER)->assertSee('FBR QR code')->assertSee('Further tax');
        $this->get("/app/invoices/{$invoice->id}/pdf")->assertOk();
        $this->post("/app/fbr/invoices/{$invoice->id}/send")->assertSessionHasErrors('fbr');
        $this->assertSame(1, $this->posts);
    }

    public function test_missing_details_stop_issuing_but_not_drafts_or_commercial_invoices(): void
    {
        $company = $this->fbrCompany();
        $customer = $this->customer($company, ['ntn' => null, 'fbr_registration_type' => null]);
        $bad = [$this->line($company, ['hs_code' => null])];
        $this->actingAs($this->owner($company))->post('/app/invoices', $this->payload($customer, $bad, ['invoice_type' => 'sales_tax']))
            ->assertSessionHasErrors(['customer_id', 'items.0.hs_code']);
        $this->assertDatabaseCount('invoices', 0);
        $this->assertDatabaseCount('products', 0);
        $this->post('/app/invoices', $this->payload($customer, $bad, ['invoice_type' => 'sales_tax', 'action' => 'draft']))->assertSessionHasNoErrors();
        $this->invoice($company);
        $this->assertSame(0, $this->posts);
        $this->post('/app/invoices', $this->payload($customer, [$this->line($company, ['hs_code' => '63022100'])], ['invoice_type' => 'sales_tax']))->assertSessionHasErrors('items.0.hs_code');
    }

    public static function failures(): array
    {
        $json = fn ($check, $number = null) => fn () => Http::response(array_filter(['invoiceNumber' => $number]) + ['validationResponse' => $check]);

        return [
            'rejected' => [$json(['statusCode' => '01', 'status' => 'Invalid', 'errorCode' => null, 'error' => '', 'invoiceStatuses' => [['itemSNo' => '1', 'errorCode' => '0046', 'error' => 'Provide rate']]]), 'failed', 'Line 1: 0046 Provide rate'],
            'bad token' => [fn () => Http::response(['fault' => ['code' => 900901]], 401), 'failed', 'security token'],
            'never connected' => [fn () => throw new ConnectionException('cURL error 7: Failed to connect'), 'failed', 'Nothing was sent'],
            'timeout' => [fn () => throw new ConnectionException('cURL error 28: timed out'), 'unknown', 'lost before it answered'],
            'server error' => [fn () => Http::response('oops', 500), 'unknown', 'HTTP 500'],
            'not json' => [fn () => Http::response('<html>', 200), 'unknown', 'could not be read'],
            'number but invalid' => [$json(['status' => 'Invalid'], self::NUMBER), 'unknown', self::NUMBER],
            'valid without number' => [$json(['status' => 'Valid']), 'failed', 'without giving a reason'],
        ];
    }

    #[DataProvider('failures')]
    public function test_problems_at_fbr_keep_the_invoice_and_never_invent_a_number(callable $answer, string $status, string $error): void
    {
        $this->answer = $answer;
        $invoice = $this->taxInvoice($this->fbrCompany());
        $this->assertSame(['unpaid', $status, null], [$invoice->status, $invoice->fbr_status, $invoice->fbr_invoice_number]);
        $this->assertStringContainsString($error, $invoice->fbr_error);
        $this->assertSame(1, $this->posts);
        $this->get("/app/invoices/{$invoice->id}")->assertOk();
        $this->get("/app/invoices/{$invoice->id}/print")->assertOk()->assertDontSee('FBR QR code');
    }

    public function test_an_unclear_invoice_is_only_resent_after_the_user_checks_iris(): void
    {
        $company = $this->fbrCompany();
        $this->answer = fn () => Http::response('', 504);
        $first = $this->taxInvoice($company);
        $second = $this->taxInvoice($company);
        $this->answer = self::valid();

        $this->post("/app/fbr/invoices/{$first->id}/send")->assertSessionHasErrors('fbr');
        $this->assertSame(2, $this->posts);
        $this->post("/app/fbr/invoices/{$first->id}/send", ['confirmed_missing' => 1])->assertSessionHas('success');
        $this->assertSame('sent', $first->fresh()->fbr_status);

        $this->put("/app/fbr/invoices/{$second->id}/number", ['fbr_invoice_number' => 'made up'])->assertSessionHasErrors('fbr_invoice_number');
        $this->put("/app/fbr/invoices/{$second->id}/number", ['fbr_invoice_number' => self::NUMBER])->assertSessionHasErrors('fbr_invoice_number'); // already used
        $this->put("/app/fbr/invoices/{$second->id}/number", ['fbr_invoice_number' => '1234567DI1747119701594'])->assertSessionHas('success');
        $this->assertSame('1234567DI1747119701594', $second->fresh()->fbr_invoice_number);
        $this->put("/app/fbr/invoices/{$second->id}/number", ['fbr_invoice_number' => '1234567DI1747119701595'])->assertSessionHasErrors('fbr');
    }

    public function test_an_invoice_being_sent_is_not_sent_again(): void
    {
        $company = $this->fbrCompany(['auto_submit' => false]);
        $invoice = $this->taxInvoice($company);
        $this->assertNull($invoice->fbr_status);
        $invoice->forceFill(['fbr_status' => 'sending', 'fbr_attempted_at' => now()])->save();
        $this->post("/app/fbr/invoices/{$invoice->id}/send", ['confirmed_missing' => 1])->assertSessionHasErrors('fbr');
        $this->travel(5)->minutes(); // the first request died without saving an answer
        $this->post("/app/fbr/invoices/{$invoice->id}/send")->assertSessionHasErrors('fbr');
        $this->assertSame(0, $this->posts);
        $this->get("/app/invoices/{$invoice->id}")->assertSee('Answer unclear');
    }

    public function test_a_registered_invoice_needs_confirmation_before_cancelling(): void
    {
        $invoice = $this->taxInvoice($this->fbrCompany());
        $this->patch("/app/invoices/{$invoice->id}/cancel")->assertSessionHasErrors('invoice');
        $this->patch("/app/invoices/{$invoice->id}/cancel", ['reversed_at_fbr' => 1])->assertSessionHasNoErrors();
        $this->assertSame('cancelled', $invoice->fresh()->status);
    }

    public function test_sandbox_tests_never_mark_an_invoice_as_registered(): void
    {
        $company = $this->fbrCompany(['environment' => 'sandbox']);
        $invoice = $this->taxInvoice($company);
        $this->assertSame(0, $this->posts);
        $this->post("/app/fbr/invoices/{$invoice->id}/sandbox", ['scenario' => 'SN001'])->assertSessionHas('success');
        $this->post('/app/fbr/scenario', ['scenario' => 'SN008', 'json' => json_encode(['sellerNTNCNIC' => '9999999', 'scenarioId' => 'SN001', 'items' => [[]]])])->assertSessionHas('success');
        Http::assertSent(fn ($r) => str_ends_with($r->url(), 'postinvoicedata_sb') && $r['scenarioId'] === 'SN008' && $r['sellerNTNCNIC'] === '1234567' && $r->hasHeader('Authorization', 'Bearer sandbox-secret'));
        $this->assertNull($invoice->fresh()->fbr_status);
        $this->get("/app/invoices/{$invoice->id}/print")->assertDontSee(self::NUMBER);
        $this->assertSame(['SN001', 'SN008'], $this->in($company, fn () => FbrSubmission::orderBy('id')->pluck('scenario')->all()));
        $this->post("/app/fbr/invoices/{$invoice->id}/send")->assertSessionHasErrors('fbr');
        $this->get('/app/fbr')->assertOk()->assertSee('SN028');
    }

    public function test_companies_cannot_reach_each_others_fbr_data(): void
    {
        [$a, $b] = [$this->fbrCompany(['auto_submit' => false]), $this->fbrCompany(['production_token' => 'token-of-b', 'seller_registration' => '7777777'])];
        $invoice = $this->taxInvoice($a);
        $this->actingAs($this->owner($b));
        foreach (['send', 'check', 'sandbox'] as $action) {
            $this->post("/app/fbr/invoices/{$invoice->id}/$action", ['scenario' => 'SN001'])->assertNotFound();
        }
        $this->put("/app/fbr/invoices/{$invoice->id}/number", ['fbr_invoice_number' => self::NUMBER])->assertNotFound();
        $this->get('/app/fbr')->assertOk()->assertSee('7777777')->assertDontSee('1234567');
        $this->taxInvoice($b);
        Http::assertSent(fn ($r) => str_contains($r->url(), '/di/post') && $r->hasHeader('Authorization', 'Bearer token-of-b') && $r['sellerNTNCNIC'] === '7777777');
        Http::assertNotSent(fn ($r) => str_contains($r->url(), '/di/post') && $r->hasHeader('Authorization', 'Bearer live-secret'));
    }

    public function test_check_further_tax_rules_and_pages(): void
    {
        $company = $this->fbrCompany(['auto_submit' => false]);
        $invoice = $this->taxInvoice($company);
        $this->post("/app/fbr/invoices/{$invoice->id}/check")->assertSessionHas('success');
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/validateinvoicedata'));
        $this->assertNull($invoice->fresh()->fbr_status);

        $customer = $this->buyer($company);
        $this->post('/app/invoices', $this->payload($customer, [], ['apply_further_tax' => 1]))->assertSessionHasErrors('apply_further_tax');
        $this->post('/app/invoices', $this->payload($customer, [$this->line($company)], ['invoice_type' => 'sales_tax', 'invoice_date' => '2019-12-31', 'apply_further_tax' => 1]))->assertSessionHasErrors('apply_further_tax');

        $draft = $this->taxInvoice($company, ['action' => 'draft', 'apply_further_tax' => 1]);
        $this->get("/app/invoices/{$draft->id}/edit")->assertOk()->assertSee('6302.2100')->assertSee('Add further tax');
        $this->getJson('/app/fbr/units?hs_code=6302.2100')->assertExactJson(['Numbers, pieces, units']);
        $this->get('/app/fbr/guide')->assertOk()->assertSee('IRIS')->assertSee('PRAL');
        $this->get('/app/products/create')->assertOk()->assertSee('HS code');
        $this->get('/app/customers/create')->assertOk()->assertSee('CNIC');
        $this->get('/app/settings')->assertOk()->assertSee('FBR Integration');
    }

    public function test_exempt_lines_are_sent_without_tax(): void
    {
        $company = $this->fbrCompany();
        $this->actingAs($this->owner($company))->post('/app/invoices', $this->payload($this->buyer($company), [$this->line($company, ['fbr_sale_type' => 'Exempt Goods'])], ['invoice_type' => 'sales_tax']))
            ->assertSessionHasErrors('items.0.tax_rate_id');
        $this->taxInvoice($company, [], ['fbr_sale_type' => 'Exempt Goods', 'tax_rate_id' => null]);
        Http::assertSent(fn ($r) => str_contains($r->url(), '/di/post') && $r['items'][0]['rate'] === 'Exempt' && $r['items'][0]['salesTaxApplicable'] == 0);
    }
}
