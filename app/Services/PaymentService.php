<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Invoice;
use App\Models\Payment;
use App\Support\Decimal;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    public function record(Invoice $invoice, array $data): Payment
    {
        return DB::transaction(function () use ($invoice, $data) {
            // Lock the invoice so two payments cannot both pass the balance check.
            $invoice = Invoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();

            if (! $invoice->acceptsPayment()) {
                throw ValidationException::withMessages(['amount' => 'This invoice cannot accept payments.']);
            }
            if (bccomp((string) $data['amount'], $invoice->balance_due, 2) > 0) {
                throw ValidationException::withMessages(['amount' => 'The amount is more than the balance due of '.Decimal::money($invoice->balance_due, $invoice->currency).'.']);
            }

            $payment = new Payment($data);
            $payment->invoice_id = $invoice->id;
            $payment->created_by = Auth::id();
            $payment->save();
            $this->refreshBalance($invoice);
            ActivityLog::record($invoice, 'payment recorded', null, $payment->only(['id', 'amount', 'method', 'reference']));

            return $payment;
        });
    }

    /** Remove a payment entered by mistake. Its details stay in the activity log. */
    public function remove(Payment $payment): void
    {
        DB::transaction(function () use ($payment) {
            $invoice = Invoice::whereKey($payment->invoice_id)->lockForUpdate()->firstOrFail();
            $payment = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            ActivityLog::record($invoice, 'payment removed', $payment->only(['id', 'amount', 'payment_date', 'method', 'reference', 'note']));
            $payment->delete();
            $this->refreshBalance($invoice);
        });
    }

    private function refreshBalance(Invoice $invoice): void
    {
        $paid = Decimal::round((string) (Payment::where('invoice_id', $invoice->id)->sum('amount') ?: '0'));
        $invoice->amount_paid = $paid;
        $invoice->balance_due = bcsub($invoice->grand_total, $paid, 2);
        $invoice->status = match (true) {
            bccomp($invoice->balance_due, '0', 2) <= 0 => Invoice::PAID,
            bccomp($paid, '0', 2) > 0 => Invoice::PARTIALLY_PAID,
            default => Invoice::UNPAID,
        };
        $invoice->updated_by = Auth::id();
        $invoice->save();
    }
}
