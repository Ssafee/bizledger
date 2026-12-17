<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CustomerRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'contact_person' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'billing_address' => ['nullable', 'string', 'max:500'],
            'city' => ['nullable', 'string', 'max:100'],
            'province' => ['nullable', 'string', 'max:100'],
            'ntn' => ['nullable', 'string', 'max:30', 'regex:/^[0-9A-Za-z\-]+\z/'],
            'strn' => ['nullable', 'string', 'max:30', 'regex:/^[0-9A-Za-z\-]+\z/'],
            'cnic' => ['nullable', 'regex:/^\d{5}-?\d{7}-?\d\z/'],
            'fbr_registration_type' => ['nullable', 'in:Registered,Unregistered'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        return ['cnic' => 'CNIC', 'ntn' => 'NTN', 'strn' => 'STRN'];
    }
}
