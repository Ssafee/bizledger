<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Services\Fbr\QrCode;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/** Builds the one set of data that all five templates, print and PDF share. */
class InvoiceDocument
{
    public function __construct(private InvoiceCalculator $calculator) {}

    public function view(Company $company, Invoice $invoice, ?string $template = null, string $mode = 'print'): View
    {
        return view('invoices.templates.'.$this->template($template ?? $invoice->template_key), $this->data($company, $invoice, $mode));
    }

    public function pdf(Company $company, Invoice $invoice, ?string $template = null)
    {
        return Pdf::loadView(
            'invoices.templates.'.$this->template($template ?? $invoice->template_key),
            $this->data($company, $invoice, 'pdf')
        )->setPaper('a4');
    }

    public function filename(Invoice $invoice): string
    {
        return Str::slug($invoice->label()).'.pdf';
    }

    /** An unsaved example invoice, used to preview templates. */
    public function sample(Company $company): Invoice
    {
        $lines = [
            ['Cotton Bedsheet Set', 'Double bed, 4 pieces', 'pcs', '6', '3250.00', null, '0'],
            ['Basmati Rice', 'Premium, 25 kg bag', 'box', '4', '8400.00', 'percent', '5'],
            ['Delivery and installation', null, 'service', '1', '2500.00', null, '0'],
        ];
        $input = array_map(fn ($l) => ['quantity' => $l[3], 'unit_price' => $l[4], 'discount_type' => $l[5], 'discount_value' => $l[6], 'tax_rate' => '0'], $lines);
        $amounts = $this->calculator->calculate($input);

        $invoice = new Invoice([
            'invoice_date' => Carbon::today(), 'due_date' => Carbon::today()->addDays(15), 'invoice_type' => 'commercial',
            'notes' => 'This is a sample invoice.', 'terms' => $company->invoice_terms ?: 'Payment is due within 15 days.',
        ]);
        $invoice->forceFill($amounts['totals'] + [
            'invoice_number' => $company->invoice_prefix.'-SAMPLE', 'status' => Invoice::PARTIALLY_PAID, 'currency' => $company->currency,
            'amount_paid' => '20000.00', 'balance_due' => bcsub($amounts['totals']['grand_total'], '20000', 2),
        ]);
        $invoice->setRelation('customer', new Customer(['name' => 'Sample Customer', 'billing_address' => '12 Example Road', 'city' => 'Lahore', 'phone' => '0300 0000000']));
        $invoice->setRelation('items', collect($lines)->map(fn ($l, $i) => new InvoiceItem([
            'product_name_snapshot' => $l[0], 'description_snapshot' => $l[1], 'unit_snapshot' => $l[2],
            'quantity' => $l[3], 'unit_price' => $l[4],
        ] + $amounts['lines'][$i])));

        return $invoice;
    }

    private function template(string $key): string
    {
        return array_key_exists($key, Company::TEMPLATES) ? $key : 'classic';
    }

    private function data(Company $company, Invoice $invoice, string $mode): array
    {
        return [
            'mode' => $mode,
            'pdf' => $mode === 'pdf',
            'cur' => $invoice->currency,
            'place' => fn (array $party) => implode(', ', array_filter([$party['city'] ?? null, $party['province'] ?? null])),
            'invoice' => $invoice,
            'title' => Invoice::TYPES[$invoice->invoice_type],
            // Issued invoices print the details as they were on the day of issue.
            'seller' => $invoice->company_snapshot ?? InvoiceService::companySnapshot($company),
            'buyer' => $invoice->customer_snapshot ?? InvoiceService::customerSnapshot($invoice->customer),
            'logo' => $company->logoDataUri(),
            'color' => $this->hex($company->primary_color, '#696cff'),
            'accent' => $this->hex($company->accent_color, $this->hex($company->primary_color, '#696cff')),
            'onColor' => $this->readableOn($this->hex($company->primary_color, '#696cff')),
            'hasDiscount' => bccomp($invoice->discount_total, '0', 2) > 0,
            'hasTax' => $invoice->invoice_type === 'sales_tax',
            'taxBreakdown' => $invoice->items->filter(fn ($i) => $i->tax_type)
                ->groupBy(fn ($i) => $i->tax_name.' @ '.$i->tax_rate)
                ->map(fn ($items) => [
                    'name' => $items[0]->tax_name, 'rate' => $items[0]->tax_rate,
                    'amount' => $items->reduce(fn ($sum, $i) => bcadd($sum, $i->tax_amount, 2), '0.00'),
                ])->values()
                ->concat($invoice->items->filter(fn ($i) => bccomp((string) ($i->further_tax_rate ?? '0'), '0', 3) > 0)
                    ->groupBy('further_tax_rate')->map(fn ($items, $rate) => [
                        'name' => 'Further tax', 'rate' => (string) $rate,
                        'amount' => $items->reduce(fn ($sum, $i) => bcadd($sum, $i->further_tax_amount, 2), '0.00'),
                    ])->values()),
            // Only for invoices FBR has really registered, never for sandbox tests.
            'fbr' => $invoice->fbr_status === Invoice::FBR_SENT && $invoice->fbr_invoice_number ? [
                'number' => $invoice->fbr_invoice_number,
                'qr' => QrCode::dataUri($invoice->fbr_invoice_number),
                'logo' => 'data:image/png;base64,'.base64_encode(file_get_contents(resource_path('images/fbr-digital-invoicing.png'))),
            ] : null,
        ];
    }

    private function hex(?string $value, string $default): string
    {
        return $value && preg_match('/^#[0-9a-f]{6}\z/i', $value) ? $value : $default;
    }

    private function readableOn(string $hex): string
    {
        [$r, $g, $b] = sscanf($hex, '#%02x%02x%02x');

        return ($r * 299 + $g * 587 + $b * 114) / 1000 > 160 ? '#1f2430' : '#ffffff';
    }
}
