<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\User;
use App\Services\InvoiceService;
use App\Services\PaymentService;
use App\Support\Tenant;
use Illuminate\Database\Seeder;

/** One fictional company. Safe to run again: existing records are left alone. */
class DemoCompanySeeder extends Seeder
{
    public function run(Tenant $tenant, InvoiceService $invoices, PaymentService $payments): void
    {
        if (DatabaseSeeder::blocked()) {
            return;
        }

        $company = Company::firstOrCreate(['slug' => 'abc-traders'], [
            'name' => 'ABC Traders', 'address' => 'Shop 14, Example Market', 'city' => 'Lahore', 'province' => 'Punjab',
            'phone' => '042-0000000', 'email' => 'info@abctraders.test', 'primary_color' => '#1f6f5c', 'accent_color' => '#e0a030',
            'default_invoice_template' => 'modern', 'invoice_terms' => 'Payment is due within 15 days. Goods once sold can be exchanged within 7 days.',
            'invoice_footer' => 'Thank you for your business.',
        ]);
        $owner = User::firstOrCreate(['email' => 'owner@abctraders.test'], ['name' => 'Demo Owner', 'password' => 'Owner@12345']);
        $company->users()->syncWithoutDetaching([$owner->id => ['role' => 'owner']]);

        $tenant->run($company, function () use ($invoices, $payments) {
            foreach ([
                ['Cotton Bedsheet Set', 'BED-001', 'pcs', '3250.00'], ['Bath Towel Large', 'TWL-010', 'pcs', '950.00'],
                ['Basmati Rice Premium', 'RICE-25', 'kg', '420.00'], ['Sunflower Cooking Oil', 'OIL-05', 'litre', '560.00'],
                ['Green Tea Carton', 'TEA-24', 'box', '2880.00'], ['LED Bulb 12W', 'LED-12', 'pcs', '350.00'],
                ['Ceiling Fan 56 inch', 'FAN-56', 'pcs', '8900.00'], ['Tissue Paper Carton', 'TIS-48', 'box', '3400.00'],
                ['Electrical Installation', 'SRV-01', 'service', '2500.00'], ['Home Delivery', 'SRV-02', 'service', '500.00'],
            ] as [$name, $sku, $unit, $price]) {
                Product::firstOrCreate(['normalized_name' => Product::normalize($name)], ['name' => $name, 'sku' => $sku, 'unit' => $unit, 'default_selling_price' => $price]);
            }

            $customers = [];
            foreach ([
                ['Chenab General Store', 'Bilal (demo)', '0300-0000001', 'Faisalabad', 'Punjab'],
                ['Margalla Home Centre', 'Sana (demo)', '0300-0000002', 'Islamabad', 'Islamabad Capital Territory'],
                ['Clifton Guest House', 'Hamza (demo)', '0300-0000003', 'Karachi', 'Sindh'],
                ['Khyber Electric Point', 'Zarak (demo)', '0300-0000004', 'Peshawar', 'Khyber Pakhtunkhwa'],
                ['Ravi Restaurant Supplies', 'Ayesha (demo)', '0300-0000005', 'Lahore', 'Punjab'],
                ['Quetta Mart', 'Daniyal (demo)', '0300-0000006', 'Quetta', 'Balochistan'],
            ] as [$name, $person, $phone, $city, $province]) {
                $customers[] = Customer::firstOrCreate(['name' => $name], ['contact_person' => $person, 'phone' => $phone, 'city' => $city, 'province' => $province, 'billing_address' => 'Example Road']);
            }

            if (Invoice::exists()) {
                return;
            }

            // [months ago, day, customer, lines [name, qty, price, % discount, one-off], share paid: 1 full, 0.5 half, 0 none, null draft]
            $plan = [
                [5, 8, 0, [['Basmati Rice Premium', '50', '395.00'], ['Sunflower Cooking Oil', '20', '540.00']], 1],
                [4, 12, 1, [['Cotton Bedsheet Set', '12', '3100.00', '5'], ['Bath Towel Large', '24', '900.00']], 1],
                [3, 5, 3, [['Ceiling Fan 56 inch', '6', '8700.00'], ['Electrical Installation', '1', '2500.00']], 1],
                [3, 19, 2, [['Cotton Bedsheet Set', '8', '3200.00'], ['Custom embroidery on linen', '8', '250.00', null, true]], 1],
                [2, 7, 4, [['Tissue Paper Carton', '10', '3350.00', '3'], ['Green Tea Carton', '4', '2800.00']], 0.5],
                [2, 21, 5, [['Basmati Rice Premium', '100', '410.00'], ['Home Delivery', '1', '1500.00']], 1],
                [1, 3, 0, [['LED Bulb 12W', '60', '340.00'], ['Ceiling Fan 56 inch', '2', '8900.00']], 1],
                [1, 10, 1, [['Bath Towel Large', '30', '940.00', '5']], 0.5],
                [1, 18, 2, [['Green Tea Carton', '5', '2880.00'], ['Gift wrapping', '1', '750.00', null, true]], 0],
                [1, 25, 3, [['LED Bulb 12W', '100', '345.00'], ['Electrical Installation', '2', '2500.00']], 1],
                [0, 2, 4, [['Sunflower Cooking Oil', '40', '560.00'], ['Basmati Rice Premium', '25', '420.00']], 1],
                [0, 6, 5, [['Tissue Paper Carton', '6', '3400.00']], 0.5],
                [0, 9, 0, [['Cotton Bedsheet Set', '10', '3250.00', '10'], ['Home Delivery', '1', '500.00']], 0],
                [0, 12, 1, [['Ceiling Fan 56 inch', '3', '8900.00'], ['Wall bracket set', '3', '450.00', null, true]], null],
            ];

            foreach ($plan as [$monthsAgo, $day, $customer, $lines, $paid]) {
                // Never later than today, so payments are not dated in the future.
                $date = today()->startOfMonth()->subMonths($monthsAgo)->addDays($day - 1)->min(today());
                $invoice = $invoices->save([
                    'customer_id' => $customers[$customer]->id, 'invoice_date' => $date->toDateString(), 'due_date' => $date->copy()->addDays(15)->toDateString(),
                    'invoice_type' => 'commercial', 'template_key' => 'modern', 'terms' => 'Payment is due within 15 days.',
                    'items' => array_map(fn ($l) => [
                        'name' => $l[0], 'unit' => Product::where('name', $l[0])->value('unit') ?? 'service', 'quantity' => $l[1], 'unit_price' => $l[2],
                        'discount_type' => ($l[3] ?? null) ? 'percent' : null, 'discount_value' => $l[3] ?? null, 'one_off' => $l[4] ?? false,
                    ], $lines),
                ], issue: $paid !== null);

                if ($paid) {
                    $payments->record($invoice, [
                        'amount' => $paid === 1 ? $invoice->balance_due : bcdiv($invoice->balance_due, '2', 2),
                        'payment_date' => $date->copy()->addDays(3)->min(today())->toDateString(), 'method' => 'Bank transfer', 'reference' => 'DEMO-'.$invoice->id,
                    ]);
                }
            }
        });
    }
}
