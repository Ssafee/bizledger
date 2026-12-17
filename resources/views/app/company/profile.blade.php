@extends('layouts.app')
@section('title', 'Company Profile')
@section('content')
<form method="POST" action="{{ route('app.company.profile.update') }}" enctype="multipart/form-data">
    @csrf @method('PUT')
    <div class="row g-6">
        <div class="col-lg-8"><div class="card h-100"><div class="card-body">
            <h5>Business details</h5>
            <p class="text-body-secondary">These appear on your invoices. Invoices you have already issued keep the details they were issued with.</p>
            <x-field name="name" label="Business name" :value="$company->name" required />
            <x-field name="address" type="textarea" label="Address" :value="$company->address" rows="2" />
            <div class="row">
                <div class="col-md-6"><x-field name="city" label="City" :value="$company->city" /></div>
                <div class="col-md-6"><x-field name="province" label="Province" :value="$company->province" :options="array_combine(\App\Models\Company::PROVINCES, \App\Models\Company::PROVINCES)" placeholder="Not set" /></div>
                <div class="col-md-6"><x-field name="phone" label="Phone or mobile" :value="$company->phone" /></div>
                <div class="col-md-6"><x-field name="email" type="email" label="Email" :value="$company->email" /></div>
                <div class="col-12"><x-field name="website" type="url" label="Website" :value="$company->website" placeholder="https://" /></div>
                <div class="col-md-6"><x-field name="ntn" label="NTN" :value="$company->ntn" hint="National Tax Number" /></div>
                <div class="col-md-6"><x-field name="strn" label="STRN" :value="$company->strn" hint="Sales Tax Registration Number. Needed to charge federal sales tax." /></div>
            </div>
        </div></div></div>
        <div class="col-lg-4"><div class="card h-100"><div class="card-body">
            <h5>Branding</h5>
            @if ($company->logo_path)
                <div class="border rounded p-4 text-center mb-3"><img src="{{ route('app.company.logo') }}?v={{ $company->updated_at->timestamp }}" alt="Current logo" style="max-width:100%;max-height:120px"></div>
                <div class="form-check mb-3"><input class="form-check-input" type="checkbox" id="remove_logo" name="remove_logo" value="1"><label class="form-check-label" for="remove_logo">Remove logo</label></div>
            @endif
            <x-field name="logo" type="file" label="{{ $company->logo_path ? 'Replace logo' : 'Logo' }}" accept="image/png,image/jpeg,image/webp" hint="PNG, JPG or WebP, up to 2 MB." />
            <x-field name="primary_color" type="color" label="Brand colour" :value="$company->primary_color" />
            <x-field name="accent_color" type="color" label="Accent colour" :value="$company->accent_color ?? $company->primary_color" />
            <a href="{{ route('app.templates') }}">Preview invoice templates</a>
        </div></div></div>
    </div>
    <div class="mt-6"><button class="btn btn-primary">Save profile</button></div>
</form>
@endsection
