<?php

namespace App\Http\Requests\Api;

use Illuminate\Validation\Rule;

class UpdateProfileRequest extends ApiFormRequest
{
    public function rules(): array
    {
        $adultCutoff = now()->subYears(18)->toDateString();

        return [
            'first_name' => ['required', 'string', 'max:100', 'regex:/^(?![0-9])/'],
            'last_name' => ['required', 'string', 'max:100', 'regex:/^(?![0-9])/'],
            'email' => ['required', 'email', 'max:100', Rule::in([$this->user()?->email])],
            'country_code' => ['nullable', 'string', 'max:10'],
            'phone' => ['nullable', 'string', 'regex:/^\d{1,11}$/'],
            'pincode' => ['nullable', 'string', 'max:10', 'regex:/^[0-9a-zA-Z]{5,10}$/'],
            'dob' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:' . $adultCutoff],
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
            'dob.before_or_equal' => 'You must be at least 18 years old.',
            'pincode.regex' => 'Pincode must be between 5 and 10 alphanumeric characters.',
            'phone.regex' => 'Phone number must contain no more than 11 digits.',
            'email.required' => 'Email address is required.',
            'email.in' => 'Email addresses cannot be changed from the profile page.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $normalized = [];
        foreach (['first_name', 'last_name', 'pincode', 'phone'] as $field) {
            $value = $this->input($field);
            if (is_string($value)) {
                $normalized[$field] = $field === 'phone' ? preg_replace('/\D+/', '', $value) : trim($value);
            }
        }
        $this->merge($normalized);
    }
}
