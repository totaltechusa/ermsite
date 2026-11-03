<?php

namespace App\Services;

use App\Mail\UserPasswordSetupMail;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class UserPasswordSetupService
{
    public function sendSetupLink(User $user): void
    {
        $token = Str::random(60);

        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $user->email],
            [
                'token' => Hash::make($token),
                'created_at' => now(),
            ]
        );

        $setupUrl = url('/reset-password/' . $token . '?email=' . urlencode($user->email));

        Mail::to($user->email)->send(new UserPasswordSetupMail($user, $setupUrl));
    }
}
