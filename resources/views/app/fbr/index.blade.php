@extends('layouts.app')
@section('title', 'FBR Integration')
@section('actions')<a class="btn btn-label-primary" href="{{ route('app.fbr.guide') }}"><i class="icon-base bx bx-file me-1"></i>Step-by-step guide</a>@endsection
@section('content')
@php
    $live = $connection->isLive();
    [$state, $tone] = match (true) {
        ! $connection->is_enabled => ['Off', 'secondary'],
        $live => ['Live: invoices go to FBR', 'success'],
        default => ['Sandbox: testing only', 'warning'],
    };
@endphp
<div class="row g-6">
    <div class="col-lg-7"><div class="card"><div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-4"><h5 class="mb-0">Connection</h5><span class="badge bg-label-{{ $tone }}">{{ $state }}</span></div>
        <form method="POST" action="{{ route('app.fbr.update') }}" autocomplete="off">@csrf @method('PUT')
            <x-switch name="is_enabled" label="Turn on the FBR connection" :checked="$connection->is_enabled" />
            <x-field name="seller_registration" label="Your NTN or CNIC" :value="$connection->seller_registration ?? \App\Models\FbrConnection::normalizeRegistration($company->ntn)" hint="The same one you use to sign in to IRIS. NTN: 7 characters, without the last digit after the dash. CNIC: 13 digits." required />
            <x-field name="environment" label="Mode" :value="$connection->environment" :options="['sandbox' => 'Sandbox (testing)', 'production' => 'Production (real invoices)']" />
            @foreach (['sandbox', 'production'] as $env)
                @php($saved = filled($connection->token($env)))
                <x-field :name="$env.'_token'" type="password" :label="ucfirst($env).' token'" autocomplete="new-password" :placeholder="$saved ? 'Saved. Leave empty to keep it.' : 'Paste the token from IRIS'" :hint="$saved ? 'A token is saved and encrypted. It is never shown again.' : null" />
            @endforeach
            <x-switch name="auto_submit" label="Send each Sales Tax Invoice to FBR when it is saved" :checked="$connection->auto_submit" hint="Works in production mode. When off, use the Send to FBR button on the invoice." />
            <button class="btn btn-primary">Save and test</button>
        </form>
        @if ($connection->exists)
            <hr class="my-6">
            <div class="d-flex flex-wrap gap-2 align-items-center">
                <form method="POST" action="{{ route('app.fbr.test') }}">@csrf<button class="btn btn-label-primary">Test connection</button></form>
                <form method="POST" action="{{ route('app.fbr.disconnect') }}" data-confirm="Delete the saved FBR tokens and turn the connection off?" data-confirm-button="Disconnect">@csrf @method('DELETE')<button class="btn btn-label-danger">Disconnect</button></form>
                @if ($connection->tested_at)<small class="text-body-secondary">Last test {{ $connection->tested_at->format('d M Y, h:i A') }}: {{ $connection->test_result === 'ok' ? 'connected' : $connection->test_result }}</small>@endif
            </div>
        @endif
    </div></div></div>
    <div class="col-lg-5">
        <div class="card mb-6"><div class="card-body"><h5>Before you start</h5>
            <ul class="list-unstyled mb-0">
                @foreach ([
                    ['Address and province in Company Profile', filled($company->address) && filled($company->province), route('app.company.profile')],
                    ['STRN in Company Profile', filled($company->strn), route('app.company.profile')],
                    ['Federal sales tax turned on in Settings', $company->federal_sales_tax_enabled, route('app.settings')],
                    ['A federal tax rate in Settings', \App\Models\TaxRate::where('tax_type', \App\Models\TaxRate::FEDERAL)->exists(), route('app.settings').'#tax-rates'],
                ] as [$label, $done, $url])
                    <li class="mb-2"><i class="icon-base bx bx-{{ $done ? 'check-circle text-success' : 'error-circle text-danger' }} me-2"></i><a href="{{ $url }}">{{ $label }}</a><span class="visually-hidden">{{ $done ? 'done' : 'missing' }}</span></li>
                @endforeach
            </ul>
        </div></div>
        <div class="card"><div class="card-body"><h5>Server IP for whitelisting</h5>
            @if (config('fbr.server_ip'))<p class="mb-1"><code class="fs-5">{{ config('fbr.server_ip') }}</code></p><small class="text-body-secondary">Enter this in IRIS under IP Whitelisting.</small>
            @else<p class="mb-0">Ask the BizLedger administrator for the server's public IP address.</p>@endif
        </div></div>
    </div>
</div>

<div class="card mt-6" id="scenarios"><div class="card-body">
    <h5>Sandbox scenario tests</h5>
    <p>FBR gives you the production token after every scenario assigned to your business in IRIS has passed once. Choose a scenario, fill in the JSON (IRIS shows a sample for each one) and send it. These are tests, not real invoices.</p>
    <div class="row g-6">
        <div class="col-lg-7">
            <form method="POST" action="{{ route('app.fbr.scenario') }}">@csrf
                <x-field name="scenario" label="Scenario" :options="collect(config('fbr.scenarios'))->map(fn ($s, $k) => $k.': '.$s[0])->all()" data-scenario-picker data-types="{{ json_encode(array_map(fn ($s) => $s[1], config('fbr.scenarios'))) }}" />
                <x-field name="json" type="textarea" rows="16" label="Invoice JSON" :value="json_encode($sample, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)" class="form-control font-monospace small" spellcheck="false" hint="Your NTN and the scenario number are added automatically." />
                <button class="btn btn-primary" @disabled(blank($connection->sandbox_token))>Send test</button>
                @if (blank($connection->sandbox_token))<span class="form-text ms-2">Save your sandbox token first.</span>@endif
            </form>
        </div>
        <div class="col-lg-5">
            <h6>Passed from BizLedger ({{ $passed->count() }})</h6>
            @forelse ($passed as $scenario => $number)<div class="mb-2"><span class="badge bg-label-success">{{ $scenario }}</span> <small class="text-break">{{ $number }}</small></div>
            @empty<p class="text-body-secondary">None yet.</p>@endforelse
            <small class="text-body-secondary">IRIS shows which scenarios you need and which are complete.</small>
        </div>
    </div>
</div></div>

<div class="card mt-6"><div class="card-header"><h5 class="mb-0">Recent calls to FBR</h5></div>
    @if ($recent->isEmpty())<x-empty icon="file" title="Nothing sent yet" />@else
    <div class="table-responsive"><table class="table"><thead><tr><th>Time</th><th>Mode</th><th>Type</th><th>Result</th><th>Details</th></tr></thead><tbody>
        @foreach ($recent as $r)<tr><td class="text-nowrap">{{ $r->created_at->format('d M Y, h:i A') }}</td><td>{{ ucfirst($r->environment) }}</td>
            <td>{{ $r->scenario ?? ($r->action === 'validate' ? 'Check' : 'Invoice') }}@if ($r->invoice_id) <a href="{{ route('app.invoices.show', $r->invoice_id) }}">view</a>@endif</td>
            <td><span class="badge bg-label-{{ ['valid' => 'success', 'invalid' => 'danger'][$r->outcome] ?? 'warning' }}">{{ ucfirst($r->outcome) }}</span></td>
            <td class="text-break">{{ $r->fbr_invoice_number ?? $r->error }}</td></tr>@endforeach
    </tbody></table></div>@endif
</div>
@endsection
