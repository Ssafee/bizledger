<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Payment;
use App\Services\DashboardService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request, DashboardService $dashboard)
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', ...($request->filled('from') ? ['after_or_equal:from'] : [])],
            'months' => ['nullable', 'in:6,12'],
        ]);
        $from = $filters['from'] ?? today()->startOfMonth()->toDateString();
        $to = $filters['to'] ?? max($from, today()->endOfMonth()->toDateString());
        $months = (int) ($filters['months'] ?? 12);

        return view('app.dashboard', [
            'from' => $from, 'to' => $to, 'months' => $months,
            'metrics' => $dashboard->metrics($from, $to),
            'monthly' => $dashboard->monthlyTotals($months),
            'topCustomers' => $dashboard->topCustomers($from, $to),
            'recentInvoices' => Invoice::with('customer')->latest('invoice_date')->latest('id')->limit(6)->get(),
            'recentPayments' => Payment::with('invoice.customer')->latest('payment_date')->latest('id')->limit(5)->get(),
        ]);
    }
}
