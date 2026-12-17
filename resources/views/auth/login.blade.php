@extends('layouts.auth')
@section('title', 'Sign in')
@section('heading', 'Sign in')
@section('intro', 'Use the email address and password for your account.')
@section('content')
<form method="POST" action="{{ route('login') }}">
    @csrf
    <x-field name="email" type="email" label="Email" required autofocus autocomplete="username" />
    <x-password name="password" label="Password" autocomplete="current-password" />
    <div class="d-flex justify-content-between mb-6">
        <div class="form-check mb-0"><input class="form-check-input" type="checkbox" id="remember" name="remember"><label class="form-check-label" for="remember">Remember me</label></div>
        <a href="{{ route('password.request') }}">Forgot password?</a>
    </div>
    <button class="btn btn-primary w-100" type="submit">Sign in</button>
</form>
@endsection
