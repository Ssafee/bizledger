@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
@php($range = \Illuminate\Support\Carbon::parse($from)->format('d M Y').' to '.\Illuminate\Support\Carbon::parse($to)->format('d M Y'))
<form method="GET" class="card mb-6"><div class="card-body row g-3 align-items-end">
    <div class="col-sm-4 col-lg-3"><label class="form-label" for="from">From</label><input class="form-control" type="date" id="from" name="from" value="{{ $from }}"></div>
    <div class="col-sm-4 col-lg-3"><label class="form-label" for="to">To</label><input class="form-control" type="date" id="to" name="to" value="{{ $to }}"></div>
    <input type="hidden" name="months" value="{{ $months }}">
    <div class="col-sm-4"><button class="btn btn-primary">Apply</button> <a class="btn btn-label-secondary" href="{{ route('app.dashboard') }}">This month</a></div>
</div></form>
<div class="row g-6 mb-6">
    <div class="col-sm-6 col-xl-3"><x-stat label="Total invoiced" :value="\App\Support\Decimal::money($metrics['invoiced'])" icon="receipt" :hint="$range" /></div>
    <div class="col-sm-6 col-xl-3"><x-stat label="Payments received" :value="\App\Support\Decimal::money($metrics['received'])" icon="wallet" tone="success" :hint="$range" /></div>
    <div class="col-sm-6 col-xl-3"><x-stat label="Outstanding" :value="\App\Support\Decimal::money($metrics['outstanding'])" icon="time-five" tone="danger" hint="All open invoices, as of now" /></div>
    <div class="col-sm-6 col-xl-3">
        <div class="card h-100"><div class="card-body">
            <div class="d-flex justify-content-between align-items-start mb-2"><span class="text-body-secondary">Invoices issued</span><span class="avatar avatar-sm"><span class="avatar-initial rounded bg-label-info"><i class="icon-base bx bx-file"></i></span></span></div>
            <h4 class="mb-1">{{ $metrics['count'] }}</h4>
            <small>@foreach (['paid', 'partially_paid', 'unpaid'] as $s)<span class="text-nowrap me-2"><strong>{{ $metrics['by_status'][$s] ?? 0 }}</strong> {{ strtolower(\App\Models\Invoice::STATUSES[$s][0]) }}</span>@endforeach</small>
        </div></div>
    </div>
</div>
<div class="row g-6 mb-6">
    <div class="col-xl-8"><div class="card h-100">
        <div class="card-header d-flex justify-content-between align-items-center"><h5 class="mb-0">Invoiced per month</h5>
            <div class="btn-group btn-group-sm">@foreach ([6, 12] as $m)<a class="btn btn-outline-primary {{ $months === $m ? 'active' : '' }}" href="{{ route('app.dashboard', ['from' => $from, 'to' => $to, 'months' => $m]) }}">{{ $m }} months</a>@endforeach</div>
        </div>
        <div class="card-body">
            <div id="monthlyChart" data-labels='@json(array_column($monthly, 'label'))' data-values='@json(array_map('floatval', array_column($monthly, 'total')))' role="img" aria-label="Column chart of invoiced totals per month. The same figures are in the table below."></div>
            <details><summary class="small text-body-secondary">Show as table</summary>
                <table class="table table-sm mt-2"><thead><tr><th>Month</th><th class="text-end">Invoiced</th></tr></thead><tbody>@foreach ($monthly as $m)<tr><td>{{ $m['label'] }}</td><td class="text-end">@money($m['total'])</td></tr>@endforeach</tbody></table>
            </details>
        </div>
    </div></div>
    <div class="col-xl-4"><div class="card h-100">
        <div class="card-header"><h5 class="mb-0">Top customers</h5><small class="text-body-secondary">{{ $range }}</small></div>
        <div class="card-body">
            @forelse ($topCustomers as $c)
                <div class="d-flex justify-content-between mb-4 gap-3"><div class="text-truncate"><a href="{{ route('app.customers.show', $c->id) }}">{{ $c->name }}</a><br><small class="text-body-secondary">{{ $c->invoices }} {{ Str::plural('invoice', $c->invoices) }}</small></div><span class="fw-medium text-nowrap">@money($c->total)</span></div>
            @empty <x-empty icon="group" title="No invoices in this period" /> @endforelse
        </div>
    </div></div>
</div>
<div class="row g-6">
    <div class="col-xl-8"><div class="card h-100">
        <div class="card-header d-flex justify-content-between align-items-center"><h5 class="mb-0">Recent invoices</h5><a href="{{ route('app.invoices.index') }}">View all</a></div>
        @include('app.invoices.table', ['invoices' => $recentInvoices, 'hideBalance' => true])
    </div></div>
    <div class="col-xl-4"><div class="card h-100">
        <div class="card-header"><h5 class="mb-0">Recent payments</h5></div>
        <div class="card-body">
            @forelse ($recentPayments as $p)
                <div class="d-flex justify-content-between mb-4 gap-3"><div class="text-truncate"><a href="{{ route('app.invoices.show', $p->invoice_id) }}">{{ $p->invoice->label() }}</a><br><small class="text-body-secondary">{{ $p->payment_date->format('d M Y') }}, {{ $p->invoice->customerName() }}</small></div><span class="fw-medium text-nowrap">@money($p->amount)</span></div>
            @empty <x-empty icon="wallet" title="No payments yet" /> @endforelse
        </div>
    </div></div>
</div>
@endsection
@push('scripts')
<script src="{{ asset('assets/vendor/libs/apex-charts/apexcharts.js') }}"></script>
<script src="{{ asset('assets/js/dashboard.js') }}"></script>
@endpush
