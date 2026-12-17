@php
    $fbr = app(\App\Services\Fbr\FbrService::class);
    $connection = $fbr->active();
    $unclear = $invoice->fbrIsUnclear();
    [$label, $tone] = match (true) {
        $invoice->fbr_status === \App\Models\Invoice::FBR_SENT => ['Registered', 'success'],
        $unclear => ['Answer unclear', 'warning'],
        $invoice->fbr_status === \App\Models\Invoice::FBR_SENDING => ['Sending', 'info'],
        $invoice->fbr_status === \App\Models\Invoice::FBR_FAILED => ['Not registered', 'danger'],
        default => ['Not sent', 'secondary'],
    };
@endphp
<div class="card mb-6" id="fbr"><div class="card-body">
    <div class="d-flex justify-content-between align-items-center mb-3"><h5 class="mb-0">FBR</h5><span class="badge bg-label-{{ $tone }}">{{ $label }}</span></div>
    @if ($invoice->fbr_invoice_number)<p class="mb-0"><small class="text-body-secondary">FBR invoice number</small><br><span class="fw-medium text-heading text-break">{{ $invoice->fbr_invoice_number }}</span><br><small class="text-body-secondary">{{ $invoice->fbr_submitted_at->format('d M Y, h:i A') }}</small></p>@endif
    @if ($invoice->fbr_error && ! $invoice->fbr_invoice_number)<div class="alert alert-{{ $unclear ? 'warning' : 'danger' }} text-break">{{ $invoice->fbr_error }}</div>@endif
    @if ($unclear)
        <p>Look for this invoice in the IRIS Invoice Dashboard.</p>
        @can('manage-company')
        <form method="POST" action="{{ route('app.fbr.number', $invoice) }}" class="mb-3">@csrf @method('PUT')<x-field name="fbr_invoice_number" label="If it is there, enter its number" required /><button class="btn btn-sm btn-primary">Save number</button></form>
        @endcan
    @endif
    @if ($connection?->isLive() && ! $invoice->fbr_invoice_number && ! $invoice->isCancelled())
        <div class="d-flex flex-wrap gap-2">
            <form method="POST" action="{{ route('app.fbr.check', $invoice) }}">@csrf<button class="btn btn-sm btn-label-primary">Check with FBR</button></form>
            @if ($unclear)
                <form method="POST" action="{{ route('app.fbr.send', $invoice) }}" data-confirm="Have you checked that this invoice is not in IRIS? Sending it again would register it twice." data-confirm-button="It is not there, send">@csrf<input type="hidden" name="confirmed_missing" value="1"><button class="btn btn-sm btn-label-danger">Not in IRIS, send again</button></form>
            @elseif (! $invoice->isDraft() && $invoice->fbr_status !== \App\Models\Invoice::FBR_SENDING)
                <form method="POST" action="{{ route('app.fbr.send', $invoice) }}">@csrf<button class="btn btn-sm btn-primary">Send to FBR</button></form>
            @endif
        </div>
        @if ($invoice->isDraft())<div class="form-text mt-2">The check does not register the invoice.</div>@endif
    @elseif ($connection && ! $connection->isLive() && ! $invoice->isCancelled())
        <form method="POST" action="{{ route('app.fbr.sandbox', $invoice) }}">@csrf
            <x-field name="scenario" label="Sandbox scenario" :options="collect(config('fbr.scenarios'))->map(fn ($s, $k) => $k.': '.$s[0])->all()" />
            <button class="btn btn-sm btn-label-primary">Send sandbox test</button>
        </form>
        <div class="form-text mt-2">This is only a test. It does not register the invoice.</div>
    @elseif (! $connection && ! $invoice->fbr_invoice_number)
        <p class="mb-0">The FBR connection is off.</p>
    @endif
</div></div>
