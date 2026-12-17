<?php

namespace App\Services\Fbr;

use App\Models\ActivityLog;
use App\Models\Company;
use App\Models\FbrConnection;
use App\Models\FbrSubmission;
use App\Models\Invoice;
use App\Models\TaxRate;
use App\Support\Tenant;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FbrService
{
    public function __construct(private Tenant $tenant, private FbrClient $client, private FbrInvoiceBuilder $builder) {}

    /** The company's connection, only while the Super Admin allows it and the company has it on. */
    public function active(): ?FbrConnection
    {
        return $this->tenant->company()->fbr_allowed
            ? FbrConnection::where('is_enabled', true)->first()
            : null;
    }

    /** Is this an invoice that goes to FBR by itself when issued? */
    public function sendsAutomatically(Invoice $invoice): bool
    {
        $connection = $this->active();

        return $connection?->isLive() && $connection->auto_submit && $this->applies($invoice);
    }

    /** Sales tax invoices, except those that carry only provincial tax. */
    public function applies(Invoice $invoice): bool
    {
        return $invoice->invoice_type === 'sales_tax'
            && $invoice->items->contains(fn ($item) => $item->tax_type !== TaxRate::PROVINCIAL);
    }

    /** Stop an invoice being issued when FBR would certainly refuse it. Runs inside the save transaction. */
    public function guardIssue(Company $company, Invoice $invoice): void
    {
        if ($this->sendsAutomatically($invoice)) {
            $this->failIfIncomplete($this->builder->build($company, $this->active(), $invoice)['problems']);
        }
    }

    /** Ask FBR to check an invoice without registering it. */
    public function check(Invoice $invoice): array
    {
        $connection = $this->live();
        $built = $this->builder->build($this->tenant->company(), $connection, $invoice);
        $this->failIfIncomplete($built['problems']);
        $result = $this->client->invoice($connection, FbrConnection::PRODUCTION, 'validate', $built['payload']);
        $this->log($result, FbrConnection::PRODUCTION, 'validate', $built['payload'], $invoice);

        return $result;
    }

    /**
     * Register an issued invoice with FBR.
     *
     * @param  bool  $confirmedMissing  the user has checked in IRIS that an earlier, unclear attempt did not go through
     */
    public function send(Invoice $invoice, bool $confirmedMissing = false): Invoice
    {
        $connection = $this->live();
        if ($invoice->isDraft() || $invoice->isCancelled()) {
            throw ValidationException::withMessages(['fbr' => 'Only an issued invoice can be sent to FBR.']);
        }
        $built = $this->builder->build($this->tenant->company(), $connection, $invoice);
        $this->failIfIncomplete($built['problems']);

        set_time_limit(120);
        // Claim the invoice first, so a double click or second tab cannot send it twice.
        DB::transaction(function () use ($invoice, $confirmedMissing) {
            $row = Invoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();
            $error = match (true) {
                $row->isCancelled() => 'This invoice has been cancelled.',
                $row->fbr_status === Invoice::FBR_SENT => 'This invoice is already registered with FBR.',
                $row->fbr_status === Invoice::FBR_SENDING && ! $row->fbrIsUnclear() => 'This invoice is being sent right now. Refresh the page in a moment.',
                $row->fbrIsUnclear() && ! $confirmedMissing => 'Check in IRIS whether this invoice is already there before sending it again.',
                default => null,
            };
            if ($error) {
                throw ValidationException::withMessages(['fbr' => $error]);
            }
            $row->forceFill(['fbr_status' => Invoice::FBR_SENDING, 'fbr_attempted_at' => now(), 'fbr_error' => null])->save();
        });

        $result = $this->client->invoice($connection, FbrConnection::PRODUCTION, 'post', $built['payload']);

        // Save FBR's answer before anything else can fail.
        $invoice->refresh()->forceFill(match ($result['outcome']) {
            FbrClient::VALID => ['fbr_status' => Invoice::FBR_SENT, 'fbr_invoice_number' => $result['number'], 'fbr_submitted_at' => now(), 'fbr_error' => null],
            FbrClient::INVALID => ['fbr_status' => Invoice::FBR_FAILED, 'fbr_error' => $result['error']],
            default => ['fbr_status' => Invoice::FBR_UNKNOWN, 'fbr_error' => $result['error']],
        })->save();
        $this->log($result, FbrConnection::PRODUCTION, 'post', $built['payload'], $invoice);
        ActivityLog::record($invoice, match ($result['outcome']) {
            FbrClient::VALID => 'registered with FBR',
            FbrClient::INVALID => 'rejected by FBR',
            default => 'sent to FBR, answer unclear',
        }, null, ['fbr_invoice_number' => $result['number']]);

        return $invoice;
    }

    /** Settle an unclear attempt with the number the user found in IRIS. */
    public function recordNumber(Invoice $invoice, string $number): void
    {
        DB::transaction(function () use ($invoice, $number) {
            $row = Invoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();
            if (! $row->fbrIsUnclear()) {
                throw ValidationException::withMessages(['fbr' => 'This invoice does not need a number entered by hand.']);
            }
            $row->forceFill(['fbr_status' => Invoice::FBR_SENT, 'fbr_invoice_number' => $number, 'fbr_submitted_at' => now(), 'fbr_error' => null])->save();
            ActivityLog::record($row, 'FBR number entered by hand', null, ['fbr_invoice_number' => $number]);
        });
    }

    /** Send a BizLedger invoice or draft to the sandbox as a scenario test. */
    public function sendTest(Invoice $invoice, string $scenario): array
    {
        $connection = $this->active() ?? throw ValidationException::withMessages(['fbr' => 'The FBR connection is off.']);
        $built = $this->builder->build($this->tenant->company(), $connection, $invoice, $scenario);
        $this->failIfIncomplete($built['problems']);

        return $this->sandbox($connection, $scenario, $built['payload'], $invoice);
    }

    /** Send hand-edited JSON to the sandbox. Seller and scenario are always set by us. */
    public function sendTestJson(FbrConnection $connection, string $scenario, array $payload): array
    {
        return $this->sandbox($connection, $scenario, ['sellerNTNCNIC' => (string) $connection->seller_registration, 'scenarioId' => $scenario] + $payload);
    }

    private function sandbox(FbrConnection $connection, string $scenario, array $payload, ?Invoice $invoice = null): array
    {
        if (blank($connection->sandbox_token)) {
            throw ValidationException::withMessages(['fbr' => 'Enter your sandbox token first.']);
        }
        $result = $this->client->invoice($connection, FbrConnection::SANDBOX, 'post', $payload);
        $this->log($result, FbrConnection::SANDBOX, 'post', $payload, $invoice, $scenario);

        return $result;
    }

    private function live(): FbrConnection
    {
        $connection = $this->active();

        return $connection?->isLive() ? $connection
            : throw ValidationException::withMessages(['fbr' => 'The FBR connection is not live. Switch it to production on the FBR page.']);
    }

    private function failIfIncomplete(array $problems): void
    {
        if ($problems) {
            throw ValidationException::withMessages(collect($problems)->map(
                fn ($message, $key) => preg_match('/^items\.(\d+)\./', $key, $m) ? 'Line '.($m[1] + 1).': '.$message : $message
            )->all());
        }
    }

    private function log(array $result, string $environment, string $action, array $payload, ?Invoice $invoice, ?string $scenario = null): void
    {
        FbrSubmission::create([
            'invoice_id' => $invoice?->id, 'user_id' => Auth::id(), 'environment' => $environment, 'action' => $action, 'scenario' => $scenario,
            'outcome' => $result['outcome'], 'http_status' => $result['http'], 'fbr_invoice_number' => $result['number'],
            'error' => $result['error'], 'request' => $payload, 'response' => mb_strcut(mb_scrub((string) $result['body']), 0, 60000),
        ]);
    }
}
