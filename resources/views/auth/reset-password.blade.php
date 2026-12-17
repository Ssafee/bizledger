@extends('layouts.auth')
@section('title', 'Set password')
@section('heading', 'Set your password')
@section('intro', 'Use at least 8 characters, with letters and numbers.')
@section('content')
<form method="POST" action="{{ route('password.update') }}">
    @csrf
    <input type="hidden" name="token" value="{{ $request->route('token') }}">
    <x-field name="email" type="email" label="Email" :value="$request->email" required autocomplete="username" />
    <x-password name="password" label="New password" autocomplete="new-password" />
    <x-password name="password_confirmation" label="Repeat new password" autocomplete="new-password" />
    <button class="btn btn-primary w-100" type="submit">Save password</button>
</form>
@endsection
