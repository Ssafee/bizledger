@extends('layouts.app')
@section('title', $invoice->label())
@section('breadcrumb')<li class="breadcrumb-item"><a href="{{ route('app.invoices.index') }}">Invoices</a></li>@endsection
@section('actions')
    @can('pay', $invoice)<button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#paymentModal"><i class="icon-base bx bx-wallet me-1"></i>Record payment</button>@endcan
    @can('update', $invoice)<a class="btn btn-primary" href="{{ route('app.invoices.edit', $invoice) }}"><i class="icon-base bx bx-edit me-1"></i>Edit draft</a>@endcan
    <a class="btn btn-label-primary" href="{{ route('app.invoices.print', $invoice) }}" target="_blank" data-template-link><i class="icon-base bx bx-printer me-1"></i>Print</a>
    <a class="btn btn-label-primary" href="{{ route('app.invoices.pdf', $invoice) }}" data-template-link><i class="icon-base bx bx-download me-1"></i>Download PDF</a>
    @can('delete', $invoice)<form method="POST" action="{{ route('app.invoices.destroy', $invoice) }}" data-confirm="Delete this draft? This cannot be undone." data-confirm-button="Delete">@csrf @method('DELETE')<button class="btn btn-label-danger">Delete</button></form>@endcan
    @can('cancel', $invoice)<button class="btn btn-label-danger" data-bs-toggle="modal" data-bs-target="#cancelModal">Cancel invoice</button>@endcan
@endsection
@section('content')
@php($cur = $invoice->currency)
@if ($invoice->isCancelled())<div class="alert alert-dark">Cancelled on {{ $invoice->cancelled_at->format('d M Y') }}.@if ($invoice->cancel_reason) Reason: {{ $invoice->cancel_reason }}@endif</div>@endif
<div class="row g-6">
    <div class="col-xl-8">
        <div class="card mb-6">
            <div class="card-body"><div class="row g-4">
                <div class="col-sm-6"><small class="text-body-secondary">Billed to</small><h5 class="mb-1">@if ($invoice->customer)<a href="{{ route('app.customers.show', $invoice->customer) }}">{{ $invoice->customerName() }}</a>@else{{ $invoice->customerName() }}@endif</h5>
                    @php($buyer = $invoice->customer_snapshot ?? $invoice->customer?->toArray() ?? [])
                    @foreach (['billing_address', 'city', 'phone', 'email'] as $f)@if ($buyer[$f] ?? null)<div>{{ $buyer[$f] }}</div>@endif @endforeach
                </div>
                <div class="col-sm-6 text-sm-end"><x-status :invoice="$invoice" /><div class="mt-2">{{ \App\Models\Invoice::TYPES[$invoice->invoice_type] }}</div><div>Date: {{ $invoice->invoice_date->format('d M Y') }}</div>@if ($invoice->due_date)<div>Due: {{ $invoice->due_date->format('d M Y') }}</div>@endif @if ($invoice->payment_method)<div>Payment method: {{ $invoice->payment_method }}</div>@endif</div>
            </div></div>
            <div class="table-responsive"><table class="table">
                <thead><tr><th>Item</th><th class="text-end">Qty</th><th class="text-end">Price</th><th class="text-end">Discount</th>@if ($invoice->invoice_type === 'sales_tax')<th class="text-end">Tax</th>@endif<th class="text-end">Amount</th></tr></thead>
                <tbody>@foreach ($invoice->items as $item)<tr>
                    <td><span class="fw-medium text-heading">{{ $item->product_name_snapshot }}</span>@if ($item->description_snapshot)<br><small class="text-body-secondary">{{ $item->description_snapshot }}</small>@endif</td>
                    <td class="text-end text-nowrap">{{ \App\Support\Decimal::trim($item->quantity) }} {{ $item->unit_snapshot }}</td>
                    <td class="text-end">@money($item->unit_price, null)</td>
                    <td class="text-end">@money($item->discount_amount, null)@if ($item->discount_type === 'percent')<br><small>{{ \App\Support\Decimal::trim($item->discount_value) }}%</small>@endif</td>
                    @if ($invoice->invoice_type === 'sales_tax')<td class="text-end">@money($item->tax_amount, null)@if ($item->tax_type)<br><small>{{ \App\Support\Decimal::trim($item->tax_rate) }}%</small>@endif @if (bccomp((string) $item->further_tax_amount, '0', 2) > 0)<br><small>+ @money($item->further_tax_amount, null) further tax</small>@endif</td>@endif
                    <td class="text-end">@money($item->line_total, null)</td>
                </tr>@endforeach</tbody>
            </table></div>
            <div class="card-body"><dl class="invoice-totals ms-auto" style="max-width:340px">
                <div><dt>Subtotal</dt><dd>@money($invoice->subtotal, $cur)</dd></div>
                <div><dt>Discount</dt><dd>@money($invoice->discount_total, $cur)</dd></div>
                @if ($invoice->invoice_type === 'sales_tax')<div><dt>Tax</dt><dd>@money($invoice->tax_total, $cur)</dd></div>@endif
                <div class="grand"><dt>Total</dt><dd>@money($invoice->grand_total, $cur)</dd></div>
                <div><dt>Paid</dt><dd>@money($invoice->amount_paid, $cur)</dd></div>
                <div><dt>Balance due</dt><dd class="fw-bold">@money($invoice->balance_due, $cur)</dd></div>
            </dl>
            @if ($invoice->notes)<h6 class="mb-1">Notes</h6><p class="pre-line">{{ $invoice->notes }}</p>@endif
            @if ($invoice->terms)<h6 class="mb-1">Terms and conditions</h6><p class="pre-line mb-0">{{ $invoice->terms }}</p>@endif
            </div>
        </div>
    </div>
    <div class="col-xl-4">
        <div class="card mb-6"><div class="card-body">
            <label class="form-label" for="printTemplate">Print and PDF template</label>
            <select class="form-select" id="printTemplate">@foreach (\App\Models\Company::TEMPLATES as $key => $t)<option value="{{ $key }}" @selected($key === $invoice->template_key)>{{ $t['name'] }}</option>@endforeach</select>
            @if ($invoice->invoice_type === 'sales_tax' && ! $company->fbr_allowed && ! $invoice->fbr_invoice_number)<div class="form-text mt-3">This invoice was not sent to FBR and has no FBR invoice number.</div>@endif
        </div></div>
        @if ($invoice->invoice_type === 'sales_tax' && ($company->fbr_allowed || $invoice->fbr_status)) @include('app.fbr.invoice-card') @endif
        <div class="card mb-6" id="payments"><div class="card-body"><h5>Payments</h5>
            @forelse ($invoice->payments as $p)
                <div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-3 gap-2">
                    <div><span class="fw-medium text-heading">@money($p->amount, $cur)</span><br><small class="text-body-secondary">{{ $p->payment_date->format('d M Y') }}@if ($p->method), {{ $p->method }}@endif @if ($p->reference), ref {{ $p->reference }}@endif</small>@if ($p->note)<br><small>{{ $p->note }}</small>@endif</div>
                    <form method="POST" action="{{ route('app.invoices.payments.destroy', [$invoice, $p]) }}" data-confirm="Remove this payment? The invoice balance will go back up." data-confirm-button="Remove">@csrf @method('DELETE')<button class="btn btn-sm btn-icon btn-text-danger" aria-label="Remove payment"><i class="icon-base bx bx-trash"></i></button></form>
                </div>
            @empty <p class="text-body-secondary mb-0">{{ $invoice->isDraft() ? 'Save the invoice before recording payments.' : 'No payments recorded.' }}</p> @endforelse
        </div></div>
        <div class="card"><div class="card-body"><h5>Activity</h5>
            <ul class="list-unstyled mb-0">@forelse ($activity as $log)<li class="mb-2">{{ ucfirst($log->action) }}@if ($amount = $log->after['amount'] ?? $log->before['amount'] ?? null): @money($amount, $cur)@endif<br><small class="text-body-secondary">{{ $log->user?->name ?? 'System' }}, {{ $log->created_at->format('d M Y, h:i A') }}</small></li>@empty<li class="text-body-secondary">Activity is recorded once the invoice is saved.</li>@endforelse</ul>
        </div></div>
    </div>
</div>
@endsection
@push('modals')
@can('pay', $invoice)
<div class="modal fade" id="paymentModal" tabindex="-1" aria-labelledby="paymentTitle" aria-hidden="true" @if ($errors->payment->any()) data-open @endif>
    <div class="modal-dialog"><form class="modal-content" method="POST" action="{{ route('app.invoices.payments.store', $invoice) }}">@csrf
        <div class="modal-header"><h5 class="modal-title" id="paymentTitle">Record payment</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
        <div class="modal-body">
            <p>Balance due: <strong>@money($invoice->balance_due, $cur)</strong></p>
            <x-field name="amount" type="number" step="0.01" min="0.01" :max="$invoice->balance_due" label="Amount (PKR)" :value="$invoice->balance_due" bag="payment" required />
            <div class="row"><div class="col-sm-6"><x-field name="payment_date" type="date" label="Date" :value="today()->toDateString()" :max="today()->toDateString()" bag="payment" required /></div>
            <div class="col-sm-6"><x-field name="method" label="Method" :value="$invoice->payment_method" :options="array_combine(\App\Models\Invoice::PAYMENT_METHODS, \App\Models\Invoice::PAYMENT_METHODS)" placeholder="Not set" bag="payment" /></div></div>
            <x-field name="reference" label="Reference" bag="payment" placeholder="Cheque or transaction number" />
            <x-field name="note" label="Note" bag="payment" />
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Cancel</button><button class="btn btn-success">Save payment</button></div>
    </form></div>
</div>
@endcan
@can('cancel', $invoice)
<div class="modal fade" id="cancelModal" tabindex="-1" aria-labelledby="cancelTitle" aria-hidden="true">
    <div class="modal-dialog"><form class="modal-content" method="POST" action="{{ route('app.invoices.cancel', $invoice) }}">@csrf @method('PATCH')
        <div class="modal-header"><h5 class="modal-title" id="cancelTitle">Cancel {{ $invoice->label() }}?</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
        <div class="modal-body"><p>The invoice stays on record but no longer counts in your totals. This cannot be undone.</p><x-field name="reason" label="Reason" />@if ($invoice->fbr_status && $invoice->fbr_status !== \App\Models\Invoice::FBR_FAILED)<div class="alert alert-warning">This invoice was sent to FBR. Cancelling it here does not cancel it there.</div><div class="form-check"><input class="form-check-input" type="checkbox" id="reversed_at_fbr" name="reversed_at_fbr" value="1" required><label class="form-check-label" for="reversed_at_fbr">I have already reversed this invoice with FBR</label></div>@endif</div>
        <div class="modal-footer"><button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Go back</button><button class="btn btn-danger">Cancel invoice</button></div>
    </form></div>
</div>
@endcan
@endpush
