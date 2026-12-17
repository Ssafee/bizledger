<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Http\Requests\CompanyProfileRequest;
use App\Http\Requests\SettingsRequest;
use App\Http\Requests\TaxRateRequest;
use App\Models\ActivityLog;
use App\Models\Company;
use App\Models\TaxRate;
use App\Services\InvoiceDocument;
use App\Services\LogoService;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/** The current company's own profile, templates, settings and tax rates. */
class CompanyController extends Controller
{
    public function __construct(private Tenant $tenant) {}

    public function profile()
    {
        Gate::authorize('manage-company');

        return view('app.company.profile');
    }

    public function updateProfile(CompanyProfileRequest $request, LogoService $logos)
    {
        $company = $this->tenant->company();
        $original = $company->getOriginal();
        $company->fill(Arr::except($request->validated(), ['logo', 'remove_logo']));

        $oldLogo = $company->logo_path;
        if ($request->hasFile('logo')) {
            $company->logo_path = $logos->store($company, $request->file('logo'));
        } elseif ($request->boolean('remove_logo')) {
            $company->logo_path = null;
        }
        $company->save();
        if ($oldLogo !== $company->logo_path) {
            $logos->delete($oldLogo);
        }
        ActivityLog::recordChanges($company, 'profile updated', $original);

        return back()->with('success', 'Company profile saved.');
    }

    /** Only ever serves the signed-in company's own logo. */
    public function logo()
    {
        $path = $this->tenant->company()->logo_path;
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, 'logo.png', ['Content-Type' => 'image/png', 'Cache-Control' => 'private, max-age=3600']);
    }

    public function templates()
    {
        return view('app.company.templates');
    }

    public function updateTemplate(Request $request)
    {
        Gate::authorize('manage-company');
        $company = $this->tenant->company();
        $company->update($request->validate(['default_invoice_template' => ['required', Rule::in(array_keys(Company::TEMPLATES))]]));

        return back()->with('success', Company::TEMPLATES[$company->default_invoice_template]['name'].' is now your default template.');
    }

    public function previewTemplate(string $template, InvoiceDocument $document)
    {
        abort_unless(array_key_exists($template, Company::TEMPLATES), 404);
        $company = $this->tenant->company();

        return $document->view($company, $document->sample($company), $template, 'preview');
    }

    public function settings()
    {
        Gate::authorize('manage-company');

        return view('app.company.settings', ['taxRates' => TaxRate::orderBy('name')->orderByDesc('effective_from')->get()]);
    }

    public function updateSettings(SettingsRequest $request)
    {
        $company = $this->tenant->company();
        $original = $company->getOriginal();
        $company->update($request->validated());
        ActivityLog::recordChanges($company, 'settings updated', $original);

        return back()->with('success', 'Settings saved.');
    }

    public function storeTaxRate(TaxRateRequest $request)
    {
        $rate = TaxRate::create($request->validated());
        ActivityLog::record($rate, 'created', null, $rate->only(['name', 'tax_type', 'rate']));

        return back()->with('success', 'Tax rate added.');
    }

    /** Ending a rate keeps it valid for older dates; a new rate is added for the new period. */
    public function endTaxRate(Request $request, TaxRate $taxRate)
    {
        Gate::authorize('manage-company');
        Gate::authorize('update', $taxRate);
        $data = $request->validate(['effective_to' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.$taxRate->effective_from->toDateString()]]);
        $before = ['effective_to' => $taxRate->effective_to?->toDateString()];
        $taxRate->update($data);
        ActivityLog::record($taxRate, 'end date set', $before, $data);

        return back()->with('success', 'Tax rate end date saved.');
    }

    public function destroyTaxRate(TaxRate $taxRate)
    {
        Gate::authorize('manage-company');
        Gate::authorize('delete', $taxRate);
        ActivityLog::record($taxRate, 'deleted', $taxRate->only(['name', 'tax_type', 'rate']));
        $taxRate->delete();

        return back()->with('success', 'Tax rate removed. Existing invoices keep the rate they were issued with.');
    }
}
