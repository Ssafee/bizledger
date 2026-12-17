@extends('layouts.app')
@section('title', 'Customers')
@section('actions')<a href="{{ route('app.customers.create') }}" class="btn btn-primary"><i class="icon-base bx bx-plus me-1"></i>Add customer</a>@endsection
@section('content')
<div class="card">
    <form class="card-body row g-3" method="GET">
        <div class="col-md-6"><input class="form-control" type="search" name="q" value="{{ request('q') }}" placeholder="Search by name, phone or email" aria-label="Search customers"></div>
        <div class="col-md-6"><button class="btn btn-primary">Search</button> @if (request('q'))<a class="btn btn-label-secondary" href="{{ route('app.customers.index') }}">Clear</a>@endif</div>
    </form>
    @if ($customers->isEmpty())
        <x-empty icon="group" title="No customers found"><a href="{{ route('app.customers.create') }}" class="btn btn-primary">Add customer</a></x-empty>
    @else
    <div class="table-responsive"><table class="table table-hover">
        <thead><tr><th>Customer</th><th>Phone</th><th>City</th><th class="text-end">Invoices</th><th class="text-end">Outstanding</th><th class="text-end">Actions</th></tr></thead>
        <tbody>@foreach ($customers as $c)
            <tr>
                <td><a class="fw-medium" href="{{ route('app.customers.show', $c) }}">{{ $c->name }}</a>@if ($c->contact_person)<br><small class="text-body-secondary">{{ $c->contact_person }}</small>@endif</td>
                <td class="text-nowrap">{{ $c->phone }}</td><td>{{ $c->city }}</td><td class="text-end">{{ $c->issued_count }}</td>
                <td class="text-end text-nowrap">@money($c->outstanding)</td>
                <td class="text-end text-nowrap"><a href="{{ route('app.customers.show', $c) }}" class="btn btn-sm btn-label-primary">View</a> <a href="{{ route('app.customers.edit', $c) }}" class="btn btn-sm btn-label-secondary">Edit</a></td>
            </tr>@endforeach
        </tbody>
    </table></div>
    @if ($customers->hasPages())<div class="card-footer">{{ $customers->links() }}</div>@endif
    @endif
</div>
@endsection
