<?php

namespace App\Services\Fbr;

use App\Models\Company;
use App\Models\FbrConnection;
use App\Models\Invoice;
use App\Models\TaxRate;
use App\Support\Decimal;
use Illuminate\Support\Str;

/** Turns a BizLedger invoice into FBR's JSON, and lists anything that is missing. */
class FbrInvoiceBuilder
{
    public function __construct(private FbrClient $client) {}

    /**
     * Details frozen on the invoice come first. Blanks are filled from the
     * current customer, product or company record, so a missing HS code or NTN
     * can be added after the invoice was issued.
     *
     * @return array{payload: array, problems: array<string, string>}
     */
    public function build(Company $company, FbrConnection $connection, Invoice $invoice, ?string $scenario = null): array
    {
        $invoice->loadMissing('items.product', 'customer');
        $problems = [];
        $customer = $invoice->customer;
        $pick = fn (?array $frozen, $live, string $key) => filled($frozen[$key] ?? null) ? $frozen[$key] : $live?->{$key};
        $seller = fn (string $key) => $pick($invoice->company_snapshot, $company, $key);
        $buyer = fn (string $key) => $pick($invoice->customer_snapshot, $customer, $key);

        if ($invoice->invoice_type !== 'sales_tax') {
            $problems['invoice_type'] = 'Only Sales Tax Invoices are sent to FBR.';
        }
        if (blank($connection->seller_registration)) {
            $problems['invoice'] = 'Enter your NTN or CNIC on the FBR page.';
        }
        if (blank($seller('address')) || blank($seller('province'))) {
            $problems['invoice'] = 'Add your address and province in Company Profile.';
        }

        $walkIn = $customer === null;
        $type = $walkIn ? 'Unregistered' : $buyer('fbr_registration_type');
        $registration = FbrConnection::normalizeRegistration($buyer('ntn')) ?? FbrConnection::normalizeRegistration($buyer('cnic'));
        $buyerProvince = $walkIn ? $seller('province') : $buyer('province');
        $buyerAddress = $walkIn ? $seller('address') : ($buyer('billing_address') ?: $buyer('city'));
        $customerProblems = array_filter([
            blank($type) ? 'whether they are registered for sales tax' : null,
            $type === 'Registered' && ! $registration ? 'a valid NTN (7 characters) or CNIC (13 digits)' : null,
            blank($buyerProvince) ? 'province' : null,
            blank($buyerAddress) ? 'address' : null,
        ]);
        if ($customerProblems) {
            $problems['customer_id'] = 'FBR needs more about this customer: '.implode(', ', $customerProblems).'. Add it on the customer page.';
        }

        $items = [];
        foreach ($invoice->items as $i => $item) {
            $field = fn (string $key) => filled($item->{$key}) ? $item->{$key} : $item->product?->{$key};
            $saleType = $field('fbr_sale_type') ?: config('fbr.sale_types.0');
            $kind = Str::lower($saleType);
            $exempt = $kind === 'exempt goods';
            $untaxed = $exempt || $kind === 'goods at zero-rate';

            if ($item->tax_type === TaxRate::PROVINCIAL) {
                $problems["items.$i.tax_rate_id"] = 'Provincial sales tax is not reported to FBR. Put this line on a separate invoice.';
            } elseif ($untaxed && bccomp((string) $item->tax_rate, '0', 3) !== 0) {
                $problems["items.$i.tax_rate_id"] = "The sale type \"$saleType\" cannot have tax.";
            } elseif (! $untaxed && bccomp((string) $item->tax_rate, '0', 3) === 0) {
                $problems["items.$i.tax_rate_id"] = 'Choose the tax rate, or mark the line as exempt or zero-rated.';
            }
            if (! in_array($kind, array_map(Str::lower(...), config('fbr.sale_types')), true)) {
                $problems["items.$i.fbr_sale_type"] = 'This sale type is not supported.';
            }
            if (! preg_match('/^\d{4}\.\d{4}\z/', (string) $field('hs_code'))) {
                $problems["items.$i.hs_code"] = 'Enter the 8-digit HS code, like 6302.2100.';
            }
            if (blank($field('fbr_uom'))) {
                $problems["items.$i.fbr_uom"] = 'Choose the FBR unit of measurement.';
            }

            $items[] = [
                'hsCode' => (string) $field('hs_code'),
                'productDescription' => trim($item->product_name_snapshot.' '.$item->description_snapshot),
                'rate' => $exempt ? 'Exempt' : Decimal::trim($item->tax_rate).'%',
                'uoM' => (string) $field('fbr_uom'),
                'quantity' => (float) $item->quantity,
                'totalValues' => (float) $item->line_total,
                'valueSalesExcludingST' => (float) bcsub($item->line_subtotal, $item->discount_amount, 2),
                'fixedNotifiedValueOrRetailPrice' => 0.0,
                'salesTaxApplicable' => (float) $item->tax_amount,
                'salesTaxWithheldAtSource' => 0.0,
                // FBR error 0091: extra tax must be empty for reduced-rate goods.
                'extraTax' => $kind === 'goods at reduced rate' ? '' : 0.0,
                'furtherTax' => (float) $item->further_tax_amount,
                'sroScheduleNo' => (string) $field('fbr_sro_schedule'),
                'fedPayable' => 0.0,
                'discount' => (float) $item->discount_amount,
                'saleType' => $this->match($connection, '/pdi/v1/transtypecode', 'transactioN_DESC', $saleType),
                'sroItemSerialNo' => (string) $field('fbr_sro_item'),
            ];
        }

        $payload = [
            'invoiceType' => 'Sale Invoice',
            'invoiceDate' => $invoice->invoice_date->toDateString(),
            'sellerNTNCNIC' => (string) $connection->seller_registration,
            'sellerBusinessName' => (string) $seller('name'),
            'sellerProvince' => $this->province($connection, (string) $seller('province')),
            'sellerAddress' => (string) $seller('address'),
            'buyerNTNCNIC' => (string) $registration,
            'buyerBusinessName' => $walkIn ? 'Walk-in customer' : (string) $buyer('name'),
            'buyerProvince' => $this->province($connection, (string) $buyerProvince),
            'buyerAddress' => (string) $buyerAddress,
            'buyerRegistrationType' => (string) $type,
            'invoiceRefNo' => '',
        ];
        if ($scenario) {
            $payload['scenarioId'] = $scenario;
        }

        return ['payload' => $payload + ['items' => $items], 'problems' => $problems];
    }

    /** FBR's own spelling of a province, found by its distinctive word. */
    public function province(FbrConnection $connection, string $name): string
    {
        $word = collect(['PUNJAB', 'SINDH', 'KHYBER', 'BALOCHISTAN', 'CAPITAL', 'GILGIT', 'AZAD'])->first(fn ($w) => str_contains(Str::upper($name), $w));
        foreach ($word ? ($this->client->reference($connection, '/pdi/v1/provinces') ?? []) : [] as $row) {
            if (str_contains(Str::upper($row['stateProvinceDesc'] ?? ''), $word)) {
                return $row['stateProvinceDesc'];
            }
        }

        return Str::upper($name);
    }

    /** FBR's own spelling of a listed value, ignoring letter case. */
    private function match(FbrConnection $connection, string $path, string $key, string $value): string
    {
        foreach ($this->client->reference($connection, $path) ?? [] as $row) {
            if (strcasecmp(trim($row[$key] ?? ''), $value) === 0) {
                return trim($row[$key]);
            }
        }

        return $value;
    }
}
