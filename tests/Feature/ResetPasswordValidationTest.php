<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ResetPasswordValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_form_receives_the_user_names_for_password_validation(): void
    {
        $user = User::factory()->create([
            'first_name' => 'Taylor',
            'last_name' => 'Morgan',
        ]);
        $token = $this->createResetToken($user);

        $this->get("/reset-password/{$token}?email={$user->email}")
            ->assertInertia(fn (Assert $page) => $page
                ->component('Auth/ResetPassword')
                ->where('firstName', 'Taylor')
                ->where('lastName', 'Morgan'));
    }

    public function test_password_reset_email_embeds_the_logo_for_email_clients(): void
    {
        $user = User::factory()->create();

        $html = Mail::render('emails.reset-password', [
            'user' => $user,
            'resetUrl' => 'https://example.test/reset-password/token',
        ]);

        $this->assertStringContainsString('data:image/png;base64,', $html);
        $this->assertStringNotContainsString('192.168.', $html);
    }

    public function test_password_reset_link_remains_valid_after_sixty_minutes(): void
    {
        $user = User::factory()->create([
            'first_name' => 'Taylor',
            'last_name' => 'Morgan',
        ]);
        $token = str()->random(60);

        DB::table('password_reset_tokens')->insert([
            'email' => $user->email,
            'token' => Hash::make($token),
            'created_at' => now()->subDays(2),
        ]);

        $this->get("/reset-password/{$token}?email={$user->email}")
            ->assertInertia(fn (Assert $page) => $page
                ->component('Auth/ResetPassword')
                ->where('firstName', 'Taylor')
                ->where('lastName', 'Morgan'));

        $this->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'StrongPassword123!',
            'password_confirmation' => 'StrongPassword123!',
        ])->assertRedirect('/login');

        $this->assertTrue(Hash::check('StrongPassword123!', $user->fresh()->password));
    }

    public function test_reset_rejects_a_password_that_does_not_match_signup_complexity(): void
    {
        $user = User::factory()->create([
            'first_name' => 'Taylor',
            'last_name' => 'Morgan',
        ]);
        $token = $this->createResetToken($user);

        $this->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'weakpassword123',
            'password_confirmation' => 'weakpassword123',
        ])->assertSessionHasErrors('password');
    }

    public function test_reset_rejects_a_password_containing_the_users_name(): void
    {
        $user = User::factory()->create([
            'first_name' => 'Taylor',
            'last_name' => 'Morgan',
        ]);
        $token = $this->createResetToken($user);

        $this->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'TaylorStrong123!',
            'password_confirmation' => 'TaylorStrong123!',
        ])->assertSessionHasErrors('password');
    }

    private function createResetToken(User $user): string
    {
        $token = str()->random(60);

        DB::table('password_reset_tokens')->insert([
            'email' => $user->email,
            'token' => Hash::make($token),
            'created_at' => now(),
        ]);

        return $token;
    }
}
