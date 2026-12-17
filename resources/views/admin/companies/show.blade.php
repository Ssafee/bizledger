@extends('layouts.app')
@section('title', $company->name)
@section('breadcrumb')<li class="breadcrumb-item"><a href="{{ route('admin.companies.index') }}">Companies</a></li>@endsection
@section('actions')
    <a href="{{ route('admin.companies.edit', $company) }}" class="btn btn-primary">Edit</a>
    @php($next = $company->isActive() ? 'suspended' : 'active')
    <form method="POST" action="{{ route('admin.companies.status', $company) }}" @if ($company->isActive()) data-confirm="Suspend {{ $company->name }}? Its users will be signed out and cannot sign in until you activate it again." data-confirm-button="Suspend" @endif>
        @csrf @method('PATCH')<input type="hidden" name="status" value="{{ $next }}">
        <button class="btn btn-label-{{ $company->isActive() ? 'danger' : 'success' }}">{{ $company->isActive() ? 'Suspend' : 'Activate' }}</button>
    </form>
@endsection
@section('content')
@php($owner = $company->owner())
<div class="row g-6">
    <div class="col-lg-7">
        <div class="card mb-6"><div class="card-body">
            <h5>Company <span class="badge bg-label-{{ $company->isActive() ? 'success' : 'danger' }} ms-2">{{ ucfirst($company->status) }}</span></h5>
            <dl class="row mb-0">
                @foreach (['Email' => $company->email, 'Phone' => $company->phone, 'Address' => $company->address, 'City' => $company->city, 'Province' => $company->province, 'Created' => $company->created_at->format('d M Y')] as $k => $v)
                    <dt class="col-sm-3">{{ $k }}</dt><dd class="col-sm-9">{{ $v ?: 'Not set' }}</dd>
                @endforeach
            </dl>
        </div></div>
        <div class="row g-6">@foreach ($counts as $label => $n)<div class="col-4"><div class="card"><div class="card-body text-center"><h4 class="mb-0">{{ $n }}</h4><small>{{ $label }}</small></div></div></div>@endforeach</div>
    </div>
    <div class="col-lg-5">
        <div class="card mb-6"><div class="card-body">
            <h5>Owner login</h5>
            @if ($owner)
                <p>{{ $owner->name }}<br><span class="text-body-secondary">{{ $owner->email }}</span></p>
                <form method="POST" action="{{ route('admin.companies.owner-password', $company) }}" data-confirm="Set this temporary password? The owner will be signed out everywhere." data-confirm-button="Set password">
                    @csrf @method('PUT')
                    <x-field name="password" label="New temporary password" autocomplete="off" required />
                    <button class="btn btn-label-primary">Reset password</button>
                </form>
            @else <p class="mb-0">This company has no owner login.</p> @endif
        </div></div>
        <div class="card mb-6"><div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-2"><h5 class="mb-0">FBR integration</h5><span class="badge bg-label-{{ $company->fbr_allowed ? 'success' : 'secondary' }}">{{ $company->fbr_allowed ? 'On' : 'Off' }}</span></div>
            <p>{{ match (true) {
                ! $company->fbr_allowed => 'Turn this on to let the company connect its own FBR account.',
                ! $fbr?->is_enabled => 'The company has not connected its FBR account yet.',
                $fbr->environment === 'production' => 'Connected. Real invoices go to FBR.',
                default => 'Connected to the FBR sandbox for testing.',
            } }}</p>
            <form method="POST" action="{{ route('admin.companies.fbr', $company) }}" @if ($company->fbr_allowed) data-confirm="Turn off FBR for {{ $company->name }}? It will not be able to send invoices to FBR. Its saved settings are kept." data-confirm-button="Turn off" @endif>
                @csrf @method('PATCH')<input type="hidden" name="allowed" value="{{ $company->fbr_allowed ? 0 : 1 }}">
                <button class="btn btn-label-{{ $company->fbr_allowed ? 'danger' : 'success' }}">{{ $company->fbr_allowed ? 'Turn off' : 'Turn on' }}</button>
            </form>
        </div></div>
        <div class="card"><div class="card-body">
            <h5>Recent activity</h5>
            <ul class="list-unstyled mb-0">@forelse ($activity as $log)<li class="mb-2">{{ ucfirst($log->action) }} <small class="text-body-secondary">by {{ $log->user?->name ?? 'System' }}, {{ $log->created_at->format('d M Y, h:i A') }}</small></li>@empty<li>Nothing recorded yet.</li>@endforelse</ul>
        </div></div>
    </div>
</div>
@endsection
