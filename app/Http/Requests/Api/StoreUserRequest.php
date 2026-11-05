<?php

namespace App\Http\Requests\Api;

use App\Rules\NotDisposableEmail;

class StoreUserRequest extends ApiFormRequest
{
    public function rules(): array
    {
        $adultCutoff = now()->subYears(18)->toDateString();

        return [
            'first_name' => ['required', 'string', 'max:100', 'regex:/^(?![0-9])/'],
            'last_name' => ['required', 'string', 'max:100', 'regex:/^(?![0-9])/'],
            'email' => ['bail', 'required', 'email', 'max:100', 'unique:users,email', new NotDisposableEmail()],
            'role' => ['nullable', 'string', 'max:50'],
            'status' => ['nullable', 'string', 'in:active,inactive'],
            'country_code' => ['nullable', 'string', 'max:10'],
            'phone' => ['nullable', 'string', 'regex:/^\d{1,11}$/'],
            'pincode' => ['nullable', 'string', 'max:10', 'regex:/^[0-9a-zA-Z]{5,10}$/'],
            'dob' => ['required', 'date_format:Y-m-d', 'before_or_equal:' . $adultCutoff],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'country' => ['nullable', 'string', 'max:100'],
            'family_members' => ['nullable', 'integer'],
            'nationality' => ['nullable', 'string', 'max:100'],
            'insurance' => ['nullable', 'string', 'max:255'],
            'marital_status' => ['nullable', 'string', 'max:50'],
            'desired_job' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
            'service' => ['nullable', 'string', 'max:100'],
            'consultant' => ['nullable', 'string', 'max:255'],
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
            'dob.required' => 'Date of birth is required.',
            'dob.before_or_equal' => 'Users must be at least 18 years old.',
            'pincode.regex' => 'Pincode must be between 5 and 10 alphanumeric characters.',
            'phone.regex' => 'Phone number must contain no more than 11 digits.',
            'email.required' => 'Email address is required.',
            'email.unique' => 'This email address is already registered. Please use a different email.',
            'email.email' => 'Please enter a valid email address.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $normalized = [];
        foreach (['first_name', 'last_name', 'pincode', 'email', 'phone'] as $field) {
            $value = $this->input($field);
            if (is_string($value)) {
                $normalized[$field] = $field === 'phone' ? preg_replace('/\D+/', '', $value) : trim($value);
            }
        }
        if (isset($normalized['email'])) {
            $normalized['email'] = strtolower($normalized['email']);
        }
        $this->merge($normalized);
    }
}
