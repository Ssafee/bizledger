@extends('layouts.app')
@section('title', $invoice->exists ? 'Edit '.$invoice->label() : 'Create Invoice')
@section('breadcrumb')<li class="breadcrumb-item"><a href="{{ route('app.invoices.index') }}">Invoices</a></li>@endsection
@section('content')
@php
    $canTax = $company->canIssueSalesTaxInvoices();
    $config = [
        'lines' => $lines, 'customer' => $customer, 'taxRates' => $taxRates, 'furtherRates' => $furtherRates, 'fbr' => $fbrOn, 'unitsUrl' => $fbrOn ? route('app.fbr.units') : null, 'saleTypes' => config('fbr.sale_types'), 'units' => \App\Models\Product::UNITS,
        'productUrl' => route('app.products.search'), 'customerUrl' => route('app.customers.search'), 'customerStore' => route('app.customers.store'),
        'errors' => $errors->getMessages(),
    ];
@endphp
<form id="invoiceForm" method="POST" action="{{ $invoice->exists ? route('app.invoices.update', $invoice) : route('app.invoices.store') }}" novalidate>
    @csrf @if ($invoice->exists) @method('PUT') @endif
    <input type="hidden" name="items_json" id="itemsJson">
    <input type="hidden" name="customer_id" id="customerId" value="{{ old('customer_id', $invoice->customer_id) }}">
    <div class="card mb-6"><div class="card-body">
        <div class="row">
            <div class="col-lg-6">
                <label class="form-label" for="customerSearch">Customer @unless ($company->allow_walk_in)<span class="text-danger" aria-hidden="true">*</span>@endunless</label>
                <div class="input-group">
                    <input class="form-control {{ $errors->has('customer_id') ? 'is-invalid' : '' }}" id="customerSearch" autocomplete="off" placeholder="{{ $company->allow_walk_in ? 'Leave empty for a walk-in customer' : 'Type a name or phone number' }}">
                    <button class="btn btn-outline-primary" type="button" data-bs-toggle="modal" data-bs-target="#customerModal"><i class="icon-base bx bx-plus me-1"></i>New</button>
                </div>
                <div class="form-text mb-4" id="customerInfo"></div>
            </div>
            <div class="col-sm-6 col-lg-3"><x-field name="invoice_date" type="date" label="Invoice date" :value="$invoice->invoice_date->toDateString()" required /></div>
            <div class="col-sm-6 col-lg-3"><x-field name="due_date" type="date" label="Due date" :value="$invoice->due_date?->toDateString()" /></div>
            <div class="col-sm-4"><x-field name="invoice_type" label="Invoice type" :value="$invoice->invoice_type" :options="$canTax ? \App\Models\Invoice::TYPES : ['commercial' => 'Commercial Invoice']" :hint="$canTax ? null : 'Sales Tax Invoices need a tax registration in Settings.'" /></div>
            <div class="col-sm-4"><x-field name="payment_method" label="Payment method" :value="$invoice->payment_method" :options="array_combine(\App\Models\Invoice::PAYMENT_METHODS, \App\Models\Invoice::PAYMENT_METHODS)" placeholder="Not set" /></div>
            <div class="col-sm-4"><x-field name="template_key" label="Template" :value="$invoice->template_key" :options="array_map(fn ($t) => $t['name'], \App\Models\Company::TEMPLATES)" /></div>
        </div>
        @if ($canTax)<div class="alert alert-warning mb-0 d-none" id="taxWarning">{{ $fbrOn ? 'Fill in the HS code, FBR unit and sale type on each line. FBR needs them.' : 'This invoice will not be sent to FBR.' }}@unless ($fbrOn) If FBR e-invoicing applies to your business, you must also issue the invoice through an approved system.@endunless</div>@endif
    </div></div>

    <div class="card mb-6">
        <div class="card-header"><h5 class="mb-0">Items</h5></div>
        <div class="lines-wrap">
            <table class="table lines-table" id="lines">
                <thead><tr><th class="c-name">Product or service</th><th class="c-unit">Unit</th><th class="c-qty">Quantity</th><th class="c-price">Price</th><th class="c-disc">Discount</th><th class="c-tax tax-col">Tax</th><th class="c-total text-end">Amount</th><th class="c-x"><span class="visually-hidden">Remove</span></th></tr></thead>
                <tbody></tbody>
            </table>
        </div>
        <div class="card-body pt-4"><button class="btn btn-label-primary" type="button" id="addLine"><i class="icon-base bx bx-plus me-1"></i>Add line</button></div>
        <datalist id="fbrUnits"></datalist>
        <datalist id="unitList">@foreach (\App\Models\Product::UNITS as $u)<option value="{{ $u }}">@endforeach</datalist>
    </div>

    <div class="row g-6">
        <div class="col-lg-7"><div class="card h-100"><div class="card-body">
            <x-field name="notes" type="textarea" label="Notes" :value="$invoice->notes" />
            <x-field name="terms" type="textarea" label="Terms and conditions" :value="$invoice->terms" />
        </div></div></div>
        <div class="col-lg-5"><div class="card h-100"><div class="card-body">
            <dl class="invoice-totals" aria-live="polite">
                <div><dt>Subtotal</dt><dd id="tSubtotal"></dd></div>
                <div><dt>Discount</dt><dd id="tDiscount"></dd></div>
                <div class="tax-col" id="taxRows"></div>
                <div class="grand"><dt>Total</dt><dd id="tGrand"></dd></div>
            </dl>
            @if ($furtherRates->isNotEmpty())<div class="tax-col form-check mb-4"><input type="hidden" name="apply_further_tax" value="0"><input class="form-check-input" type="checkbox" id="applyFurther" name="apply_further_tax" value="1" @checked(old('apply_further_tax', $applyFurther))><label class="form-check-label" for="applyFurther">Add further tax (unregistered buyer)</label>@error('apply_further_tax')<div class="line-error">{{ $message }}</div>@enderror</div>@endif
            <div class="d-grid gap-2">
                <button class="btn btn-primary btn-lg" name="action" value="issue">Save invoice</button>
                <button class="btn btn-label-secondary" name="action" value="draft">Save as draft</button>
            </div>
            <p class="form-text mb-0 mt-3">A saved invoice gets its number and can no longer be edited, only cancelled. A draft can be changed at any time.</p>
        </div></div></div>
    </div>
</form>
<script type="application/json" id="invoiceConfig">@json($config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)</script>
@endsection
@push('modals')
<div class="modal fade" id="customerModal" tabindex="-1" aria-labelledby="customerModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg"><form class="modal-content" id="customerForm" novalidate>
        <div class="modal-header"><h5 class="modal-title" id="customerModalTitle">New customer</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
        <div class="modal-body"><div class="alert alert-danger d-none" id="customerErrors" role="alert"></div>@include('app.customers.fields', ['customer' => null, 'prefix' => 'qc_'])</div>
        <div class="modal-footer"><button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Add customer</button></div>
    </form></div>
</div>
@endpush
@push('scripts')<script src="{{ asset('assets/js/invoice-form.js') }}?v={{ filemtime(public_path('assets/js/invoice-form.js')) }}"></script>@endpush
