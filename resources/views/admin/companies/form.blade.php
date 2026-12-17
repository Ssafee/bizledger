@extends('layouts.app')
@section('title', $company->exists ? 'Edit '.$company->name : 'Create Company')
@section('breadcrumb')<li class="breadcrumb-item"><a href="{{ route('admin.companies.index') }}">Companies</a></li>@endsection
@section('content')
@php($owner = $company->exists ? $company->owner() : null)
<form method="POST" action="{{ $company->exists ? route('admin.companies.update', $company) : route('admin.companies.store') }}">
    @csrf @if ($company->exists) @method('PUT') @endif
    <div class="row g-6">
        <div class="col-lg-7"><div class="card h-100"><div class="card-body">
            <h5>Company</h5>
            <x-field name="name" label="Business name" :value="$company->name" required autofocus />
            <div class="row">
                <div class="col-md-6"><x-field name="email" type="email" label="Email" :value="$company->email" /></div>
                <div class="col-md-6"><x-field name="phone" label="Phone" :value="$company->phone" /></div>
            </div>
            <x-field name="address" type="textarea" label="Address" :value="$company->address" rows="2" />
            <div class="row">
                <div class="col-md-6"><x-field name="city" label="City" :value="$company->city" /></div>
                <div class="col-md-6"><x-field name="province" label="Province" :value="$company->province" :options="array_combine(\App\Models\Company::PROVINCES, \App\Models\Company::PROVINCES)" placeholder="Not set" /></div>
            </div>
        </div></div></div>
        <div class="col-lg-5"><div class="card h-100"><div class="card-body">
            <h5>Owner login</h5>
            <x-field name="owner_name" label="Owner name" :value="$owner?->name" required />
            <x-field name="owner_email" type="email" label="Owner email" :value="$owner?->email" hint="The owner signs in with this address." required />
            @unless ($company->exists)
                <x-field name="access" label="How the owner gets access" :options="['password' => 'Set a temporary password', 'invite' => 'Email a link to set a password']" data-toggle-target="#passwordBox" data-toggle-value="password" />
                <div id="passwordBox"><x-field name="owner_password" label="Temporary password" autocomplete="off" hint="At least 8 characters, with letters and numbers. The owner must change it at first sign-in." /></div>
            @endunless
        </div></div></div>
    </div>
    <div class="mt-6"><button class="btn btn-primary">{{ $company->exists ? 'Save changes' : 'Create company' }}</button> <a href="{{ $company->exists ? route('admin.companies.show', $company) : route('admin.companies.index') }}" class="btn btn-label-secondary">Cancel</a></div>
</form>
@endsection
