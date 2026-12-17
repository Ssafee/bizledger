<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Invoice;
use App\Services\InvoiceDocument;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TemplateAndPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_five_templates_show_the_same_values_in_print_and_pdf(): void
    {
        $this->assertCount(5, Company::TEMPLATES);
        $company = $this->company(['name' => 'Acme Pakistan', 'primary_color' => '#12ab34', 'ntn' => '7654321-0']);
        $invoice = $this->invoice($company, [['name' => 'Long item', 'description' => str_repeat('Detailed description. ', 30), 'quantity' => '2.5', 'unit_price' => '1000', 'discount_type' => 'fixed', 'discount_value' => '100']]);

        foreach (array_keys(Company::TEMPLATES) as $key) {
            $this->get("/app/invoices/{$invoice->id}/print?template=$key")->assertOk()
                ->assertSee(['Acme Pakistan', '7654321-0', $invoice->invoice_number, 'Long item', '2.5', '1,000.00', '100.00', 'PKR 2,400.00'])
                ->assertDontSee('layout-menu');
            $pdf = $this->get("/app/invoices/{$invoice->id}/pdf?template=$key")->assertOk()->assertHeader('Content-Type', 'application/pdf');
            $this->assertStringStartsWith('%PDF', $pdf->getContent());
            $this->get("/app/invoice-templates/$key/preview")->assertOk()->assertSee('Acme Pakistan');
        }
        $this->get("/app/invoices/{$invoice->id}/print?template=bold")->assertSee('#12ab34');
        $this->get("/app/invoices/{$invoice->id}/print?template=../../x")->assertSessionHasErrors('template');
        $this->put('/app/invoice-templates', ['default_invoice_template' => 'bold'])->assertSessionHasNoErrors();
        $this->assertSame('bold', $company->fresh()->default_invoice_template);
    }

    public function test_long_invoices_span_several_pdf_pages(): void
    {
        $company = $this->company();
        $invoice = $this->invoice($company, array_map(fn ($i) => ['name' => "Item $i", 'quantity' => '1', 'unit_price' => '10'], range(1, 90)));
        $this->in($company, function () use ($company, $invoice) {
            foreach (array_keys(Company::TEMPLATES) as $key) {
                $pdf = app(InvoiceDocument::class)->pdf($company, $invoice, $key);
                $pdf->render();
                $this->assertGreaterThan(1, $pdf->getDomPDF()->getCanvas()->get_page_count(), $key);
            }
        });
    }

    public function test_seeders_are_repeatable_and_consistent_and_every_page_loads(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);
        $company = Company::where('slug', 'abc-traders')->sole();
        $this->assertDatabaseCount('invoices', 14);
        $this->assertDatabaseCount('companies', 1);
        $this->in($company, function () {
            foreach (Invoice::with('items', 'payments')->get() as $inv) {
                $this->assertSame($inv->grand_total, $inv->items->reduce(fn ($s, $i) => bcadd($s, $i->line_total, 2), '0.00'));
                $this->assertSame($inv->amount_paid, $inv->payments->reduce(fn ($s, $p) => bcadd($s, $p->amount, 2), '0.00'));
                $this->assertSame($inv->balance_due, bcsub($inv->grand_total, $inv->amount_paid, 2));
            }
        });

        $this->actingAs($this->owner($company));
        $draft = $this->in($company, fn () => Invoice::where('status', 'draft')->first());
        foreach (['dashboard', 'products', 'products/create', 'customers', 'customers/create', 'invoices', 'invoices/create', "invoices/{$draft->id}", "invoices/{$draft->id}/edit", 'company-profile', 'invoice-templates', 'settings', 'account', 'invoices?status=paid&customer=Chenab&from=2020-01-01&number=INV'] as $page) {
            $this->get("/app/$page")->assertOk();
        }
        $this->get('/app/invoices/999999')->assertNotFound();
    }

    public function test_user_text_is_escaped(): void
    {
        $company = $this->company();
        $xss = '<script>alert(1)</script>';
        $invoice = $this->invoice($company, [['name' => $xss, 'quantity' => '1', 'unit_price' => '1']], ['action' => 'draft', 'notes' => $xss]);
        foreach (["/app/invoices/{$invoice->id}", "/app/invoices/{$invoice->id}/edit", "/app/invoices/{$invoice->id}/print", '/app/products'] as $url) {
            $this->get($url)->assertOk()->assertDontSee($xss, false);
        }
    }
}
