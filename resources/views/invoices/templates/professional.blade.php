@extends('invoices.templates.layout')
@section('css')
.bar { border-top: 6px solid {{ $color }}; border-bottom: 1px solid #c9cdd6; padding: 12px 0; }
.box { border: 1px solid #c9cdd6; margin-top: 14px; } .box > tbody > tr > td { width: 50%; padding: 0; } .box > tbody > tr > td + td { border-left: 1px solid #c9cdd6; }
.box .cap { background: #f1f2f5; border-bottom: 1px solid #c9cdd6; padding: 5px 10px; font-weight: bold; } .box .in { padding: 8px 10px; }
.meta td { padding: 3px 0; border-bottom: 1px solid #eceef2; }
.items { border: 1px solid #c9cdd6; } .items th { background: {{ $color }}; color: {{ $onColor }}; } .items td { border-bottom: 1px solid #e4e6eb; } .items .even td { background: #f8f9fb; }
.totals { border: 1px solid #c9cdd6; } .totals td { border-bottom: 1px solid #e4e6eb; } .totals .grand td { border-top: 2px solid {{ $color }}; } .totals .due td { background: #f1f2f5; }
@endsection
@section('header')
<table class="bar"><tr>
    @if ($logo)<td style="width:32%;padding:12px 0"><img class="logo" src="{{ $logo }}" alt=""></td>@endif
    <td style="padding:12px 0"><div class="seller-name">{{ $seller['name'] }}</div>@include('invoices.templates.seller')</td>
</tr></table>
<table class="box"><tr>
    <td><div class="cap">Customer details</div><div class="in">@include('invoices.templates.buyer')</div></td>
    <td><div class="cap">{{ $title }}</div><div class="in">@include('invoices.templates.meta')</div></td>
</tr></table>
@endsection
