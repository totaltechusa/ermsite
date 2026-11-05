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
        $adultCutoff = now()->subYears(18)->toDateString();

        return [
            'first_name'            => ['required', 'string', 'max:100', 'regex:/^(?![0-9])/'],
            'last_name'             => ['required', 'string', 'max:100', 'regex:/^(?![0-9])/'],
            'email' => [
                'bail',
                'required',
                'string',
                'email:rfc',
                'max:100',
                'unique:users,email',
                new NotDisposableEmail(),
            ],
            'phone'                 => ['nullable', 'string', 'regex:/^\d{1,11}$/'],
            'country_code'          => ['nullable', 'string', 'max:10'],
            'pincode'               => ['nullable', 'string', 'max:10', 'regex:/^[0-9a-zA-Z]{5,10}$/'],
            'address'               => ['nullable', 'string', 'max:255'],
            'city'                  => ['nullable', 'string', 'max:255'],
            'state'                 => ['nullable', 'string', 'max:255'],
            'country'               => ['nullable', 'string', 'max:255'],
            'dob'                   => ['required', 'date_format:Y-m-d', 'before_or_equal:' . $adultCutoff],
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
            'phone.regex'         => 'Phone number must contain no more than 11 digits.',
            'email.required'      => 'Email address is required.',
            'email.email'         => 'Please enter a valid email address.',
            'email.unique'        => 'This email address is already registered. Please log in.',
            'password.required'   => 'Password is required.',
            'password.min'        => 'Password must be at least 8 characters.',
            'password.confirmed'  => 'Passwords do not match.',
            'dob.required' => 'Date of birth is required.',
            'dob.before_or_equal' => 'You must be at least 18 years old to register.',
        ];
    }

    protected function prepareForValidation(): void
    {
        foreach (['first_name', 'last_name', 'pincode', 'phone'] as $field) {
            $value = $this->input($field);
            if (is_string($value)) {
                $this->merge([$field => $field === 'phone' ? preg_replace('/\D+/', '', $value) : trim($value)]);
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
