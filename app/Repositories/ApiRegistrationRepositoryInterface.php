<?php

namespace App\Repositories;

use App\Models\User;

interface ApiRegistrationRepositoryInterface
{
    public function storePending(string $email, array $registration, string $otp, int $ttlMinutes): void;

    public function findPending(string $email): ?array;

    public function updatePending(string $email, array $pending, int $ttlMinutes): void;

    public function forgetPending(string $email): void;

    public function createVerifiedUser(array $registration): User;

    public function decryptRegistration(array $pending): array;
}
