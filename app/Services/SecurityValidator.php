<?php

namespace App\Services;

class SecurityValidator
{
    /**
     * Common disposable / throwaway email domains.
     */
    protected static array $disposableDomains = [
        'tempmail.com', 'throwawaymail.com', 'guerrillamail.com', 'mailinator.com',
        'trashmail.com', 'sharklasers.com', 'dispostable.com', '10minutemail.com',
        'fakeinbox.com', 'generator.email', 'tempail.com', 'burnermail.io',
        'getairmail.com', 'maildrop.cc', 'yopmail.net', 'cool.fr.nf', 'jetable.org'
    ];

    /**
     * Reserved and commonly used placeholder domains that may have real DNS.
     */
    protected static array $testDomains = [
        'example.com', 'example.net', 'example.org', 'test.com', 'testdomain.com',
    ];

    /**
     * Validate email domain against format, TLD, disposable list, and DNS MX/A records.
     *
     * @param string $email
     * @return array ['valid' => bool, 'message' => string, 'domain' => string]
     */
    public static function validateEmailDomain(string $email): array
    {
        $email = trim(strtolower($email));
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return [
                'valid' => false,
                'message' => 'Please enter a valid email address format.',
                'domain' => '',
            ];
        }

        $parts = explode('@', $email);
        $domain = end($parts);

        if (empty($domain) || !str_contains($domain, '.')) {
            return [
                'valid' => false,
                'message' => 'Email domain must have a valid extension (e.g. .com, .org).',
                'domain' => $domain,
            ];
        }

        $tld = substr(strrchr($domain, '.'), 1);
        if (strlen($tld) < 2 || !preg_match('/^[a-z]+$/', $tld)) {
            return [
                'valid' => false,
                'message' => 'Invalid email domain top-level extension.',
                'domain' => $domain,
            ];
        }

        if (in_array($tld, ['test', 'example', 'invalid', 'localhost'], true)
            || self::matchesDomainList($domain, self::$testDomains)) {
            return [
                'valid' => false,
                'message' => 'Test or reserved email domains are not permitted.',
                'domain' => $domain,
            ];
        }

        if (self::matchesDomainList($domain, self::$disposableDomains)) {
            return [
                'valid' => false,
                'message' => 'Disposable or temporary email domains are not permitted.',
                'domain' => $domain,
            ];
        }

        $hasMx = function_exists('checkdnsrr') && @checkdnsrr($domain, 'MX');
        $hasA = function_exists('checkdnsrr') && @checkdnsrr($domain, 'A');
        $hasAaaa = function_exists('checkdnsrr') && @checkdnsrr($domain, 'AAAA');
        if (! $hasMx && ! $hasA && ! $hasAaaa) {
            return [
                'valid' => false,
                'message' => "The email domain '{$domain}' does not exist or has no active mail servers.",
                'domain' => $domain,
            ];
        }

        return [
            'valid' => true,
            'message' => 'Domain is verified and valid.',
            'domain' => $domain,
        ];
    }

    private static function matchesDomainList(string $domain, array $blockedDomains): bool
    {
        foreach ($blockedDomains as $blockedDomain) {
            if ($domain === $blockedDomain || str_ends_with($domain, '.' . $blockedDomain)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Validate password rules:
     * - Minimum 8 characters
     * - At least 1 uppercase letter
     * - At least 1 lowercase letter
     * - At least 1 number
     * - At least 1 special character
     * - Must not contain first_name or last_name
     *
     * @param string $password
     * @param string|null $firstName
     * @param string|null $lastName
     * @return array ['valid' => bool, 'message' => string]
     */
    public static function validatePassword(string $password, ?string $firstName = null, ?string $lastName = null): array
    {
        if (strlen($password) < 8) {
            return [
                'valid' => false,
                'message' => 'Password must be at least 8 characters long.',
            ];
        }

        if (!preg_match('/[A-Z]/', $password)) {
            return [
                'valid' => false,
                'message' => 'Password must contain at least 1 uppercase letter (A-Z).',
            ];
        }

        if (!preg_match('/[a-z]/', $password)) {
            return [
                'valid' => false,
                'message' => 'Password must contain at least 1 lowercase letter (a-z).',
            ];
        }

        if (!preg_match('/[0-9]/', $password)) {
            return [
                'valid' => false,
                'message' => 'Password must contain at least 1 number (0-9).',
            ];
        }

        if (!preg_match('/[!@#$%^&*()_+\-=\[\]{};\':"\\\\|,.<>\/?~`]/', $password)) {
            return [
                'valid' => false,
                'message' => 'Password must contain at least 1 special character (e.g. !@#$%^&*).',
            ];
        }

        // Fraud prevention: password must not contain first or last name
        if (!empty($firstName) && mb_strlen(trim($firstName)) >= 3) {
            $cleanFirst = mb_strtolower(trim($firstName));
            if (mb_stripos($password, $cleanFirst) !== false) {
                return [
                    'valid' => false,
                    'message' => 'Password cannot contain your first name to prevent fraud.',
                ];
            }
        }

        if (!empty($lastName) && mb_strlen(trim($lastName)) >= 3) {
            $cleanLast = mb_strtolower(trim($lastName));
            if (mb_stripos($password, $cleanLast) !== false) {
                return [
                    'valid' => false,
                    'message' => 'Password cannot contain your last name to prevent fraud.',
                ];
            }
        }

        return [
            'valid' => true,
            'message' => 'Password meets all security requirements.',
        ];
    }
}
