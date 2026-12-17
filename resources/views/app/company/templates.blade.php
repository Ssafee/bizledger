@extends('layouts.app')
@section('title', 'Invoice Templates')
@section('content')
<p>Every template shows the same invoice details. The default is used for new invoices, and you can pick a different one for any invoice.</p>
<div class="row g-6">
@foreach (\App\Models\Company::TEMPLATES as $key => $t)
    @php($isDefault = $company->default_invoice_template === $key)
    <div class="col-md-6 col-xl-4"><div class="card h-100 {{ $isDefault ? 'border border-primary' : '' }}">
        <div class="template-thumb"><iframe src="{{ route('app.templates.preview', $key) }}" title="{{ $t['name'] }} template preview" loading="lazy" tabindex="-1"></iframe></div>
        <div class="card-body d-flex flex-column">
            <h5 class="mb-1">{{ $t['name'] }} @if ($isDefault)<span class="badge bg-label-primary">Default</span>@endif</h5>
            <p>{{ $t['description'] }}</p>
            <div class="mt-auto d-flex gap-2">
                <a class="btn btn-label-secondary" href="{{ route('app.templates.preview', $key) }}" target="_blank">Preview</a>
                @if (! $isDefault && auth()->user()->can('manage-company'))
                    <form method="POST" action="{{ route('app.templates.update') }}">@csrf @method('PUT')<input type="hidden" name="default_invoice_template" value="{{ $key }}"><button class="btn btn-primary">Make default</button></form>
                @endif
            </div>
        </div>
    </div></div>
@endforeach
</div>
@endsection
