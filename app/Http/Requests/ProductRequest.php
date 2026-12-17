<?php

namespace App\Http\Requests;

use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge(['is_active' => $this->boolean('is_active')]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'sku' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:1000'],
            'unit' => ['required', 'string', 'max:30'],
            'default_selling_price' => ['required', 'regex:/^\d{1,12}(\.\d{1,2})?\z/'],
            'is_active' => ['boolean'],
        ] + self::fbrRules();
    }

    public static function fbrRules(string $prefix = ''): array
    {
        return [
            $prefix.'hs_code' => ['nullable', 'regex:/^\d{4}\.\d{4}\z/'],
            $prefix.'fbr_uom' => ['nullable', 'string', 'max:100'],
            $prefix.'fbr_sale_type' => ['nullable', Rule::in(config('fbr.sale_types'))],
            $prefix.'fbr_sro_schedule' => ['nullable', 'string', 'max:100'],
            $prefix.'fbr_sro_item' => ['nullable', 'string', 'max:50'],
        ];
    }

    public function messages(): array
    {
        return ['hs_code.regex' => 'Enter the 8-digit HS code, like 6302.2100.', 'default_selling_price.regex' => 'Enter a price of zero or more, with up to two decimals.'];
    }

    public function after(): array
    {
        return [function ($validator) {
            if ($validator->errors()->has('name')) {
                return;
            }
            $duplicate = Product::where('normalized_name', Product::normalize($this->input('name')))
                ->when($this->route('product'), fn ($q, $product) => $q->whereKeyNot($product->id))->exists();
            if ($duplicate) {
                $validator->errors()->add('name', 'You already have a product with this name.');
            }
        }];
    }
}
