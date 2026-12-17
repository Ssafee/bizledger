<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Invoice;
use App\Models\User;

class DashboardController extends Controller
{
    /** Platform counts only; no company's business records are shown. */
    public function __invoke()
    {
        return view('admin.dashboard', [
            'stats' => [
                'companies' => Company::count(),
                'active' => Company::where('status', 'active')->count(),
                'suspended' => Company::where('status', 'suspended')->count(),
                'users' => User::where('is_super_admin', false)->count(),
                'invoices' => Invoice::withoutGlobalScope('company')->issued()->count(),
            ],
            'recent' => Company::with('users')->latest('id')->limit(5)->get(),
        ]);
    }
}
