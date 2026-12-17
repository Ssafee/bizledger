@extends('invoices.templates.layout')
@section('css')
body { font-size: 10px; color: #000; line-height: 1.35; } .muted, .label, .foot { color: #333; }
.logo { max-height: 42px; filter: grayscale(1); } .seller-name { font-size: 15px; }
.line { border-top: 1px solid #000; margin: 10px 0; }
.items { margin-top: 12px; } .items th { border-top: 1px solid #000; border-bottom: 1px solid #000; padding: 4px; } .items td { padding: 4px; border-bottom: 1px dotted #999; }
.totals td { padding: 2px 4px; } .totals .grand td { border-top: 1px solid #000; border-bottom: 1px solid #000; font-size: 12px; padding: 4px; }
@endsection
@section('header')
<table><tr>
    <td style="width:60%">@if ($logo)<img class="logo" src="{{ $logo }}" alt=""><br>@endif<div class="seller-name">{{ $seller['name'] }}</div>@include('invoices.templates.seller')</td>
    <td><div class="b r" style="font-size:13px">{{ $title }}</div>@include('invoices.templates.meta')</td>
</tr></table>
<div class="line"></div>
<div><span class="label">Bill to</span>@include('invoices.templates.buyer')</div>
@endsection
