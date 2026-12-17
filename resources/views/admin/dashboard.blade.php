@extends('layouts.app')
@section('title', 'Dashboard')
@section('actions')<a href="{{ route('admin.companies.create') }}" class="btn btn-primary"><i class="icon-base bx bx-plus me-1"></i>Create company</a>@endsection
@section('content')
<div class="row g-6 mb-6">
    <div class="col-sm-6 col-xl-3"><x-stat label="Companies" :value="$stats['companies']" icon="buildings" /></div>
    <div class="col-sm-6 col-xl-3"><x-stat label="Active" :value="$stats['active']" icon="check-circle" tone="success" :hint="$stats['suspended'].' suspended'" /></div>
    <div class="col-sm-6 col-xl-3"><x-stat label="Company users" :value="$stats['users']" icon="group" tone="info" /></div>
    <div class="col-sm-6 col-xl-3"><x-stat label="Invoices issued" :value="$stats['invoices']" icon="receipt" tone="warning" hint="Across the platform" /></div>
</div>
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center"><h5 class="mb-0">Newest companies</h5><a href="{{ route('admin.companies.index') }}">View all</a></div>
    @include('admin.companies.table', ['companies' => $recent])
</div>
@endsection
