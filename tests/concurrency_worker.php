<?php

// Run by ConcurrencyTest in separate processes: saves N invoices for one company.
use App\Models\Company;
use App\Services\InvoiceService;
use App\Support\Tenant;
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

[, $companyId, $customerId, $count] = $argv;
$app->make(Tenant::class)->set(Company::findOrFail($companyId));
foreach (range(1, (int) $count) as $i) {
    $app->make(InvoiceService::class)->save([
        'customer_id' => (int) $customerId, 'invoice_date' => date('Y-m-d'), 'invoice_type' => 'commercial', 'template_key' => 'classic',
        'items' => [['name' => 'Shared new product', 'quantity' => '1', 'unit_price' => '10.00']],
    ], issue: true);
}
