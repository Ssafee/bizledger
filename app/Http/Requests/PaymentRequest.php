<?php

namespace App\Http\Requests;

use App\Models\Invoice;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PaymentRequest extends FormRequest
{
    protected $errorBag = 'payment';

    public function rules(): array
    {
        return [
            'amount' => ['required', 'regex:/^\d{1,13}(\.\d{1,2})?\z/', 'gt:0'],
            'payment_date' => ['required', 'date_format:Y-m-d', 'after:2000-01-01', 'before_or_equal:today'],
            'method' => ['nullable', Rule::in(Invoice::PAYMENT_METHODS)],
            'reference' => ['nullable', 'string', 'max:100'],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return ['amount.regex' => 'Enter an amount with up to two decimals.'];
    }
}
