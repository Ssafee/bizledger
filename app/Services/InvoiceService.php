<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\TaxRate;
use App\Services\Fbr\FbrService;
use App\Support\Tenant;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InvoiceService
{
    private const MAX_AMOUNT = '9999999999999.99';

    public function __construct(
        private Tenant $tenant,
        private InvoiceCalculator $calculator,
        private InvoiceNumberGenerator $numbers,
        private FbrService $fbr,
    ) {}

    /**
     * Create an invoice, or update a draft. Header, lines, new catalogue products
     * and the serial number are all saved together or not at all.
     */
    public function save(array $data, bool $issue, ?Invoice $invoice = null): Invoice
    {
        return DB::transaction(function () use ($data, $issue, $invoice) {
            // One invoice save at a time per company. This keeps the serials gapless
            // and stops two requests from both creating the same new product.
            $company = Company::whereKey($this->tenant->id())->lockForUpdate()->firstOrFail();

            if ($invoice) {
                $invoice = Invoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();
                if (! $invoice->isDraft()) {
                    throw ValidationException::withMessages(['invoice' => 'Only draft invoices can be edited.']);
                }
            }

            $lines = $this->applyTax($company, $data, array_values($data['items']));
            $amounts = $this->calculator->calculate($lines);
            $this->guardAmounts($lines, $amounts);

            $invoice ??= new Invoice;
            $isNew = ! $invoice->exists;
            $invoice->fill(Arr::only($data, $invoice->getFillable()));
            $invoice->customer_id = $data['customer_id'] ?? null;
            $invoice->currency = $company->currency;
            $invoice->status ??= Invoice::DRAFT;
            $invoice->forceFill($amounts['totals']);
            $invoice->amount_paid = '0.00';
            $invoice->balance_due = $amounts['totals']['grand_total'];
            $invoice->updated_by = Auth::id();
            if ($isNew) {
                $invoice->created_by = Auth::id();
            }
            if ($issue) {
                $this->issue($company, $invoice);
            }
            $invoice->save();

            $invoice->items()->delete();
            foreach ($lines as $i => $line) {
                $product = $this->resolveProduct($line);
                $invoice->items()->create([
                    'product_id' => $product?->id,
                    'position' => $i,
                    'product_name_snapshot' => $line['name'],
                    'description_snapshot' => $line['description'] ?? null,
                    'unit_snapshot' => $line['unit'] ?? null,
                    'quantity' => $line['quantity'],
                    'unit_price' => $line['unit_price'],
                    'discount_type' => $line['discount_type'] ?? null,
                    'discount_value' => $line['discount_value'] ?? '0',
                    'tax_rate_id' => $line['tax_rate_id'],
                    'tax_type' => $line['tax_type'],
                    'tax_name' => $line['tax_name'],
                    'tax_rate' => $line['tax_rate'],
                    'further_tax_rate' => $line['further_tax_rate'],
                ] + $this->fbrFields($line, $product) + $amounts['lines'][$i]);
            }

            if ($issue) {
                $this->fbr->guardIssue($company, $invoice);
                ActivityLog::record($invoice, 'issued', null, $invoice->only(['invoice_number', 'grand_total', 'status']));
            }

            return $invoice;
        }, 3);
    }

    /** Cancel an issued invoice. The record is kept for audit. */
    public function cancel(Invoice $invoice, ?string $reason, bool $reversedAtFbr = false): void
    {
        DB::transaction(function () use ($invoice, $reason, $reversedAtFbr) {
            $invoice = Invoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();
            if ($invoice->isDraft() || $invoice->isCancelled()) {
                throw ValidationException::withMessages(['invoice' => 'Only an issued invoice can be cancelled.']);
            }
            if ($invoice->payments()->exists()) {
                throw ValidationException::withMessages(['invoice' => 'This invoice has payments recorded against it. Remove them before cancelling.']);
            }
            if ($invoice->fbr_status && $invoice->fbr_status !== Invoice::FBR_FAILED && ! $reversedAtFbr) {
                throw ValidationException::withMessages(['invoice' => 'This invoice was sent to FBR. Reverse it with FBR first, then confirm that when you cancel it here.']);
            }
            $before = $invoice->only(['status', 'balance_due']);
            $invoice->status = Invoice::CANCELLED;
            $invoice->cancelled_at = now();
            $invoice->cancel_reason = $reason;
            $invoice->balance_due = '0.00';
            $invoice->updated_by = Auth::id();
            $invoice->save();
            ActivityLog::record($invoice, 'cancelled', $before, $invoice->only(['status', 'balance_due', 'cancel_reason']));
        });
    }

    private function issue(Company $company, Invoice $invoice): void
    {
        $customer = $invoice->customer_id ? Customer::findOrFail($invoice->customer_id) : null;
        $invoice->invoice_number = $this->numbers->next($company, $invoice->invoice_date->year);
        $invoice->issued_at = now();
        // A zero-value invoice has nothing left to collect.
        $invoice->status = bccomp($invoice->balance_due, '0', 2) === 0 ? Invoice::PAID : Invoice::UNPAID;
        $invoice->company_snapshot = self::companySnapshot($company);
        $invoice->customer_snapshot = self::customerSnapshot($customer);
    }

    public static function companySnapshot(Company $company): array
    {
        return $company->only(['name', 'address', 'city', 'province', 'phone', 'email', 'website', 'ntn', 'strn', 'provincial_tax_authority', 'provincial_tax_number', 'invoice_footer']);
    }

    public static function customerSnapshot(?Customer $customer): array
    {
        return $customer?->only(['name', 'contact_person', 'phone', 'email', 'billing_address', 'city', 'province', 'ntn', 'strn', 'cnic', 'fbr_registration_type'])
            ?? ['name' => 'Walk-in customer'];
    }

    /** Link to a product with this name, or add it to the catalogue unless marked one-off. */
    private function resolveProduct(array $line): ?Product
    {
        $product = Product::where('normalized_name', Product::normalize($line['name']))->first();

        $fbr = array_filter(Arr::only($line, Product::FBR_FIELDS), filled(...));
        if ($product) {
            // Remember FBR details the product does not have yet, without replacing any.
            $missing = array_filter($fbr, fn ($value, $key) => blank($product->{$key}), ARRAY_FILTER_USE_BOTH);
            if ($missing) {
                $product->update($missing);
            }

            return $product;
        }
        if ($line['one_off'] ?? false) {
            return null;
        }

        return Product::create([
            'name' => trim(preg_replace('/\s+/u', ' ', $line['name'])),
            'description' => $line['description'] ?? null,
            'unit' => ($line['unit'] ?? null) ?: 'pcs',
            'default_selling_price' => $line['unit_price'],
        ] + $fbr);
    }

    private function fbrFields(array $line, ?Product $product): array
    {
        return collect(Product::FBR_FIELDS)->mapWithKeys(
            fn ($field) => [$field => filled($line[$field] ?? null) ? $line[$field] : $product?->{$field}]
        )->all();
    }

    /** Attach the company's own configured rate to each line, refusing any it may not charge. */
    private function applyTax(Company $company, array $data, array $lines): array
    {
        $errors = [];
        $rates = TaxRate::findMany(array_filter(array_column($lines, 'tax_rate_id')))->keyBy('id');
        $authorised = $company->authorisedTaxTypes();
        $date = date('Y-m-d', strtotime($data['invoice_date']));

        if ($data['invoice_type'] === 'sales_tax' && ! $authorised) {
            $errors['invoice_type'] = 'Set up your tax registration in Settings before issuing Sales Tax Invoices.';
        }

        $further = null;
        if ($data['apply_further_tax'] ?? false) {
            $further = TaxRate::where('tax_type', TaxRate::FURTHER)->orderByDesc('effective_from')->orderByDesc('id')->get()
                ->first(fn (TaxRate $rate) => $rate->isEffectiveOn($date));
            $errors['apply_further_tax'] = match (true) {
                $data['invoice_type'] !== 'sales_tax' => 'Further tax can only be added to a Sales Tax Invoice.',
                ! in_array(TaxRate::FEDERAL, $authorised, true) => 'Your company is not registered to charge federal sales tax.',
                ! $further => 'No further tax rate applies on the invoice date. Add one in Settings.',
                default => null,
            };
        }

        foreach ($lines as $i => &$line) {
            $rate = null;
            if ($id = $line['tax_rate_id'] ?? null) {
                $rate = $rates->get($id);
                $errors["items.$i.tax_rate_id"] = match (true) {
                    $data['invoice_type'] !== 'sales_tax' => 'Tax can only be added to a Sales Tax Invoice.',
                    ! $rate => 'This tax rate is not available.',
                    ! in_array($rate->tax_type, $authorised, true) => 'Your company is not registered to charge this tax.',
                    ! $rate->isEffectiveOn($date) => 'This tax rate does not apply on the invoice date.',
                    default => null,
                };
            }
            $line['tax_rate_id'] = $rate?->id;
            $line['tax_type'] = $rate?->tax_type;
            $line['tax_name'] = $rate?->name;
            $line['tax_rate'] = $rate?->rate ?? '0.000';
            $line['further_tax_rate'] = $further && $rate?->tax_type === TaxRate::FEDERAL && bccomp($rate->rate, '0', 3) > 0 ? $further->rate : '0.000';
        }
        unset($line);

        if ($errors = array_filter($errors)) {
            throw ValidationException::withMessages($errors);
        }

        return $lines;
    }

    private function guardAmounts(array $lines, array $amounts): void
    {
        $errors = [];
        foreach ($amounts['lines'] as $i => $line) {
            if (bccomp($line['discount_amount'], $line['line_subtotal'], 2) > 0) {
                $errors["items.$i.discount_value"] = 'The discount cannot be more than the line amount.';
            }
        }
        foreach (['subtotal', 'grand_total'] as $total) {
            if (bccomp($amounts['totals'][$total], self::MAX_AMOUNT, 2) > 0) {
                $errors['items'] = 'The invoice total is too large.';
            }
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }
    }
}
