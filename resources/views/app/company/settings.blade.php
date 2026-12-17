@extends('layouts.app')
@section('title', 'Settings')
@section('content')
<form method="POST" action="{{ route('app.settings.update') }}">
    @csrf @method('PUT')
    <div class="row g-6">
        <div class="col-lg-6"><div class="card h-100"><div class="card-body">
            <h5>Invoices</h5>
            <x-field name="invoice_prefix" label="Invoice number prefix" :value="$company->invoice_prefix" :hint="'Next numbers look like '.$company->invoice_prefix.($company->invoice_number_includes_year ? '-'.date('Y') : '').'-0001.'" required />
            <x-switch name="invoice_number_includes_year" label="Include the year in invoice numbers" :checked="$company->invoice_number_includes_year" hint="Numbering restarts each year when this is on." />
            <x-switch name="allow_walk_in" label="Allow invoices without a customer" :checked="$company->allow_walk_in" hint="They are printed as Walk-in customer." />
            <x-field name="invoice_terms" type="textarea" label="Default terms and conditions" :value="$company->invoice_terms" />
            <x-field name="invoice_footer" label="Invoice footer" :value="$company->invoice_footer" />
        </div></div></div>
        <div class="col-lg-6"><div class="card h-100"><div class="card-body">
            <h5>Sales tax registration</h5>
            <div class="alert alert-warning">Only turn these on if your business is registered. Check rates, exemptions and invoice wording with a qualified tax practitioner. @if ($company->fbr_allowed)To send invoices to FBR, use <a href="{{ route('app.fbr.index') }}">FBR Integration</a>. @else BizLedger does not send your invoices to FBR. @endif It is not connected to any provincial authority.</div>
            <x-switch name="federal_sales_tax_enabled" label="Registered for federal sales tax on goods" :checked="$company->federal_sales_tax_enabled" :hint="$company->strn ? 'STRN: '.$company->strn : 'Add your STRN in Company Profile first.'" />
            <x-switch name="provincial_sales_tax_enabled" label="Registered for provincial sales tax on services" :checked="$company->provincial_sales_tax_enabled" />
            <div class="row">
                <div class="col-md-6"><x-field name="provincial_tax_authority" label="Provincial authority" :value="$company->provincial_tax_authority" :options="\App\Models\Company::PROVINCIAL_AUTHORITIES" placeholder="Not set" /></div>
                <div class="col-md-6"><x-field name="provincial_tax_number" label="Provincial registration number" :value="$company->provincial_tax_number" /></div>
            </div>
        </div></div></div>
    </div>
    <div class="my-6"><button class="btn btn-primary">Save settings</button></div>
</form>
<div class="card" id="tax-rates">
    <div class="card-header"><h5 class="mb-1">Tax rates</h5><small class="text-body-secondary">Each rate applies only between its dates. When a rate changes, end the old one and add the new one.</small></div>
    @if ($taxRates->isEmpty())<x-empty icon="money" title="No tax rates" text="Add a rate only if you are registered to charge it." />@else
    <div class="table-responsive"><table class="table"><thead><tr><th>Name</th><th>Type</th><th>Jurisdiction</th><th class="text-end">Rate</th><th>Applies</th><th class="text-end">Actions</th></tr></thead><tbody>
        @foreach ($taxRates as $r)<tr><td>{{ $r->name }}</td><td>{{ \App\Models\TaxRate::TYPES[$r->tax_type] }}</td><td>{{ $r->jurisdiction }}</td><td class="text-end">{{ \App\Support\Decimal::trim($r->rate) }}%</td>
            <td class="text-nowrap">{{ $r->effective_from->format('d M Y') }} to {{ $r->effective_to?->format('d M Y') ?? 'now' }}</td>
            <td class="text-end"><div class="d-flex justify-content-end gap-2">
                <form class="d-flex gap-2" method="POST" action="{{ route('app.tax-rates.end', $r) }}">@csrf @method('PATCH')<input class="form-control form-control-sm" type="date" name="effective_to" min="{{ $r->effective_from->toDateString() }}" value="{{ $r->effective_to?->toDateString() }}" aria-label="End date for {{ $r->name }}" required><button class="btn btn-sm btn-label-primary text-nowrap">Set end date</button></form>
                <form method="POST" action="{{ route('app.tax-rates.destroy', $r) }}" data-confirm="Remove {{ $r->name }}? Issued invoices keep the rate they used." data-confirm-button="Remove">@csrf @method('DELETE')<button class="btn btn-sm btn-label-danger">Remove</button></form>
            </div></td></tr>@endforeach
    </tbody></table></div>@endif
    <div class="card-body border-top"><h6>Add a tax rate</h6>
        <form method="POST" action="{{ route('app.tax-rates.store') }}">@csrf
            <div class="row">
                <div class="col-md-4"><x-field name="name" label="Name" placeholder="Sales tax, standard" bag="taxRate" required /></div>
                <div class="col-md-4"><x-field name="tax_type" label="Type" :options="\App\Models\TaxRate::TYPES" bag="taxRate" /></div>
                <div class="col-md-4"><x-field name="jurisdiction" label="Jurisdiction" :options="['Federal' => 'Federal'] + \App\Models\Company::PROVINCIAL_AUTHORITIES" bag="taxRate" /></div>
                <div class="col-md-4"><x-field name="rate" type="number" step="0.001" min="0" max="100" label="Rate (%)" bag="taxRate" required /></div>
                <div class="col-md-4"><x-field name="effective_from" type="date" label="Applies from" bag="taxRate" required /></div>
                <div class="col-md-4"><x-field name="effective_to" type="date" label="Applies until" hint="Leave empty if it has no end date." bag="taxRate" /></div>
            </div>
            <button class="btn btn-label-primary">Add rate</button>
        </form>
    </div>
</div>
@endsection
