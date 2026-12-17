<?php

namespace App\Http\Requests;

use App\Models\Company;
use App\Models\Invoice;
use App\Support\Tenant;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Submitted totals are not accepted at all: InvoiceService recalculates them.
 * The lines arrive as one JSON field so a long invoice cannot be silently cut
 * short by PHP's max_input_vars limit.
 */
class InvoiceRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->has('items_json')) {
            $items = json_decode((string) $this->input('items_json'), true);
            $this->merge(['items' => is_array($items) ? array_values($items) : null]);
        }
    }

    public function rules(): array
    {
        $tenant = app(Tenant::class);

        return [
            'action' => ['required', Rule::in(['draft', 'issue'])],
            'customer_id' => [
                $tenant->company()->allow_walk_in ? 'nullable' : 'required', 'integer',
                Rule::exists('customers', 'id')->where('company_id', $tenant->id()),
            ],
            'invoice_date' => ['required', 'date_format:Y-m-d', 'after:2000-01-01', 'before:2100-01-01'],
            'due_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:invoice_date', 'before:2100-01-01'],
            'invoice_type' => ['required', Rule::in(array_keys(Invoice::TYPES))],
            'template_key' => ['required', Rule::in(array_keys(Company::TEMPLATES))],
            'payment_method' => ['nullable', Rule::in(Invoice::PAYMENT_METHODS)],
            'notes' => ['nullable', 'string', 'max:2000'],
            'terms' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1', 'max:200'],
            'items.*' => ['array'],
            'items.*.name' => ['required', 'string', 'max:255'],
            'items.*.description' => ['nullable', 'string', 'max:1000'],
            'items.*.unit' => ['nullable', 'string', 'max:30'],
            'items.*.quantity' => ['required', 'regex:/^\d{1,9}(\.\d{1,3})?\z/', 'gt:0'],
            'items.*.unit_price' => ['required', 'regex:/^\d{1,12}(\.\d{1,2})?\z/'],
            'items.*.discount_type' => ['nullable', Rule::in(['fixed', 'percent'])],
            'items.*.discount_value' => ['nullable', 'regex:/^\d{1,12}(\.\d{1,2})?\z/'],
            'items.*.tax_rate_id' => ['nullable', 'integer'],
            'items.*.one_off' => ['nullable', 'boolean'],
            'apply_further_tax' => ['nullable', 'boolean'],
        ] + ProductRequest::fbrRules('items.*.');
    }

    public function after(): array
    {
        return [function ($validator) {
            foreach ((array) $this->input('items') as $i => $item) {
                if (is_array($item) && ($item['discount_type'] ?? null) === 'percent' && is_numeric($item['discount_value'] ?? null) && $item['discount_value'] > 100) {
                    $validator->errors()->add("items.$i.discount_value", 'A percentage discount cannot be more than 100.');
                }
            }
        }];
    }

    public function messages(): array
    {
        return [
            'items.*.hs_code.regex' => 'Enter the 8-digit HS code, like 6302.2100.',
            'customer_id.required' => 'Choose a customer, or add a new one.',
            'customer_id.exists' => 'This customer was not found.',
            'items.required' => 'Add at least one line to the invoice.',
            'items.*.name.required' => 'Enter a product or service name.',
            'items.*.quantity.required' => 'Enter a quantity.',
            'items.*.quantity.regex' => 'Enter a quantity with up to three decimals.',
            'items.*.quantity.gt' => 'The quantity must be more than zero.',
            'items.*.unit_price.required' => 'Enter a price.',
            'items.*.unit_price.regex' => 'Enter a price of zero or more, with up to two decimals.',
            'items.*.discount_value.regex' => 'Enter a discount of zero or more, with up to two decimals.',
        ];
    }
}
