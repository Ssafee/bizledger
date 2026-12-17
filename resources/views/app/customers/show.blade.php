@extends('layouts.app')
@section('title', $customer->name)
@section('breadcrumb')<li class="breadcrumb-item"><a href="{{ route('app.customers.index') }}">Customers</a></li>@endsection
@section('actions')
    <a href="{{ route('app.invoices.create', ['customer' => $customer->id]) }}" class="btn btn-primary"><i class="icon-base bx bx-plus me-1"></i>New invoice</a>
    <a href="{{ route('app.customers.edit', $customer) }}" class="btn btn-label-primary">Edit</a>
    <form method="POST" action="{{ route('app.customers.destroy', $customer) }}" data-confirm="Delete {{ $customer->name }}?" data-confirm-button="Delete">@csrf @method('DELETE')<button class="btn btn-label-danger">Delete</button></form>
@endsection
@section('content')
<div class="row g-6 mb-6">
    <div class="col-md-4"><x-stat label="Total invoiced" :value="\App\Support\Decimal::money($totals->invoiced)" icon="receipt" /></div>
    <div class="col-md-4"><x-stat label="Total paid" :value="\App\Support\Decimal::money($totals->paid)" icon="wallet" tone="success" /></div>
    <div class="col-md-4"><x-stat label="Outstanding balance" :value="\App\Support\Decimal::money($totals->outstanding)" icon="time-five" tone="danger" /></div>
</div>
<div class="row g-6">
    <div class="col-xl-4"><div class="card"><div class="card-body"><h5>Details</h5>
        <dl class="row mb-0">@foreach (['Contact' => $customer->contact_person, 'Phone' => $customer->phone, 'Email' => $customer->email, 'Address' => $customer->billing_address, 'City' => $customer->city, 'Province' => $customer->province, 'NTN' => $customer->ntn, 'STRN' => $customer->strn, 'Notes' => $customer->notes] as $k => $v)@if ($v)<dt class="col-4">{{ $k }}</dt><dd class="col-8 text-break">{{ $v }}</dd>@endif @endforeach</dl>
    </div></div></div>
    <div class="col-xl-8"><div class="card"><div class="card-header"><h5 class="mb-0">Invoice history</h5></div>
        @include('app.invoices.table', ['hideCustomer' => true])
        @if ($invoices->hasPages())<div class="card-footer">{{ $invoices->links() }}</div>@endif
    </div></div>
</div>
@endsection
