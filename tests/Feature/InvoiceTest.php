<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Company;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Product;
use App\Models\TaxRate;
use App\Services\InvoiceNumberGenerator;
use App\Support\Decimal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery\MockInterface;
use RuntimeException;
use Tests\TestCase;

class InvoiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_products_are_saved_and_existing_ones_are_linked_not_duplicated(): void
    {
        $company = $this->company();
        $existing = $this->in($company, fn () => Product::factory()->create(['name' => 'Cotton  Sheet', 'default_selling_price' => '500']));
        $invoice = $this->invoice($company, [
            ['name' => ' cotton SHEET ', 'quantity' => '1', 'unit_price' => '450'],
            ['name' => 'Brand New', 'unit' => 'box', 'quantity' => '1', 'unit_price' => '75.50'],
            ['name' => 'brand new', 'quantity' => '1', 'unit_price' => '80'],
            ['name' => 'Custom work', 'quantity' => '1', 'unit_price' => '10', 'one_off' => true],
        ]);

        $this->in($company, function () use ($invoice, $existing) {
            $this->assertSame(2, Product::count());
            $new = Product::where('name', 'Brand New')->first();
            $this->assertSame(['box', '75.50'], [$new->unit, $new->default_selling_price]);
            $this->assertSame([$existing->id, $new->id, $new->id, null], $invoice->items->pluck('product_id')->all());
            // Overriding the price on an invoice leaves the default price alone.
            $this->assertSame('500.00', $existing->fresh()->default_selling_price);
        });
    }

    public function test_a_failed_save_leaves_nothing_behind(): void
    {
        $company = $this->company();
        $customer = $this->customer($company);
        $this->actingAs($this->owner($company));

        $this->post('/app/invoices', $this->payload($customer, [['name' => 'Orphan', 'quantity' => '0', 'unit_price' => '5']]))->assertSessionHasErrors('items.0.quantity');
        $this->assertDatabaseCount('products', 0);

        // Fail after the products and the number have been written.
        InvoiceItem::creating(fn ($item) => $item->product_name_snapshot === 'Second' ? throw new RuntimeException('boom') : null);
        $this->post('/app/invoices', $this->payload($customer, [
            ['name' => 'Orphan', 'quantity' => '1', 'unit_price' => '5'], ['name' => 'Second', 'quantity' => '1', 'unit_price' => '5'],
        ]))->assertServerError();
        foreach (['products', 'invoices', 'invoice_items', 'company_invoice_sequences'] as $table) {
            $this->assertDatabaseCount($table, 0);
        }
        InvoiceItem::flushEventListeners();
        InvoiceItem::clearBootedModels();
    }

    public function test_suggestions_show_this_companys_latest_issued_price(): void
    {
        [$a, $b] = [$this->company(), $this->company()];
        $line = fn ($price) => [['name' => 'Lamp', 'unit' => 'box', 'quantity' => '1', 'unit_price' => $price]];
        $this->invoice($b, $line('999'));
        $first = $this->invoice($a, $line('100'), ['invoice_date' => today()->subDays(5)->toDateString()]);
        $this->invoice($a, $line('120'), ['invoice_date' => today()->subDays(2)->toDateString()]);
        $this->invoice($a, $line('90'), ['invoice_date' => today()->subDays(9)->toDateString()]); // saved later, dated earlier
        $this->invoice($a, $line('777'), ['action' => 'draft']);
        $cancelled = $this->invoice($a, $line('888'));
        $this->patch("/app/invoices/{$cancelled->id}/cancel")->assertSessionHasNoErrors();

        $this->getJson('/app/products/search?q=lam')->assertOk()->assertJsonCount(1)
            ->assertJson([['name' => 'Lamp', 'unit' => 'box', 'last_price' => '120.00', 'price' => '120.00', 'default_price' => '100.00']]);
    }

    public function test_a_product_sold_only_on_a_draft_suggests_its_default_price(): void
    {
        $company = $this->company();
        $this->invoice($company, [['name' => 'Lamp', 'quantity' => '1', 'unit_price' => '60']], ['action' => 'draft']);
        $this->getJson('/app/products/search?q=lamp')->assertJson([['last_price' => null, 'price' => '60.00']]);
    }

    public function test_totals_are_calculated_on_the_server_and_tampering_is_ignored(): void
    {
        $company = $this->company();
        $invoice = $this->invoice($company, [
            ['name' => 'A', 'quantity' => '3', 'unit_price' => '33.33', 'discount_type' => 'percent', 'discount_value' => '10', 'line_total' => '1', 'tax_amount' => '999'],
            ['name' => 'B', 'quantity' => '1.255', 'unit_price' => '10.00'],
            ['name' => 'C', 'quantity' => '2', 'unit_price' => '50', 'discount_type' => 'fixed', 'discount_value' => '25.50'],
        ], ['grand_total' => '1', 'subtotal' => '1', 'balance_due' => '0', 'status' => 'paid', 'invoice_number' => 'HACK']);

        // A: 99.99 - 10.00 = 89.99. B: 12.55. C: 100.00 - 25.50 = 74.50.
        $this->assertSame(['89.99', '12.55', '74.50'], $invoice->items->pluck('line_total')->all());
        $this->assertSame(['212.54', '35.50', '0.00', '177.04', '177.04'], [$invoice->subtotal, $invoice->discount_total, $invoice->tax_total, $invoice->grand_total, $invoice->balance_due]);
        $this->assertSame(['unpaid', 'INV-'.today()->year.'-0001'], [$invoice->status, $invoice->invoice_number]);
    }

    public function test_rounding_is_half_up_and_decimal_safe(): void
    {
        $this->assertSame('1.01', Decimal::round('1.005'));
        $this->assertSame('1.00', Decimal::round('1.00499'));
        $this->assertSame('-1.01', Decimal::round('-1.005'));
        $this->assertSame('PKR 9,999,999,999,999.99', Decimal::money('9999999999999.99'));
    }

    public function test_bad_discounts_and_oversized_totals_are_rejected(): void
    {
        $company = $this->company();
        $customer = $this->customer($company);
        $this->actingAs($this->owner($company));
        $line = ['name' => 'A', 'quantity' => '1', 'unit_price' => '100'];
        $this->post('/app/invoices', $this->payload($customer, [$line + ['discount_type' => 'percent', 'discount_value' => '101']]))->assertSessionHasErrors('items.0.discount_value');
        $this->post('/app/invoices', $this->payload($customer, [$line + ['discount_type' => 'fixed', 'discount_value' => '100.01']]))->assertSessionHasErrors('items.0.discount_value');
        $this->post('/app/invoices', $this->payload($customer, [['unit_price' => '-5'] + $line]))->assertSessionHasErrors('items.0.unit_price');
        $this->post('/app/invoices', $this->payload($customer, [['quantity' => '999999999', 'unit_price' => '999999999999'] + $line]))->assertSessionHasErrors('items');
        $this->assertDatabaseCount('invoices', 0);
    }

    public function test_lines_sent_as_json_are_not_limited_by_max_input_vars(): void
    {
        $company = $this->company();
        $lines = array_map(fn ($i) => ['name' => "Item $i", 'quantity' => '1', 'unit_price' => '1'], range(1, 200));
        $data = $this->payload($this->customer($company));
        unset($data['items']);
        $this->actingAs($this->owner($company))->post('/app/invoices', $data + ['items_json' => json_encode($lines)])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('invoice_items', 200);
        $this->post('/app/invoices', $data + ['items_json' => '[]'])->assertSessionHasErrors('items');
    }

    public function test_numbers_are_per_company_and_drafts_do_not_use_one(): void
    {
        [$a, $b] = [$this->company(), $this->company(['invoice_prefix' => 'B'])];
        $y = today()->year;
        $draft = $this->invoice($a, [], ['action' => 'draft']);
        $this->assertNull($draft->invoice_number);
        $this->assertSame("INV-$y-0001", $this->invoice($a)->invoice_number);
        $this->assertSame("B-$y-0001", $this->invoice($b)->invoice_number);
        $this->assertSame('INV-2020-0001', $this->invoice($a, [], ['invoice_date' => '2020-03-01'])->invoice_number);

        $this->put("/app/invoices/{$draft->id}", $this->payload($this->customer($a)))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('invoices', ['id' => $draft->id, 'invoice_number' => "INV-$y-0002", 'status' => 'unpaid']);
        $this->assertDatabaseMissing('invoice_items', ['invoice_id' => $draft->id, 'position' => 1]);
    }

    public function test_issued_invoices_cannot_be_edited_or_deleted_only_cancelled(): void
    {
        $company = $this->company();
        $invoice = $this->invoice($company);
        $this->get("/app/invoices/{$invoice->id}/edit")->assertForbidden();
        $this->put("/app/invoices/{$invoice->id}", $this->payload($this->customer($company)))->assertForbidden();
        $this->delete("/app/invoices/{$invoice->id}")->assertForbidden();
        $this->patch("/app/invoices/{$invoice->id}/cancel", ['reason' => 'Wrong customer'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('invoices', ['id' => $invoice->id, 'status' => 'cancelled', 'cancel_reason' => 'Wrong customer']);
        $this->assertSame(['issued', 'cancelled'], ActivityLog::where('subject_type', 'invoice')->orderBy('id')->pluck('action')->all());

        $draft = $this->invoice($company, [], ['action' => 'draft']);
        $this->delete("/app/invoices/{$draft->id}")->assertRedirect('/app/invoices');
        $this->assertDatabaseMissing('invoices', ['id' => $draft->id]);
    }

    public function test_old_invoices_keep_their_details_after_edits(): void
    {
        $company = $this->company(['name' => 'Old Company']);
        $customer = $this->customer($company, ['name' => 'Old Customer']);
        $invoice = $this->invoice($company, [['name' => 'Old Product', 'quantity' => '1', 'unit_price' => '10']], [], $customer);

        $this->put('/app/products/'.$invoice->items[0]->product_id, ['name' => 'Renamed Product', 'unit' => 'kg', 'default_selling_price' => '99'])->assertSessionHasNoErrors();
        $this->put("/app/customers/{$customer->id}", ['name' => 'Renamed Customer'])->assertSessionHasNoErrors();
        $this->put('/app/company-profile', ['name' => 'Renamed Company', 'primary_color' => '#112233'])->assertSessionHasNoErrors();

        $this->get("/app/invoices/{$invoice->id}/print")->assertSee(['Old Product', 'Old Customer', 'Old Company', '10.00'])->assertDontSee('Renamed');
    }

    public function test_walk_in_invoices_need_the_setting(): void
    {
        $company = $this->company();
        $data = ['customer_id' => null] + $this->payload($this->customer($company));
        $this->actingAs($this->owner($company))->post('/app/invoices', $data)->assertSessionHasErrors('customer_id');
        $this->put('/app/settings', ['invoice_prefix' => 'INV', 'allow_walk_in' => '1'])->assertSessionHasNoErrors();
        $this->post('/app/invoices', $data)->assertSessionHasNoErrors();
    }

    public function test_tax_needs_registration_and_an_effective_rate(): void
    {
        $company = $this->company(['ntn' => '1234567-8']);
        $customer = $this->customer($company);
        $this->actingAs($this->owner($company));
        $rate = $this->in($company, fn () => TaxRate::create(['name' => 'Test tax', 'tax_type' => 'federal_sales_tax', 'jurisdiction' => 'Federal', 'rate' => '12.5', 'effective_from' => '2025-01-01', 'effective_to' => '2025-12-31']));
        $provincial = $this->in($company, fn () => TaxRate::create(['name' => 'Services', 'tax_type' => 'provincial_sales_tax', 'jurisdiction' => 'PRA', 'rate' => '7', 'effective_from' => '2025-01-01']));
        $send = fn ($rateId, $over = []) => $this->post('/app/invoices', $this->payload($customer, [['name' => 'A', 'quantity' => '1', 'unit_price' => '99.99', 'tax_rate_id' => $rateId]], $over + ['invoice_type' => 'sales_tax', 'invoice_date' => '2025-06-01']));

        $send($rate->id)->assertSessionHasErrors(['invoice_type', 'items.0.tax_rate_id']);
        // An NTN is not enough to turn federal sales tax on.
        $this->put('/app/settings', ['invoice_prefix' => 'INV', 'federal_sales_tax_enabled' => '1'])->assertSessionHasErrors('federal_sales_tax_enabled');
        $company->update(['strn' => '0000000000000']);
        $this->put('/app/settings', ['invoice_prefix' => 'INV', 'federal_sales_tax_enabled' => '1'])->assertSessionHasNoErrors();

        $send($provincial->id)->assertSessionHasErrors('items.0.tax_rate_id');
        $send($rate->id, ['invoice_date' => '2026-01-01'])->assertSessionHasErrors('items.0.tax_rate_id');
        $send($rate->id, ['invoice_type' => 'commercial'])->assertSessionHasErrors('items.0.tax_rate_id');
        $this->assertDatabaseCount('invoices', 0);

        $send($rate->id)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('invoices', ['tax_total' => '12.50', 'grand_total' => '112.49']);

        // Removing the rate later does not change the issued invoice.
        $this->delete("/app/tax-rates/{$rate->id}")->assertSessionHasNoErrors();
        $this->assertDatabaseHas('invoice_items', ['tax_name' => 'Test tax', 'tax_rate' => '12.500', 'tax_rate_id' => null]);
        $id = $this->in($company, fn () => Invoice::first()->id);
        $this->get("/app/invoices/$id/print")->assertSee(['Sales Tax Invoice', 'Test tax (12.5%)', 'STRN: 0000000000000', '112.49']);
        $this->get('/app/invoices/create')->assertOk()->assertSee('Sales Tax Invoice');
    }

    public function test_product_rules_and_deletion(): void
    {
        $company = $this->company();
        $invoice = $this->invoice($company, [['name' => 'Desk Lamp', 'quantity' => '1', 'unit_price' => '10']]);
        $this->post('/app/products', ['name' => 'DESK  lamp', 'unit' => 'pcs', 'default_selling_price' => '1'])->assertSessionHasErrors('name');
        $this->delete('/app/products/'.$invoice->items[0]->product_id)->assertSessionHas('error');
        $this->delete("/app/customers/{$invoice->customer_id}")->assertSessionHas('error');
        $this->postJson('/app/customers', ['name' => 'Quick'])->assertCreated()->assertJson(['name' => 'Quick']);
    }

    public function test_number_generator_refuses_to_run_outside_a_transaction(): void
    {
        $this->assertGreaterThan(0, \DB::transactionLevel()); // RefreshDatabase wraps each test
        $this->partialMock(InvoiceNumberGenerator::class, fn (MockInterface $m) => $m);
        \DB::rollBack();
        $this->expectException(\LogicException::class);
        (new InvoiceNumberGenerator)->next(new Company, 2026);
    }
}
