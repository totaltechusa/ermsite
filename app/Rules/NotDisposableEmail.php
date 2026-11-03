<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class NotDisposableEmail implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            return;
        }

        $result = \App\Services\SecurityValidator::validateEmailDomain($value);
        if (! $result['valid']) {
            $fail($result['message']);
        }
    }
}