<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Http\Requests\InvoiceRequest;
use App\Models\ActivityLog;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\TaxRate;
use App\Services\Fbr\FbrService;
use App\Services\InvoiceDocument;
use App\Services\InvoiceService;
use App\Support\Decimal;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class InvoiceController extends Controller
{
    public function __construct(private Tenant $tenant, private InvoiceService $invoices, private FbrService $fbr) {}

    public function index(Request $request)
    {
        $filters = $request->validate([
            'number' => ['nullable', 'string', 'max:50'],
            'customer' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(array_keys(Invoice::STATUSES))],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ]);

        return view('app.invoices.index', [
            'invoices' => Invoice::with('customer')
                ->when($filters['number'] ?? null, fn ($q, $v) => $q->where('invoice_number', 'like', '%'.addcslashes($v, '%_\\').'%'))
                ->when($filters['customer'] ?? null, fn ($q, $v) => $q->whereHas('customer', fn ($q) => $q->search($v)))
                ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
                ->when($filters['from'] ?? null, fn ($q, $v) => $q->where('invoice_date', '>=', $v))
                ->when($filters['to'] ?? null, fn ($q, $v) => $q->where('invoice_date', '<=', $v))
                ->latest('invoice_date')->latest('id')->paginate(15)->withQueryString(),
        ]);
    }

    public function create(Request $request)
    {
        $company = $this->tenant->company();
        $invoice = new Invoice([
            'invoice_date' => today(), 'invoice_type' => 'commercial',
            'terms' => $company->invoice_terms, 'template_key' => $company->default_invoice_template,
            // Looked up through the tenant scope, so another company's ID gives nothing.
            'customer_id' => Customer::find($request->integer('customer'))?->id,
        ]);

        return $this->form($invoice);
    }

    public function store(InvoiceRequest $request)
    {
        $issue = $request->validated('action') === 'issue';
        $invoice = $this->invoices->save($request->validated(), $issue);

        return $this->saved($invoice, $issue, 'Draft saved.');
    }

    public function show(Invoice $invoice)
    {
        Gate::authorize('view', $invoice);

        return view('app.invoices.show', [
            'invoice' => $invoice->load('items', 'payments', 'customer'),
            'activity' => ActivityLog::with('user')->where('company_id', $this->tenant->id())
                ->where('subject_type', 'invoice')->where('subject_id', $invoice->id)->latest('id')->get(),
        ]);
    }

    public function edit(Invoice $invoice)
    {
        Gate::authorize('update', $invoice);

        return $this->form($invoice->load('items'));
    }

    public function update(InvoiceRequest $request, Invoice $invoice)
    {
        Gate::authorize('update', $invoice);
        $issue = $request->validated('action') === 'issue';
        $invoice = $this->invoices->save($request->validated(), $issue, $invoice);

        return $this->saved($invoice, $issue, 'Draft updated.');
    }

    public function destroy(Invoice $invoice)
    {
        Gate::authorize('delete', $invoice);
        $invoice->delete();

        return redirect()->route('app.invoices.index')->with('success', 'Draft deleted.');
    }

    public function cancel(Request $request, Invoice $invoice)
    {
        Gate::authorize('cancel', $invoice);
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:500']]);
        $this->invoices->cancel($invoice, $data['reason'] ?? null, $request->boolean('reversed_at_fbr'));

        return back()->with('success', 'Invoice cancelled. It stays on record but no longer counts in your totals.');
    }

    public function print(Request $request, Invoice $invoice, InvoiceDocument $document)
    {
        Gate::authorize('view', $invoice);

        return $document->view($this->tenant->company(), $invoice->load('items', 'customer'), $this->template($request));
    }

    public function pdf(Request $request, Invoice $invoice, InvoiceDocument $document)
    {
        Gate::authorize('view', $invoice);

        return $document->pdf($this->tenant->company(), $invoice->load('items', 'customer'), $this->template($request))
            ->download($document->filename($invoice));
    }

    /** The invoice is already committed here, so a problem at FBR never loses it. */
    private function saved(Invoice $invoice, bool $issued, string $draftMessage)
    {
        $flash = ['success', $issued ? "Invoice {$invoice->invoice_number} saved." : $draftMessage];
        if ($issued && $this->fbr->sendsAutomatically($invoice->load('items.product', 'customer'))) {
            try {
                $flash = FbrController::flash($this->fbr->send($invoice));
            } catch (ValidationException $e) {
                $flash = ['warning', "Invoice {$invoice->invoice_number} is saved, but it was not sent to FBR. {$e->getMessage()}"];
            }
        }

        return redirect()->route('app.invoices.show', $invoice)->with(...$flash);
    }

    private function template(Request $request): ?string
    {
        return $request->validate(['template' => ['nullable', Rule::in(array_keys(Company::TEMPLATES))]])['template'] ?? null;
    }

    private function form(Invoice $invoice)
    {
        $company = $this->tenant->company();
        $customer = Customer::find(old('customer_id', $invoice->customer_id));
        $lines = json_decode((string) old('items_json', ''), true) ?? $invoice->items->map(fn ($item) => [
            'name' => $item->product_name_snapshot, 'description' => $item->description_snapshot, 'unit' => $item->unit_snapshot,
            'quantity' => Decimal::trim($item->quantity), 'unit_price' => $item->unit_price,
            'discount_type' => $item->discount_type, 'discount_value' => $item->discount_type ? Decimal::trim($item->discount_value) : '',
            'tax_rate_id' => $item->tax_rate_id, 'one_off' => $item->product_id === null,
        ] + $item->only(Product::FBR_FIELDS))->all();

        $rates = fn (array $types) => TaxRate::whereIn('tax_type', $types)->orderByDesc('effective_from')->orderByDesc('id')->get()
            ->map(fn ($r) => ['id' => $r->id, 'federal' => $r->tax_type === TaxRate::FEDERAL, 'name' => $r->name, 'rate' => $r->rate, 'from' => $r->effective_from->toDateString(), 'to' => $r->effective_to?->toDateString()]);

        return view('app.invoices.form', [
            'furtherRates' => in_array(TaxRate::FEDERAL, $company->authorisedTaxTypes(), true) ? $rates([TaxRate::FURTHER]) : collect(),
            'applyFurther' => $invoice->items->contains(fn ($item) => bccomp((string) $item->further_tax_rate, '0', 3) > 0),
            'fbrOn' => $this->fbr->active() !== null,
            'invoice' => $invoice,
            'customer' => $customer?->only(['id', 'name', 'phone', 'city', 'ntn', 'strn']),
            'lines' => $lines,
            'taxRates' => $rates($company->authorisedTaxTypes()),
        ]);
    }
}
