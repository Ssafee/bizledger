<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\App;
use App\Http\Controllers\HomeController;
use App\Http\Middleware\EnsureFbrAllowed;
use App\Http\Middleware\EnsureSuperAdmin;
use App\Http\Middleware\RequirePasswordChange;
use App\Http\Middleware\SetCurrentCompany;
use Illuminate\Support\Facades\Route;

// Login, logout and password routes are registered by Laravel Fortify.
Route::get('/', HomeController::class);
Route::get('/home', HomeController::class)->name('home');

Route::middleware(['auth', EnsureSuperAdmin::class, RequirePasswordChange::class])
    ->prefix('admin')->name('admin.')->group(function () {
        Route::redirect('/', '/admin/dashboard');
        Route::get('dashboard', Admin\DashboardController::class)->name('dashboard');
        Route::resource('companies', Admin\CompanyController::class)->except('destroy');
        Route::patch('companies/{company}/status', [Admin\CompanyController::class, 'status'])->name('companies.status');
        Route::patch('companies/{company}/fbr', [Admin\CompanyController::class, 'fbr'])->name('companies.fbr');
        Route::put('companies/{company}/owner-password', [Admin\CompanyController::class, 'resetPassword'])->name('companies.owner-password');
        Route::view('profile', 'account')->name('profile');
    });

Route::middleware(['auth', SetCurrentCompany::class, RequirePasswordChange::class])
    ->prefix('app')->name('app.')->group(function () {
        Route::redirect('/', '/app/dashboard');
        Route::get('dashboard', App\DashboardController::class)->name('dashboard');
        Route::view('account', 'account')->name('account');

        Route::get('products/search', [App\ProductController::class, 'search'])->name('products.search');
        Route::resource('products', App\ProductController::class)->except('show');

        Route::get('customers/search', [App\CustomerController::class, 'search'])->name('customers.search');
        Route::resource('customers', App\CustomerController::class);

        Route::resource('invoices', App\InvoiceController::class);
        Route::patch('invoices/{invoice}/cancel', [App\InvoiceController::class, 'cancel'])->name('invoices.cancel');
        Route::get('invoices/{invoice}/pdf', [App\InvoiceController::class, 'pdf'])->name('invoices.pdf');
        Route::get('invoices/{invoice}/print', [App\InvoiceController::class, 'print'])->name('invoices.print');
        Route::resource('invoices.payments', App\PaymentController::class)->only(['index', 'store', 'destroy']);

        Route::middleware(EnsureFbrAllowed::class)->prefix('fbr')->name('fbr.')->controller(App\FbrController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::put('/', 'update')->name('update');
            Route::delete('/', 'disconnect')->name('disconnect');
            Route::get('guide', 'guide')->name('guide');
            Route::post('test', 'test')->name('test');
            Route::get('units', 'units')->name('units');
            Route::post('scenario', 'scenario')->name('scenario');
            Route::post('invoices/{invoice}/check', 'check')->name('check');
            Route::post('invoices/{invoice}/send', 'send')->name('send');
            Route::post('invoices/{invoice}/sandbox', 'sandbox')->name('sandbox');
            Route::put('invoices/{invoice}/number', 'number')->name('number');
        });

        Route::controller(App\CompanyController::class)->group(function () {
            Route::get('company-profile', 'profile')->name('company.profile');
            Route::put('company-profile', 'updateProfile')->name('company.profile.update');
            Route::get('company-logo', 'logo')->name('company.logo');
            Route::get('invoice-templates', 'templates')->name('templates');
            Route::put('invoice-templates', 'updateTemplate')->name('templates.update');
            Route::get('invoice-templates/{template}/preview', 'previewTemplate')->name('templates.preview');
            Route::get('settings', 'settings')->name('settings');
            Route::put('settings', 'updateSettings')->name('settings.update');
            Route::post('tax-rates', 'storeTaxRate')->name('tax-rates.store');
            Route::patch('tax-rates/{taxRate}/end', 'endTaxRate')->name('tax-rates.end');
            Route::delete('tax-rates/{taxRate}', 'destroyTaxRate')->name('tax-rates.destroy');
        });
    });
