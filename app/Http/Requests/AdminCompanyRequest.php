<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class AdminCompanyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->is_super_admin;
    }

    public function rules(): array
    {
        $company = $this->route('company');

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:500'],
            'city' => ['nullable', 'string', 'max:100'],
            'province' => ['nullable', 'string', 'max:100'],
            'owner_name' => ['required', 'string', 'max:255'],
            'owner_email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($company?->owner()?->id)],
        ] + ($company ? [] : [
            'access' => ['required', Rule::in(['password', 'invite'])],
            'owner_password' => ['nullable', 'required_if:access,password', 'string', Password::default()],
        ]);
    }

    public function messages(): array
    {
        return [
            'owner_email.unique' => 'Another user already has this email address.',
            'owner_password.required_if' => 'Enter a temporary password.',
        ];
    }
}
