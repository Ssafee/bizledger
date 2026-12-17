@extends('layouts.app')
@section('title', $customer->exists ? 'Edit Customer' : 'Add Customer')
@section('breadcrumb')<li class="breadcrumb-item"><a href="{{ route('app.customers.index') }}">Customers</a></li>@endsection
@section('content')
<form class="card" method="POST" action="{{ $customer->exists ? route('app.customers.update', $customer) : route('app.customers.store') }}"><div class="card-body">
    @csrf @if ($customer->exists) @method('PUT') @endif
    @include('app.customers.fields')
    <x-field name="notes" type="textarea" label="Notes" :value="$customer->notes" hint="Only your company sees these." />
    <button class="btn btn-primary">Save customer</button> <a href="{{ $customer->exists ? route('app.customers.show', $customer) : route('app.customers.index') }}" class="btn btn-label-secondary">Cancel</a>
</div></form>
@endsection
