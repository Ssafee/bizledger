@extends('layouts.app')
@section('title', $product->exists ? 'Edit Product' : 'Add Product')
@section('breadcrumb')<li class="breadcrumb-item"><a href="{{ route('app.products.index') }}">Products</a></li>@endsection
@section('content')
<form class="card" method="POST" action="{{ $product->exists ? route('app.products.update', $product) : route('app.products.store') }}"><div class="card-body">
    @csrf @if ($product->exists) @method('PUT') @endif
    <div class="row">
        <div class="col-md-8"><x-field name="name" label="Product name" :value="$product->name" required autofocus /></div>
        <div class="col-md-4"><x-field name="sku" label="SKU or code" :value="$product->sku" /></div>
        <div class="col-md-6"><x-field name="default_selling_price" type="number" step="0.01" min="0" label="Default selling price (PKR)" :value="$product->default_selling_price" hint="Used until this product has been sold. After that, invoices suggest the last selling price." required /></div>
        <div class="col-md-6"><x-field name="unit" label="Unit" :value="$product->unit" list="units" required /><datalist id="units">@foreach (\App\Models\Product::UNITS as $u)<option value="{{ $u }}">@endforeach</datalist></div>
    </div>
    <x-field name="description" type="textarea" label="Description" :value="$product->description" />
    @if ($company->fbr_allowed) @include('app.fbr.product-fields') @endif
    <x-switch name="is_active" label="Active" :checked="$product->is_active" hint="Inactive products are not suggested on invoices." />
    <button class="btn btn-primary">Save product</button> <a href="{{ route('app.products.index') }}" class="btn btn-label-secondary">Cancel</a>
</div></form>
@endsection
