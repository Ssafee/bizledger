<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>{{ $title }} {{ $invoice->label() }}</title>
<style>
/* Tables instead of flex or grid: the PDF engine supports only CSS 2.1 layout. */
@page { size: A4; margin: 13mm 12mm 16mm; }
* { box-sizing: border-box; }
body { margin: 0; font-family: "DejaVu Sans", Arial, sans-serif; font-size: 11px; line-height: 1.45; color: #23272f; }
table { width: 100%; border-collapse: collapse; }
td, th { vertical-align: top; text-align: left; padding: 0; }
h1, h2, p { margin: 0; }
.r { text-align: right; } .c { text-align: center; } .b { font-weight: bold; } .muted { color: #626a76; } .small { font-size: 10px; }
.logo { max-height: 62px; max-width: 190px; }
.seller-name { font-size: 18px; font-weight: bold; line-height: 1.25; }
.pre { white-space: pre-line; }
.label { font-size: 9px; text-transform: uppercase; letter-spacing: .5px; color: #626a76; }
.items { table-layout: fixed; margin-top: 18px; }
.items thead { display: table-header-group; }
.items tr { page-break-inside: avoid; }
.items th { font-size: 9.5px; padding: 7px 6px; }
.items td { padding: 7px 6px; word-wrap: break-word; overflow-wrap: anywhere; }
.items .num { text-align: right; white-space: nowrap; overflow-wrap: normal; }
/* Tax invoices carry two more columns */
.items.wide td { font-size: 9px; padding: 6px 4px; } .items.wide th { font-size: 8.5px; padding: 6px 4px; }
.after { margin-top: 14px; page-break-inside: avoid; }
.totals td { padding: 4px 6px; }
.totals .grand td { font-size: 13px; font-weight: bold; padding: 7px 6px; }
.totals .due td { font-weight: bold; }
.notes { padding-right: 24px; overflow-wrap: anywhere; }
.notes .label { margin-top: 8px; }
.fbr { margin-top: 16px; page-break-inside: avoid; } .fbr td { vertical-align: middle; }
.foot { margin-top: 26px; text-align: center; color: #626a76; font-size: 10px; page-break-inside: avoid; }
.banner { border: 2px solid #a12626; color: #a12626; text-align: center; font-weight: bold; letter-spacing: 3px; padding: 5px; margin-bottom: 12px; }
.pageno { position: fixed; bottom: -9mm; left: 0; right: 0; text-align: right; font-size: 9px; color: #626a76; }
.pageno span:after { content: counter(page); }
@if (! $pdf)
@media screen { html { background: #e9ebf0; } .sheet { width: 210mm; min-height: 297mm; margin: 24px auto; padding: 13mm 12mm; background: #fff; box-shadow: 0 2px 14px rgba(0,0,0,.13); } }
@media print { .toolbar { display: none; } * { -webkit-print-color-adjust: exact; print-color-adjust: exact; } }
.toolbar { text-align: center; padding: 14px; background: #fff; border-bottom: 1px solid #d9dce3; font-family: Arial, sans-serif; }
.toolbar button { font-size: 14px; padding: 8px 22px; border: 0; border-radius: 6px; background: #696cff; color: #fff; cursor: pointer; }
@endif
@yield('css')
</style>
</head>
<body>
@if ($mode === 'print')<div class="toolbar"><button type="button" onclick="window.print()">Print</button></div>@endif
@if ($pdf)<div class="pageno">{{ $invoice->label() }}, page <span></span></div>@endif
<div class="sheet">
    @if ($invoice->isDraft())<div class="banner">DRAFT, NOT A FINAL INVOICE</div>@elseif ($invoice->isCancelled())<div class="banner">CANCELLED</div>@endif
    @yield('header')
    @include('invoices.templates.items')
    @include('invoices.templates.totals')
    @include('invoices.templates.fbr')
    @if ($seller['invoice_footer'] ?? null)<div class="foot">{{ $seller['invoice_footer'] }}</div>@endif
</div>
@if ($mode === 'print')<script>window.addEventListener('load', function () { window.print(); });</script>@endif
</body>
</html>
