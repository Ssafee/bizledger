@extends('invoices.templates.layout')
@section('css')
.hero { background: {{ $color }}; color: {{ $onColor }}; } .hero > tbody > tr > td { padding: 18px; }
.hero .seller-name { font-size: 20px; } .hero .logo-box { background: #fff; padding: 6px; display: inline-block; margin-bottom: 8px; }
.hero .due-label { font-size: 10px; text-transform: uppercase; letter-spacing: 1px; } .hero .due-amount { font-size: 22px; font-weight: bold; line-height: 1.3; white-space: nowrap; }
.parties { margin-top: 16px; } .meta td { padding: 3px 0; }
.items th { border-bottom: 3px solid {{ $accent }}; font-size: 10px; } .items td { border-bottom: 1px solid #dfe2e8; }
.totals .grand td { border-top: 3px solid {{ $accent }}; font-size: 15px; } .totals .due td { background: {{ $color }}; color: {{ $onColor }}; font-size: 13px; padding: 8px 6px; }
@endsection
@section('header')
<table class="hero"><tr>
    <td style="width:58%">@if ($logo)<div class="logo-box"><img class="logo" src="{{ $logo }}" alt=""></div>@endif<div class="seller-name">{{ $seller['name'] }}</div>@include('invoices.templates.seller')</td>
    <td class="r"><div class="b" style="font-size:15px;margin-bottom:14px">{{ $title }}</div><div class="due-label">Amount due</div><div class="due-amount">@money($invoice->balance_due, $cur)</div>@if ($invoice->due_date)<div>by {{ $invoice->due_date->format('d M Y') }}</div>@endif</td>
</tr></table>
<table class="parties"><tr><td style="width:58%"><div class="label">Bill to</div>@include('invoices.templates.buyer')</td><td>@include('invoices.templates.meta')</td></tr></table>
@endsection
