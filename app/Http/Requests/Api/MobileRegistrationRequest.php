<?php

namespace App\Http\Requests\Api;

use App\Rules\NotDisposableEmail;

class MobileRegistrationRequest extends ApiFormRequest
{
    public function rules(): array
    {
        $adultCutoff = now()->subYears(18)->toDateString();

        return [
            'first_name' => ['required', 'string', 'max:100', 'regex:/^(?![0-9])/'],
            'last_name' => ['required', 'string', 'max:100', 'regex:/^(?![0-9])/'],
            'email' => ['bail', 'required', 'string', 'email:rfc', 'max:100', 'unique:users,email', new NotDisposableEmail()],
            'phone' => ['nullable', 'string', 'regex:/^\d{1,11}$/'],
            'country_code' => ['nullable', 'string', 'max:10'],
            'pincode' => ['nullable', 'string', 'max:10', 'regex:/^[0-9a-zA-Z]{5,10}$/'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:255'],
            'state' => ['nullable', 'string', 'max:255'],
            'country' => ['nullable', 'string', 'max:255'],
            'dob' => ['required', 'date_format:Y-m-d', 'before_or_equal:' . $adultCutoff],
            'nationality' => ['nullable', 'string', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ];
    }

    public function messages(): array
    {
        return [
            'phone.regex' => 'Phone number must contain no more than 11 digits.',
            'pincode.regex' => 'Pincode must be between 5 and 10 alphanumeric characters.',
            'dob.required' => 'Date of birth is required.',
            'dob.before_or_equal' => 'You must be at least 18 years old to register.',
        ];
    }

    protected function prepareForValidation(): void
    {
        foreach (['first_name', 'last_name', 'pincode', 'email'] as $field) {
            $value = $this->input($field);
            if (is_string($value)) {
                $normalized[$field] = trim($value);
            }
        }
        if (is_string($this->input('phone'))) {
            $normalized['phone'] = preg_replace('/\D+/', '', $this->input('phone'));
        }

        if (isset($normalized['email'])) {
            $normalized['email'] = strtolower($normalized['email']);
        }

        $this->merge($normalized ?? []);
    }
}
