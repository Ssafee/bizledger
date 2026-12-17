<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class CompanyProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('manage-company');
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'logo' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp', 'mimetypes:image/png,image/jpeg,image/webp', 'max:2048', 'dimensions:min_width=32,min_height=32,max_width=3000,max_height=3000'],
            'remove_logo' => ['nullable', 'boolean'],
            'address' => ['nullable', 'string', 'max:500'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'website' => ['nullable', 'url:http,https', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'province' => ['nullable', 'string', 'max:100'],
            'ntn' => ['nullable', 'string', 'max:30', 'regex:/^[0-9A-Za-z\-]+\z/'],
            'strn' => ['nullable', 'string', 'max:30', 'regex:/^[0-9A-Za-z\-]+\z/'],
            'primary_color' => ['required', 'regex:/^#[0-9a-fA-F]{6}\z/'],
            'accent_color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}\z/'],
        ];
    }

    public function messages(): array
    {
        return [
            'logo.dimensions' => 'The logo must be between 32 and 3000 pixels on each side.',
            'logo.max' => 'The logo must be smaller than 2 MB.',
        ];
    }

    public function attributes(): array
    {
        return ['ntn' => 'NTN', 'strn' => 'STRN'];
    }
}
