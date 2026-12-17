<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Services\DashboardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentAndDashboardTest extends TestCase
{
    use RefreshDatabase;

    private function pay($invoice, string $amount, ?string $date = null)
    {
        return $this->post("/app/invoices/{$invoice->id}/payments", ['amount' => $amount, 'payment_date' => $date ?? today()->toDateString(), 'method' => 'Cash']);
    }

    public function test_payments_update_balance_and_status(): void
    {
        $company = $this->company();
        $invoice = $this->invoice($company); // 200.00
        $row = fn () => $this->in($company, fn () => $invoice->fresh()->only(['status', 'amount_paid', 'balance_due']));

        $this->pay($invoice, '50.25')->assertSessionHasNoErrors();
        $this->assertSame(['status' => 'partially_paid', 'amount_paid' => '50.25', 'balance_due' => '149.75'], $row());
        $this->pay($invoice, '149.76')->assertSessionHasErrorsIn('payment', 'amount');
        $this->pay($invoice, '0')->assertSessionHasErrorsIn('payment', 'amount');
        $this->pay($invoice, '1', today()->addDay()->toDateString())->assertSessionHasErrorsIn('payment', 'payment_date');
        $this->patch("/app/invoices/{$invoice->id}/cancel")->assertSessionHasErrors('invoice');

        $this->pay($invoice, '149.75')->assertSessionHasNoErrors();
        $this->assertSame(['status' => 'paid', 'amount_paid' => '200.00', 'balance_due' => '0.00'], $row());
        $this->pay($invoice, '1')->assertForbidden();

        $payment = $this->in($company, fn () => Payment::latest('id')->first());
        $this->delete("/app/invoices/{$invoice->id}/payments/{$payment->id}")->assertSessionHasNoErrors();
        $this->assertSame('partially_paid', $row()['status']);
        $this->assertDatabaseHas('activity_logs', ['action' => 'payment removed']);
        $this->get("/app/invoices/{$invoice->id}")->assertOk()->assertSee('149.75');
    }

    public function test_drafts_and_cancelled_invoices_cannot_be_paid(): void
    {
        $company = $this->company();
        $this->pay($this->invoice($company, [], ['action' => 'draft']), '1')->assertForbidden();
        $cancelled = $this->invoice($company);
        $this->patch("/app/invoices/{$cancelled->id}/cancel");
        $this->pay($cancelled, '1')->assertForbidden();
    }

    public function test_dashboard_and_customer_figures_match_the_records(): void
    {
        $this->travelTo('2026-05-20');
        $company = $this->company();
        $customer = $this->customer($company);
        $line = fn ($p) => [['name' => 'A', 'quantity' => '1', 'unit_price' => $p]];
        $april = $this->invoice($company, $line('1000'), ['invoice_date' => '2026-04-30'], $customer);
        $may = $this->invoice($company, $line('300'), ['invoice_date' => '2026-05-01'], $customer);
        $this->invoice($company, $line('40'), ['invoice_date' => '2026-05-31'], $customer);
        $this->invoice($company, $line('5000'), ['action' => 'draft'], $customer);
        $cancelled = $this->invoice($company, $line('7000'), [], $customer);
        $this->patch("/app/invoices/{$cancelled->id}/cancel");
        $this->pay($april, '400', '2026-05-02'); // paid in May against an April invoice
        $this->pay($may, '300', '2026-05-03');
        $this->invoice($this->company(), $line('99999')); // another company

        $this->in($company, function () {
            $service = app(DashboardService::class);
            $m = $service->metrics('2026-05-01', '2026-05-31');
            $this->assertSame(['340.00', 2, '700.00', '640.00'], [$m['invoiced'], $m['count'], $m['received'], $m['outstanding']]);
            $this->assertEquals(['paid' => 1, 'unpaid' => 1], $m['by_status']);
            $monthly = $service->monthlyTotals(6);
            $this->assertCount(6, $monthly);
            $this->assertSame([['label' => 'Apr 2026', 'total' => '1000.00'], ['label' => 'May 2026', 'total' => '340.00']], array_slice($monthly, -2));
        });
        $this->actingAs($this->owner($company))->get('/app/dashboard')->assertOk()->assertSee(['PKR 340.00', 'PKR 700.00', 'PKR 640.00']);
        $this->get('/app/dashboard?from=2026-04-01&to=2026-04-30&months=6')->assertOk()->assertSee('PKR 1,000.00');
        $this->get("/app/customers/{$customer->id}")->assertOk()->assertSee(['PKR 1,340.00', 'PKR 700.00', 'PKR 640.00']);
    }
}
