<?php

namespace App\Http\Requests\Api;

use Illuminate\Validation\Rule;

class UpdateProfileRequest extends ApiFormRequest
{
    public function rules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:255', 'regex:/^(?![0-9])/'],
            'last_name' => ['required', 'string', 'max:255', 'regex:/^(?![0-9])/'],
            'email' => ['required', 'email', 'max:255', Rule::in([$this->user()?->email])],
            'country_code' => ['nullable', 'string', 'max:10'],
            'phone' => ['nullable', 'string', 'max:50'],
            'pincode' => ['nullable', 'string', 'regex:/^[0-9a-zA-Z]{5,10}$/'],
            'dob' => ['nullable', 'date', 'before_or_equal:today'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'country' => ['nullable', 'string', 'max:100'],
            'nationality' => ['nullable', 'string', 'max:100'],
            'marital_status' => ['nullable', 'string', 'max:50'],
            'insurance' => ['nullable', 'string', 'max:255'],
            'desired_job' => ['nullable', 'string', 'max:255'],
            'profile_photo' => ['nullable', 'image', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'first_name.required' => 'First name is required.',
            'first_name.regex' => 'First name cannot start with a number.',
            'last_name.required' => 'Last name is required.',
            'last_name.regex' => 'Last name cannot start with a number.',
            'pincode.regex' => 'Pincode must be between 5 and 10 alphanumeric characters.',
            'email.required' => 'Email address is required.',
            'email.in' => 'Email addresses cannot be changed from the profile page.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $normalized = [];
        foreach (['first_name', 'last_name', 'pincode'] as $field) {
            $value = $this->input($field);
            if (is_string($value)) {
                $normalized[$field] = trim($value);
            }
        }
        $this->merge($normalized);
    }
}
