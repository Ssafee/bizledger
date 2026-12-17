<?php

namespace App\Http\Requests;

use App\Models\TaxRate;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class TaxRateRequest extends FormRequest
{
    protected $errorBag = 'taxRate';

    public function authorize(): bool
    {
        return Gate::allows('manage-company');
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'tax_type' => ['required', Rule::in(array_keys(TaxRate::TYPES))],
            'jurisdiction' => ['required', 'string', 'max:50'],
            'rate' => ['required', 'regex:/^\d{1,3}(\.\d{1,3})?\z/', 'lte:100'],
            'effective_from' => ['required', 'date_format:Y-m-d'],
            'effective_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:effective_from'],
        ];
    }
}
