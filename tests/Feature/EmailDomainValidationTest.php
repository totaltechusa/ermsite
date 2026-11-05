<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmailDomainValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_rejects_reserved_and_test_email_domains(): void
    {
        foreach (['taylor@example.com', 'taylor@test.com', 'taylor@example.test'] as $email) {
            $this->postJson('/api/v1/auth/register', [
                'first_name' => 'Taylor',
                'last_name' => 'Morgan',
                'email' => $email,
                'password' => 'StrongPassword123!',
                'password_confirmation' => 'StrongPassword123!',
            ])->assertUnprocessable()
                ->assertJsonValidationErrors('email');
        }

        $this->assertDatabaseCount('users', 0);
    }

    public function test_user_api_rejects_reserved_or_nonexistent_email_domains(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        foreach (['person@example.org', 'person@no-such-domain-4703.invalid'] as $email) {
            $this->postJson('/api/users', [
                'first_name' => 'Taylor',
                'last_name' => 'Morgan',
                'email' => $email,
            ])->assertUnprocessable()
                ->assertJsonValidationErrors('email');
        }

        $this->assertDatabaseCount('users', 1);
    }

    public function test_live_domain_check_rejects_example_and_disposable_domains(): void
    {
        $this->getJson('/api/verify-email-domain?email=user%40example.com')
            ->assertUnprocessable()
            ->assertJsonPath('valid', false);

        $this->getJson('/api/verify-email-domain?email=user%40sub.mailinator.com')
            ->assertUnprocessable()
            ->assertJsonPath('valid', false);
    }
}
