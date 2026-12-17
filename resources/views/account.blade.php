@extends('layouts.app')
@section('title', auth()->user()->is_super_admin ? 'Admin Profile' : 'My Account')
@section('content')
<div class="row g-6">
    <div class="col-lg-6">
        <div class="card"><div class="card-body">
            <h5>Your details</h5>
            <form method="POST" action="{{ route('user-profile-information.update') }}">
                @csrf @method('PUT')
                <x-field name="name" label="Name" :value="auth()->user()->name" bag="updateProfileInformation" required />
                <x-field name="email" type="email" label="Email" :value="auth()->user()->email" bag="updateProfileInformation" hint="You sign in with this address." required />
                <button class="btn btn-primary">Save details</button>
            </form>
        </div></div>
    </div>
    <div class="col-lg-6">
        <div class="card"><div class="card-body">
            <h5>Change password</h5>
            <form method="POST" action="{{ route('user-password.update') }}">
                @csrf @method('PUT')
                <x-password name="current_password" label="Current password" bag="updatePassword" autocomplete="current-password" />
                <x-password name="password" label="New password" bag="updatePassword" autocomplete="new-password" />
                <x-password name="password_confirmation" label="Repeat new password" bag="updatePassword" autocomplete="new-password" />
                <button class="btn btn-primary">Change password</button>
            </form>
        </div></div>
    </div>
</div>
@endsection
