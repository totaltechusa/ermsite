<?php

namespace Tests\Feature;

use App\Mail\RegistrationOtpMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class MobileApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_issues_a_bearer_token_after_email_otp_verification(): void
    {
        Mail::fake();

        $this->postJson('/api/v1/auth/register', [
            'first_name' => 'Taylor',
            'last_name' => 'Morgan',
            'email' => 'taylor@gmail.com',
            'dob' => now()->subYears(18)->toDateString(),
            'password' => 'StrongPassword123!',
            'password_confirmation' => 'StrongPassword123!',
        ])->assertAccepted()
            ->assertJsonPath('email', 'taylor@gmail.com');

        $otp = null;
        Mail::assertSent(RegistrationOtpMail::class, function (RegistrationOtpMail $mail) use (&$otp) {
            $otp = $mail->otp;

            return true;
        });

        $response = $this->postJson('/api/v1/auth/register/verify', [
            'email' => 'taylor@gmail.com',
            'otp' => $otp,
            'device_name' => 'test-device',
        ])->assertCreated()
            ->assertJsonPath('data.email', 'taylor@gmail.com')
            ->assertJsonPath('token_type', 'Bearer');

        $token = $response->json('token');

        $this->withToken($token)->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.email', 'taylor@gmail.com');

        $this->postJson('/api/v1/auth/login', [
            'email' => 'taylor@gmail.com',
            'password' => 'StrongPassword123!',
            'device_name' => 'second-device',
        ])->assertOk()
            ->assertJsonPath('data.email', 'taylor@gmail.com')
            ->assertJsonPath('token_type', 'Bearer');

        $this->withToken($token)->postJson('/api/v1/auth/logout')->assertOk();
        $this->assertDatabaseMissing('personal_access_tokens', ['id' => explode('|', $token, 2)[0]]);
        Auth::forgetGuards();
        $this->withToken($token)->getJson('/api/v1/auth/me')->assertUnauthorized();
    }

    public function test_mobile_resource_routes_require_a_bearer_token(): void
    {
        $this->getJson('/api/v1/todos')->assertUnauthorized();
    }

    public function test_inertia_first_party_session_can_use_the_same_versioned_api(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->withHeader('Origin', 'http://localhost')
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.id', $user->id);
    }

    public function test_first_party_session_works_when_lan_host_differs_from_app_url(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->withHeader('Origin', 'http://192.168.1.3:8080')
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.id', $user->id);

        $this->withHeader('Origin', 'http://192.168.1.3:8080')
            ->getJson("/api/v1/users/{$user->id}/folders-files")
            ->assertOk();
        $this->withHeader('Origin', 'http://192.168.1.3:8080')
            ->getJson("/api/v1/todos?user_id={$user->id}")
            ->assertOk();
    }

    public function test_existing_web_api_routes_remain_available(): void
    {
        $this->getJson('/api/verify-email-domain?email=bad')->assertUnprocessable();
    }
}
