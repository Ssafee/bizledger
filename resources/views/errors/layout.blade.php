<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>@yield('title')</title>
<link rel="stylesheet" href="{{ asset('assets/vendor/css/core.css') }}"></head>
<body><div class="container text-center" style="padding-top:18vh"><h1 class="display-3 mb-2">@yield('code')</h1><h4>@yield('title')</h4><p class="mb-6">@yield('message')</p><a class="btn btn-primary" href="{{ url('/home') }}">Go to dashboard</a></div></body></html>
