<?php

namespace App\Http\Requests;

use App\Models\FbrConnection;
use App\Models\TaxRate;
use App\Support\Tenant;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class FbrConnectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('manage-company');
    }

    protected function prepareForValidation(): void
    {
        $clean = fn ($token) => is_string($token) ? (preg_replace('/^Bearer\s+/i', '', trim($token)) ?: null) : $token;
        $this->merge([
            'is_enabled' => $this->boolean('is_enabled'),
            'auto_submit' => $this->boolean('auto_submit'),
            'sandbox_token' => $clean($this->input('sandbox_token')),
            'production_token' => $clean($this->input('production_token')),
        ]);
    }

    public function rules(): array
    {
        return [
            'is_enabled' => ['boolean'],
            'auto_submit' => ['boolean'],
            'environment' => ['required', Rule::in([FbrConnection::SANDBOX, FbrConnection::PRODUCTION])],
            'seller_registration' => ['required', 'string', 'max:20', function ($attribute, $value, $fail) {
                if (FbrConnection::normalizeRegistration($value) === null) {
                    $fail('Enter a 7-character NTN or a 13-digit CNIC.');
                }
            }],
            'sandbox_token' => ['nullable', 'string', 'max:4000', 'regex:/^[\x21-\x7E]+\z/'],
            'production_token' => ['nullable', 'string', 'max:4000', 'regex:/^[\x21-\x7E]+\z/'],
        ];
    }

    public function after(): array
    {
        return [function ($validator) {
            if (! $this->boolean('is_enabled')) {
                return;
            }
            $environment = $this->input('environment') === FbrConnection::PRODUCTION ? FbrConnection::PRODUCTION : FbrConnection::SANDBOX;
            if (blank($this->input($environment.'_token')) && blank(FbrConnection::first()?->token($environment))) {
                $validator->errors()->add($environment.'_token', "Enter the $environment token from IRIS.");
            }
            $company = app(Tenant::class)->company();
            if (blank($company->address) || blank($company->province)) {
                $validator->errors()->add('is_enabled', 'Add your address and province in Company Profile first.');
            }
            if (! in_array(TaxRate::FEDERAL, $company->authorisedTaxTypes(), true)) {
                $validator->errors()->add('is_enabled', 'Add your STRN in Company Profile and turn on federal sales tax in Settings first.');
            }
        }];
    }

    public function messages(): array
    {
        return ['*.regex' => 'The token must not contain spaces or line breaks.'];
    }
}
