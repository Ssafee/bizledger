<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Http\Requests\PaymentRequest;
use App\Models\Invoice;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class PaymentController extends Controller
{
    public function __construct(private PaymentService $payments) {}

    /** Payments are listed on the invoice page. */
    public function index(Invoice $invoice)
    {
        Gate::authorize('view', $invoice);

        return redirect()->to(route('app.invoices.show', $invoice).'#payments');
    }

    public function store(PaymentRequest $request, Invoice $invoice)
    {
        Gate::authorize('pay', $invoice);
        try {
            $this->payments->record($invoice, $request->validated());
        } catch (ValidationException $e) {
            throw $e->errorBag('payment');
        }

        return back()->with('success', 'Payment recorded.');
    }

    public function destroy(Invoice $invoice, Payment $payment)
    {
        Gate::authorize('delete', $payment);
        abort_unless($payment->invoice_id === $invoice->id, 404);
        $this->payments->remove($payment);

        return back()->with('success', 'Payment removed.');
    }
}
