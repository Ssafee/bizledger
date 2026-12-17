@extends('layouts.auth')
@section('title', 'Forgot password')
@section('heading', 'Forgot your password?')
@section('intro', 'Enter your email address and we will send you a link to set a new one.')
@section('content')
<form method="POST" action="{{ route('password.email') }}">
    @csrf
    <x-field name="email" type="email" label="Email" required autofocus />
    <button class="btn btn-primary w-100 mb-4" type="submit">Send link</button>
</form>
<div class="text-center"><a href="{{ route('login') }}">Back to sign in</a></div>
@endsection
