@extends('layouts.app')
@section('title', 'Products')
@section('actions')<a href="{{ route('app.products.create') }}" class="btn btn-primary"><i class="icon-base bx bx-plus me-1"></i>Add product</a>@endsection
@section('content')
<div class="card">
    <form class="card-body row g-3" method="GET">
        <div class="col-md-5"><input class="form-control" type="search" name="q" value="{{ request('q') }}" placeholder="Search by name or SKU" aria-label="Search products"></div>
        <div class="col-md-3"><select class="form-select" name="status" aria-label="Status"><option value="">Any status</option><option value="active" @selected(request('status') === 'active')>Active</option><option value="inactive" @selected(request('status') === 'inactive')>Inactive</option></select></div>
        <div class="col-md-4"><button class="btn btn-primary">Search</button> @if (request()->hasAny(['q', 'status']))<a class="btn btn-label-secondary" href="{{ route('app.products.index') }}">Clear</a>@endif</div>
    </form>
    @if ($products->isEmpty())
        <x-empty icon="package" title="No products found" text="Products you type on an invoice are added here automatically."><a href="{{ route('app.products.create') }}" class="btn btn-primary">Add product</a></x-empty>
    @else
    <div class="table-responsive"><table class="table table-hover">
        <thead><tr><th>Product</th><th>Unit</th><th class="text-end">Default price</th><th class="text-end">Last sold at</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
        <tbody>@foreach ($products as $p)
            <tr>
                <td><span class="fw-medium text-heading">{{ $p->name }}</span>@if ($p->sku)<br><small class="text-body-secondary">{{ $p->sku }}</small>@endif</td>
                <td>{{ $p->unit }}</td>
                <td class="text-end text-nowrap">@money($p->default_selling_price)</td>
                <td class="text-end text-nowrap">@if ($p->last_selling_price !== null) @money($p->last_selling_price) @else <span class="text-body-secondary">Not sold yet</span> @endif</td>
                <td><span class="badge bg-label-{{ $p->is_active ? 'success' : 'secondary' }}">{{ $p->is_active ? 'Active' : 'Inactive' }}</span></td>
                <td class="text-end text-nowrap">
                    <a href="{{ route('app.products.edit', $p) }}" class="btn btn-sm btn-label-primary">Edit</a>
                    <form class="d-inline" method="POST" action="{{ route('app.products.destroy', $p) }}" data-confirm="Delete {{ $p->name }}?" data-confirm-button="Delete">@csrf @method('DELETE')<button class="btn btn-sm btn-label-danger">Delete</button></form>
                </td>
            </tr>@endforeach
        </tbody>
    </table></div>
    @if ($products->hasPages())<div class="card-footer">{{ $products->links() }}</div>@endif
    @endif
</div>
@endsection
