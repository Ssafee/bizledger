@extends('layouts.app')
@section('title', 'Invoices')
@section('actions')<a href="{{ route('app.invoices.create') }}" class="btn btn-primary"><i class="icon-base bx bx-plus me-1"></i>Create invoice</a>@endsection
@section('content')
<div class="card">
    <form class="card-body row g-3 align-items-end" method="GET">
        <div class="col-sm-6 col-lg-2"><label class="form-label" for="number">Number</label><input class="form-control" id="number" name="number" value="{{ request('number') }}"></div>
        <div class="col-sm-6 col-lg-3"><label class="form-label" for="customer">Customer</label><input class="form-control" id="customer" name="customer" value="{{ request('customer') }}" placeholder="Name or phone"></div>
        <div class="col-sm-4 col-lg-2"><label class="form-label" for="status">Status</label><select class="form-select" id="status" name="status"><option value="">Any</option>@foreach (\App\Models\Invoice::STATUSES as $k => [$label])<option value="{{ $k }}" @selected(request('status') === $k)>{{ $label }}</option>@endforeach</select></div>
        <div class="col-sm-4 col-lg-2"><label class="form-label" for="from">From</label><input class="form-control" type="date" id="from" name="from" value="{{ request('from') }}"></div>
        <div class="col-sm-4 col-lg-2"><label class="form-label" for="to">To</label><input class="form-control" type="date" id="to" name="to" value="{{ request('to') }}"></div>
        <div class="col-12"><button class="btn btn-primary">Filter</button> @if (request()->hasAny(['number', 'customer', 'status', 'from', 'to']))<a class="btn btn-label-secondary" href="{{ route('app.invoices.index') }}">Clear</a>@endif</div>
    </form>
    @include('app.invoices.table')
    @if ($invoices->hasPages())<div class="card-footer">{{ $invoices->links() }}</div>@endif
</div>
@endsection
