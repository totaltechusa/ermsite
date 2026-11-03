<?php

namespace App\Repositories;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class ApiRegistrationRepository implements ApiRegistrationRepositoryInterface
{
    public function storePending(string $email, array $registration, string $otp, int $ttlMinutes): void
    {
        Cache::put($this->cacheKey($email), [
            'registration' => Crypt::encryptString(json_encode($registration, JSON_THROW_ON_ERROR)),
            'otp_hash' => Hash::make($otp),
            'otp_attempts' => 0,
        ], now()->addMinutes($ttlMinutes));
    }

    public function findPending(string $email): ?array
    {
        $pending = Cache::get($this->cacheKey($email));

        return is_array($pending) ? $pending : null;
    }

    public function updatePending(string $email, array $pending, int $ttlMinutes): void
    {
        Cache::put($this->cacheKey($email), $pending, now()->addMinutes($ttlMinutes));
    }

    public function forgetPending(string $email): void
    {
        Cache::forget($this->cacheKey($email));
    }

    public function createVerifiedUser(array $registration): User
    {
        return DB::transaction(fn () => User::create([
            'name' => trim("{$registration['first_name']} {$registration['last_name']}"),
            'first_name' => $registration['first_name'],
            'last_name' => $registration['last_name'],
            'email' => $registration['email'],
            'phone' => $registration['phone'] ?? null,
            'country_code' => $registration['country_code'] ?? '+1',
            'pincode' => $registration['pincode'] ?? null,
            'address' => $registration['address'] ?? null,
            'city' => $registration['city'] ?? null,
            'state' => $registration['state'] ?? null,
            'country' => $registration['country'] ?? null,
            'dob' => $registration['dob'] ?? null,
            'nationality' => $registration['nationality'] ?? null,
            'password' => Hash::make($registration['password']),
            'role' => 'user',
            'status' => 'active',
            'service' => 'Job Search',
            'total_files' => 0,
            'files_modified' => 0,
            'last_login_at' => null,
            'email_verified_at' => now(),
        ]));
    }

    public function decryptRegistration(array $pending): array
    {
        return json_decode(
            Crypt::decryptString($pending['registration']),
            true,
            512,
            JSON_THROW_ON_ERROR
        );
    }

    private function cacheKey(string $email): string
    {
        return 'api-registration:' . hash('sha256', strtolower(trim($email)));
    }
}
