@extends('invoices.templates.layout')
@section('css')
.title { font-size: 24px; font-weight: bold; color: {{ $color }}; line-height: 1.2; margin-bottom: 6px; }
.meta td { padding: 2px 0; }
.parties { margin-top: 20px; } .parties > tbody > tr > td { border-top: 2px solid {{ $color }}; padding: 8px 14px 0 0; width: 50%; }
.items th { border-bottom: 1px solid #23272f; color: #626a76; }
.items td { border-bottom: 1px solid #e4e6eb; }
.totals .grand td { background: {{ $color }}; color: {{ $onColor }}; font-size: 14px; padding: 10px 8px; }
@endsection
@section('header')
<table><tr>
    <td style="width:55%">@if ($logo)<img class="logo" src="{{ $logo }}" alt="">@else<div class="seller-name">{{ $seller['name'] }}</div>@endif</td>
    <td><div class="title r">{{ $title }}</div>@include('invoices.templates.meta')</td>
</tr></table>
<table class="parties"><tr>
    <td><div class="label">From</div><div class="b" style="font-size:13px">{{ $seller['name'] }}</div>@include('invoices.templates.seller')</td>
    <td><div class="label">Bill to</div>@include('invoices.templates.buyer')</td>
</tr></table>
@endsection
