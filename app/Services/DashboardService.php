<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Dashboard figures. The definitions match section 6.8 of the specification. */
class DashboardService
{
    public function metrics(string $from, string $to): array
    {
        $issued = Invoice::issued()->whereBetween('invoice_date', [$from, $to]);

        return [
            'invoiced' => (string) (clone $issued)->sum('grand_total'),
            'count' => (clone $issued)->count(),
            'by_status' => (clone $issued)->groupBy('status')->pluck(DB::raw('count(*) as total'), 'status')->all(),
            'received' => (string) Payment::whereBetween('payment_date', [$from, $to])->sum('amount'),
            // As of now, whatever the selected range.
            'outstanding' => (string) Invoice::whereIn('status', [Invoice::UNPAID, Invoice::PARTIALLY_PAID])->sum('balance_due'),
        ];
    }

    /** @return array<int, array{label: string, total: string}> oldest month first */
    public function monthlyTotals(int $months = 12): array
    {
        $start = Carbon::today()->startOfMonth()->subMonths($months - 1);
        $totals = Invoice::issued()
            ->whereBetween('invoice_date', [$start->toDateString(), Carbon::today()->endOfMonth()->toDateString()])
            ->selectRaw("DATE_FORMAT(invoice_date, '%Y-%m') as month, SUM(grand_total) as total")
            ->groupBy('month')->toBase()->pluck('total', 'month');

        return collect(range(0, $months - 1))->map(function ($i) use ($start, $totals) {
            $month = $start->copy()->addMonths($i);

            return ['label' => $month->format('M Y'), 'total' => (string) ($totals[$month->format('Y-m')] ?? '0.00')];
        })->all();
    }

    public function topCustomers(string $from, string $to)
    {
        return Invoice::issued()->whereBetween('invoice_date', [$from, $to])->whereNotNull('invoices.customer_id')
            ->join('customers', 'customers.id', '=', 'invoices.customer_id')
            ->groupBy('customers.id', 'customers.name')
            ->selectRaw('customers.id, customers.name, COUNT(*) as invoices, SUM(invoices.grand_total) as total')
            ->orderByDesc('total')->limit(5)->toBase()->get();
    }
}
