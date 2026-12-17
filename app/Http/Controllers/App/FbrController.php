<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Http\Requests\FbrConnectionRequest;
use App\Models\ActivityLog;
use App\Models\FbrConnection;
use App\Models\FbrSubmission;
use App\Models\Invoice;
use App\Services\Fbr\FbrClient;
use App\Services\Fbr\FbrInvoiceBuilder;
use App\Services\Fbr\FbrService;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class FbrController extends Controller
{
    public function __construct(private Tenant $tenant, private FbrService $fbr, private FbrClient $client) {}

    public function index(FbrInvoiceBuilder $builder)
    {
        Gate::authorize('manage-company');
        $connection = FbrConnection::firstOrNew();
        $company = $this->tenant->company();

        return view('app.fbr.index', [
            'connection' => $connection,
            'passed' => FbrSubmission::where('environment', FbrConnection::SANDBOX)->where('outcome', FbrClient::VALID)->whereNotNull('scenario')
                ->groupBy('scenario')->selectRaw('scenario, MAX(fbr_invoice_number) as number')->pluck('number', 'scenario'),
            'recent' => FbrSubmission::latest('id')->limit(10)->get(),
            'sample' => [
                'invoiceType' => 'Sale Invoice', 'invoiceDate' => today()->toDateString(),
                'sellerBusinessName' => $company->name,
                'sellerProvince' => $connection->exists ? $builder->province($connection, (string) $company->province) : strtoupper((string) $company->province),
                'sellerAddress' => (string) $company->address,
                'buyerNTNCNIC' => '', 'buyerBusinessName' => '', 'buyerProvince' => '', 'buyerAddress' => '', 'buyerRegistrationType' => 'Registered', 'invoiceRefNo' => '',
                'items' => [[
                    'hsCode' => '', 'productDescription' => '', 'rate' => '', 'uoM' => '', 'quantity' => 1, 'totalValues' => 0, 'valueSalesExcludingST' => 0,
                    'fixedNotifiedValueOrRetailPrice' => 0, 'salesTaxApplicable' => 0, 'salesTaxWithheldAtSource' => 0, 'extraTax' => 0, 'furtherTax' => 0,
                    'sroScheduleNo' => '', 'fedPayable' => 0, 'discount' => 0, 'saleType' => '', 'sroItemSerialNo' => '',
                ]],
            ],
        ]);
    }

    public function guide()
    {
        return view('app.fbr.guide');
    }

    public function update(FbrConnectionRequest $request)
    {
        $data = $request->validated();
        $data['seller_registration'] = FbrConnection::normalizeRegistration($data['seller_registration']);
        $connection = FbrConnection::firstOrNew();
        $before = $connection->only(['is_enabled', 'environment', 'seller_registration', 'auto_submit']);
        // An empty token box means "keep the saved one".
        $changed = array_keys(array_filter(['sandbox_token' => $data['sandbox_token'] ?? null, 'production_token' => $data['production_token'] ?? null]));
        $connection->fill(array_filter($data, fn ($value) => $value !== null))->save();
        ActivityLog::record($this->tenant->company(), 'FBR settings updated', $before,
            $connection->only(array_keys($before)) + ['tokens_replaced' => $changed]);

        if (blank($connection->token())) {
            return back()->with('success', 'FBR settings saved.');
        }
        [$ok, $message] = $this->runTest($connection);

        return back()->with($ok ? 'success' : 'warning', 'FBR settings saved. '.$message);
    }

    public function test()
    {
        Gate::authorize('manage-company');
        $connection = FbrConnection::firstOrFail();
        [$ok, $message] = $this->runTest($connection);

        return back()->with($ok ? 'success' : 'error', $message);
    }

    /** Forget the tokens. Invoices already registered are not affected. */
    public function disconnect()
    {
        Gate::authorize('manage-company');
        $connection = FbrConnection::firstOrFail();
        $connection->forceFill(['is_enabled' => false, 'sandbox_token' => null, 'production_token' => null, 'tested_at' => null, 'test_result' => null])->save();
        ActivityLog::record($this->tenant->company(), 'FBR disconnected');

        return back()->with('success', 'FBR disconnected and the saved tokens deleted.');
    }

    /** Units FBR allows for an HS code, or all units. */
    public function units(Request $request)
    {
        $hs = $request->validate(['hs_code' => ['nullable', 'regex:/^\d{4}\.\d{4}\z/']])['hs_code'] ?? null;
        $connection = $this->fbr->active();
        $list = ! $connection ? [] : ($hs
            ? $this->client->reference($connection, '/pdi/v2/HS_UOM', ['hs_code' => $hs, 'annexure_id' => 3])
            : $this->client->reference($connection, '/pdi/v1/uom'));

        return collect($list ?? [])->pluck('description')->filter()->values();
    }

    public function scenario(Request $request)
    {
        Gate::authorize('manage-company');
        $data = $request->validate([
            'scenario' => ['required', Rule::in(array_keys(config('fbr.scenarios')))],
            'json' => ['required', 'string', 'max:50000', 'json'],
        ]);
        $payload = json_decode($data['json'], true);
        if (! is_array($payload) || ! is_array($payload['items'] ?? null)) {
            return back()->withInput()->withErrors(['json' => 'The JSON must be one invoice with an "items" list.']);
        }
        $connection = FbrConnection::firstOrFail();

        return $this->testResult($this->fbr->sendTestJson($connection, $data['scenario'], $payload), $data['scenario'])->withInput();
    }

    public function check(Invoice $invoice)
    {
        Gate::authorize('view', $invoice);
        $result = $this->fbr->check($invoice->load('items.product', 'customer'));

        return $result['outcome'] === FbrClient::VALID
            ? back()->with('success', 'FBR found no problems with this invoice. It has not been registered yet.')
            : back()->with('error', 'FBR check: '.$result['error']);
    }

    public function send(Request $request, Invoice $invoice)
    {
        Gate::authorize('view', $invoice);
        $invoice = $this->fbr->send($invoice->load('items.product', 'customer'), $request->boolean('confirmed_missing'));

        return back()->with(...self::flash($invoice));
    }

    public function sandbox(Request $request, Invoice $invoice)
    {
        Gate::authorize('view', $invoice);
        $scenario = $request->validate(['scenario' => ['required', Rule::in(array_keys(config('fbr.scenarios')))]])['scenario'];

        return $this->testResult($this->fbr->sendTest($invoice->load('items.product', 'customer'), $scenario), $scenario);
    }

    public function number(Request $request, Invoice $invoice)
    {
        Gate::authorize('manage-company');
        Gate::authorize('view', $invoice);
        $data = $request->validate([
            'fbr_invoice_number' => ['required', 'string', 'regex:/^[0-9A-Z]{7,13}DI\d{13}\z/', Rule::unique('invoices')->where('company_id', $this->tenant->id())],
        ], ['fbr_invoice_number.regex' => 'Copy the full number from IRIS, like 7000007DI1747119701593.']);
        $this->fbr->recordNumber($invoice, $data['fbr_invoice_number']);

        return back()->with('success', 'FBR invoice number saved.');
    }

    /** @return array{0: string, 1: string} session key and message */
    public static function flash(Invoice $invoice): array
    {
        return match ($invoice->fbr_status) {
            Invoice::FBR_SENT => ['success', "Registered with FBR. FBR invoice number: {$invoice->fbr_invoice_number}"],
            Invoice::FBR_FAILED => ['error', "Invoice {$invoice->invoice_number} is saved, but FBR did not register it. {$invoice->fbr_error}"],
            default => ['warning', "Invoice {$invoice->invoice_number} is saved, but it is not clear whether FBR registered it. Check in IRIS before sending it again."],
        };
    }

    private function testResult(array $result, string $scenario)
    {
        return $result['outcome'] === FbrClient::VALID
            ? back()->with('success', "$scenario passed. Sandbox number: {$result['number']}")
            : back()->with('error', "$scenario: ".$result['error']);
    }

    private function runTest(FbrConnection $connection): array
    {
        if (blank($connection->token())) {
            return [false, "Enter the {$connection->environment} token first."];
        }
        [$ok, $message] = $this->client->test($connection, $connection->environment);
        $connection->forceFill(['tested_at' => now(), 'test_result' => $ok ? 'ok' : $message])->save();

        return [$ok, $message];
    }
}
