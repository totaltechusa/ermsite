<?php

namespace App\Http\Requests;

use App\Rules\NotDisposableEmail;
use App\Services\SecurityValidator;
use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true; // Allow all guests to register
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'first_name'            => ['required', 'string', 'max:255', 'regex:/^(?![0-9])/'],
            'last_name'             => ['required', 'string', 'max:255', 'regex:/^(?![0-9])/'],
            'email' => [
                'bail',
                'required',
                'string',
                'email:rfc',
                'max:255',
                'unique:users,email',
                new NotDisposableEmail(),
            ],
            'phone'                 => ['nullable', 'string', 'max:50'],
            'country_code'          => ['nullable', 'string', 'max:10'],
            'pincode'               => ['nullable', 'string', 'regex:/^[0-9a-zA-Z]{5,10}$/'],
            'address'               => ['nullable', 'string', 'max:255'],
            'city'                  => ['nullable', 'string', 'max:255'],
            'state'                 => ['nullable', 'string', 'max:255'],
            'country'               => ['nullable', 'string', 'max:255'],
            'dob'                   => ['nullable', 'date'],
            'nationality'           => ['nullable', 'string', 'max:255'],
            'password'              => ['required', 'string', 'min:8', 'confirmed'],
            'password_confirmation' => ['required', 'string'],
        ];
    }

    /**
     * Custom messages for validation errors.
     */
    public function messages(): array
    {
        return [
            'first_name.required' => 'First name is required.',
            'first_name.regex'    => 'First name cannot start with a number.',
            'last_name.required'  => 'Last name is required.',
            'last_name.regex'     => 'Last name cannot start with a number.',
            'pincode.regex'       => 'Pincode must be between 5 and 10 alphanumeric characters (letters and numbers only).',
            'email.required'      => 'Email address is required.',
            'email.email'         => 'Please enter a valid email address.',
            'email.unique'        => 'This email address is already registered. Please log in.',
            'password.required'   => 'Password is required.',
            'password.min'        => 'Password must be at least 8 characters.',
            'password.confirmed'  => 'Passwords do not match.',
        ];
    }

    protected function prepareForValidation(): void
    {
        foreach (['first_name', 'last_name', 'pincode'] as $field) {
            $value = $this->input($field);
            if (is_string($value)) {
                $this->merge([$field => trim($value)]);
            }
        }
    }

    /**
     * After built‑in validation, perform additional checks.
     */
    protected function passedValidation()
    {
        // Validate password complexity and name‑in‑password fraud prevention
        $password = $this->input('password');
        $firstName = $this->input('first_name');
        $lastName  = $this->input('last_name');
        $passwordCheck = SecurityValidator::validatePassword($password, $firstName, $lastName);
        if (! $passwordCheck['valid']) {
            $this->validator->errors()->add('password', $passwordCheck['message']);
        }
    }
}
