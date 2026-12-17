<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\TaxRate;
use App\Support\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TenancyTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_company_cannot_reach_another_companys_records_by_id(): void
    {
        [$a, $b] = [$this->company(), $this->company()];
        $invoice = $this->invoice($b);
        $draft = $this->invoice($b, [], ['action' => 'draft']);
        $this->post("/app/invoices/{$invoice->id}/payments", ['amount' => '50', 'payment_date' => today()->toDateString()])->assertSessionHasNoErrors();
        [$product, $payment, $rate] = $this->in($b, fn () => [Product::first(), Payment::first(), TaxRate::create(['name' => 'X', 'tax_type' => 'federal_sales_tax', 'jurisdiction' => 'Federal', 'rate' => '5', 'effective_from' => '2020-01-01'])]);

        $this->actingAs($this->owner($a));
        foreach ([
            "/app/products/{$product->id}/edit", "/app/customers/{$invoice->customer_id}", "/app/customers/{$invoice->customer_id}/edit",
            "/app/invoices/{$invoice->id}", "/app/invoices/{$draft->id}/edit", "/app/invoices/{$invoice->id}/pdf",
            "/app/invoices/{$invoice->id}/print", "/app/invoices/{$invoice->id}/payments",
        ] as $url) {
            $this->get($url)->assertNotFound();
        }
        $this->put("/app/products/{$product->id}", ['name' => 'Hacked', 'unit' => 'pcs', 'default_selling_price' => '1'])->assertNotFound();
        $this->delete("/app/products/{$product->id}")->assertNotFound();
        $this->put("/app/customers/{$invoice->customer_id}", ['name' => 'Hacked'])->assertNotFound();
        $this->delete("/app/customers/{$invoice->customer_id}")->assertNotFound();
        $this->put("/app/invoices/{$draft->id}", $this->payload($this->customer($a)))->assertNotFound();
        $this->delete("/app/invoices/{$draft->id}")->assertNotFound();
        $this->patch("/app/invoices/{$invoice->id}/cancel")->assertNotFound();
        $this->post("/app/invoices/{$invoice->id}/payments", ['amount' => '1', 'payment_date' => today()->toDateString()])->assertNotFound();
        $this->delete("/app/invoices/{$invoice->id}/payments/{$payment->id}")->assertNotFound();
        $this->delete("/app/tax-rates/{$rate->id}")->assertNotFound();

        $this->in($b, function () use ($product, $invoice) {
            $this->assertSame('Widget', $product->fresh()->name);
            $this->assertSame('partially_paid', $invoice->fresh()->status);
            $this->assertSame(1, Payment::count());
        });
    }

    public function test_submitted_company_and_customer_ids_cannot_cross_companies(): void
    {
        [$a, $b] = [$this->company(), $this->company()];
        $foreign = $this->customer($b, ['name' => 'Secret Customer']);
        $this->actingAs($this->owner($a));

        $this->post('/app/products', ['company_id' => $b->id, 'name' => 'Mine', 'unit' => 'pcs', 'default_selling_price' => '5']);
        $this->assertDatabaseHas('products', ['name' => 'Mine', 'company_id' => $a->id]);
        $this->assertDatabaseMissing('products', ['company_id' => $b->id]);

        $this->post('/app/invoices', $this->payload($foreign))->assertSessionHasErrors('customer_id');
        $this->assertDatabaseCount('invoices', 0);
        $this->get("/app/invoices/create?customer={$foreign->id}")->assertOk()->assertDontSee('Secret Customer');
        $this->get('/app/customers/search?q=Secret')->assertExactJson([]);
    }

    public function test_tenant_models_return_nothing_without_a_company(): void
    {
        $this->invoice($this->company());
        app(Tenant::class)->set(null);
        foreach ([Invoice::class, InvoiceItem::class, Product::class, Customer::class] as $model) {
            $this->assertSame(0, $model::count());
        }
    }

    public function test_logos_are_private_to_each_company(): void
    {
        Storage::fake('local');
        [$a, $b] = [$this->company(), $this->company()];
        $fields = ['name' => 'Company B', 'primary_color' => '#112233'];
        $this->actingAs($this->owner($b))->put('/app/company-profile', $fields + ['logo' => UploadedFile::fake()->image('../../evil.png', 900, 300)])->assertSessionHasNoErrors();
        $path = $b->fresh()->logo_path;
        Storage::disk('local')->assertExists($path);
        $this->assertStringStartsWith("logos/{$b->id}/", $path);
        $this->get('/app/company-logo')->assertOk()->assertHeader('Content-Type', 'image/png');

        $this->put('/app/company-profile', $fields + ['logo' => UploadedFile::fake()->createWithContent('logo.png', '<?php echo 1;')])->assertSessionHasErrors('logo');
        $this->put('/app/company-profile', ['primary_color' => 'red;}body{x'] + $fields)->assertSessionHasErrors('primary_color');

        $this->actingAs($this->owner($a))->get('/app/company-logo')->assertNotFound();
        $this->get("/storage/{$path}")->assertNotFound();
    }
}
