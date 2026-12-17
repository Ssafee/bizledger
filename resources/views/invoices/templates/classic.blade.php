@extends('invoices.templates.layout')
@section('css')
.top { text-align: center; border-bottom: 3px double {{ $color }}; padding-bottom: 10px; }
.top .seller-name { font-size: 22px; color: {{ $color }}; }
.doc { text-align: center; margin: 10px 0; } .doc span { border: 1px solid {{ $color }}; padding: 3px 16px; font-weight: bold; font-size: 13px; }
.meta td { padding: 2px 0; }
.items, .items th, .items td { border: 1px solid #7d8490; }
.items th { background: #f1f2f5; }
.totals td { border: 1px solid #7d8490; }
.totals .grand td { background: #f1f2f5; }
@endsection
@section('header')
<div class="top">@if ($logo)<img class="logo" src="{{ $logo }}" alt=""><br>@endif<div class="seller-name">{{ $seller['name'] }}</div>@include('invoices.templates.seller')</div>
<div class="doc"><span>{{ $title }}</span></div>
<table><tr><td style="width:58%"><div class="label">Bill to</div>@include('invoices.templates.buyer')</td><td>@include('invoices.templates.meta')</td></tr></table>
@endsection
