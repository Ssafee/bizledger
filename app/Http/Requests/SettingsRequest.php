<?php

namespace App\Http\Requests;

use App\Models\Company;
use App\Support\Tenant;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class SettingsRequest extends FormRequest
{
    private const FLAGS = ['invoice_number_includes_year', 'allow_walk_in', 'federal_sales_tax_enabled', 'provincial_sales_tax_enabled'];

    public function authorize(): bool
    {
        return Gate::allows('manage-company');
    }

    protected function prepareForValidation(): void
    {
        foreach (self::FLAGS as $flag) {
            $this->merge([$flag => $this->boolean($flag)]);
        }
    }

    public function rules(): array
    {
        return [
            'invoice_prefix' => ['required', 'string', 'max:10', 'regex:/^[A-Za-z0-9\-\/]+\z/'],
            'invoice_terms' => ['nullable', 'string', 'max:2000'],
            'invoice_footer' => ['nullable', 'string', 'max:500'],
            'provincial_tax_authority' => ['nullable', 'required_if:provincial_sales_tax_enabled,true', Rule::in(array_keys(Company::PROVINCIAL_AUTHORITIES))],
            'provincial_tax_number' => ['nullable', 'required_if:provincial_sales_tax_enabled,true', 'string', 'max:30', 'regex:/^[0-9A-Za-z\-]+\z/'],
        ] + array_fill_keys(self::FLAGS, ['boolean']);
    }

    public function after(): array
    {
        return [function ($validator) {
            // An NTN does not authorise charging sales tax; an STRN is required.
            if ($this->boolean('federal_sales_tax_enabled') && blank(app(Tenant::class)->company()->strn)) {
                $validator->errors()->add('federal_sales_tax_enabled', 'Add your STRN in Company Profile first. An NTN alone does not allow you to charge sales tax.');
            }
        }];
    }

    public function messages(): array
    {
        return [
            'provincial_tax_number.required_if' => 'Enter your provincial registration number.',
            'provincial_tax_authority.required_if' => 'Choose your provincial tax authority.',
            'invoice_prefix.regex' => 'Use only letters, numbers, dashes and slashes.',
        ];
    }
}
