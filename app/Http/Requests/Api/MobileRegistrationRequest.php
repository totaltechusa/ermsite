<?php

namespace App\Http\Requests\Api;

use App\Rules\NotDisposableEmail;

class MobileRegistrationRequest extends ApiFormRequest
{
    public function rules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:255', 'regex:/^(?![0-9])/'],
            'last_name' => ['required', 'string', 'max:255', 'regex:/^(?![0-9])/'],
            'email' => ['bail', 'required', 'string', 'email:rfc', 'max:255', 'unique:users,email', new NotDisposableEmail()],
            'phone' => ['nullable', 'string', 'max:50'],
            'country_code' => ['nullable', 'string', 'max:10'],
            'pincode' => ['nullable', 'string', 'regex:/^[0-9a-zA-Z]{5,10}$/'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:255'],
            'state' => ['nullable', 'string', 'max:255'],
            'country' => ['nullable', 'string', 'max:255'],
            'dob' => ['nullable', 'date'],
            'nationality' => ['nullable', 'string', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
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

        if (isset($normalized['email'])) {
            $normalized['email'] = strtolower($normalized['email']);
        }

        $this->merge($normalized ?? []);
    }
}
