<?php

namespace Tests\Feature;

use App\Mail\RegistrationOtpMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class EmailOtpRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_account_is_created_only_after_the_email_otp_is_correct(): void
    {
        Mail::fake();

        $registration = [
            'first_name' => 'Taylor',
            'last_name' => 'Morgan',
            'email' => 'taylor@gmail.com',
            'dob' => now()->subYears(18)->toDateString(),
            'password' => 'StrongPassword123!',
            'password_confirmation' => 'StrongPassword123!',
        ];

        $this->post('/register', $registration)->assertRedirect('/register');

        $this->assertDatabaseCount('users', 0);
        $this->get('/register')
            ->assertInertia(fn ($page) => $page
                ->where('pendingVerification', true)
                ->where('pendingEmail', 'taylor@gmail.com'));

        $otp = null;
        Mail::assertSent(RegistrationOtpMail::class, function (RegistrationOtpMail $mail) use (&$otp) {
            $otp = $mail->otp;

            return true;
        });

        $this->post('/register/verify-otp', ['otp' => '000000'])
            ->assertSessionHasErrors('otp');
        $this->assertDatabaseCount('users', 0);

        $this->post('/register/verify-otp', ['otp' => $otp])
            ->assertRedirect('/login')
            ->assertSessionHas('status');

        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseHas('users', [
            'email' => 'taylor@gmail.com',
        ]);
        $user = User::where('email', 'taylor@gmail.com')->firstOrFail();
        $this->assertNotNull($user->email_verified_at);
        $this->assertTrue($user->is_verified);

        $this->get('/login')->assertInertia(fn (Assert $page) => $page
            ->component('Auth/Login')
            ->where('status', 'Your email has been verified and your account is ready. Please sign in.'));
    }

    public function test_inertia_otp_verification_forces_a_full_navigation_to_login(): void
    {
        Mail::fake();

        $this->post('/register', [
            'first_name' => 'Taylor',
            'last_name' => 'Morgan',
            'email' => 'taylor@gmail.com',
            'dob' => now()->subYears(18)->toDateString(),
            'password' => 'StrongPassword123!',
            'password_confirmation' => 'StrongPassword123!',
        ]);

        $otp = null;
        Mail::assertSent(RegistrationOtpMail::class, function (RegistrationOtpMail $mail) use (&$otp) {
            $otp = $mail->otp;

            return true;
        });

        $this->post('/register/verify-otp', ['otp' => $otp], [
            'X-Inertia' => 'true',
            'X-Requested-With' => 'XMLHttpRequest',
            'Accept' => 'text/html, application/xhtml+xml',
        ])
            ->assertStatus(409)
            ->assertHeader('X-Inertia-Location', '/login')
            ->assertSessionHas('status', 'Your email has been verified and your account is ready. Please sign in.');

        $this->get('/login')->assertInertia(fn (Assert $page) => $page
            ->component('Auth/Login')
            ->where('status', 'Your email has been verified and your account is ready. Please sign in.'));
    }

    public function test_signup_code_must_be_six_digits(): void
    {
        Mail::fake();

        $this->post('/register', [
            'first_name' => 'Taylor',
            'last_name' => 'Morgan',
            'email' => 'taylor@gmail.com',
            'dob' => now()->subYears(18)->toDateString(),
            'password' => 'StrongPassword123!',
            'password_confirmation' => 'StrongPassword123!',
        ])->assertRedirect('/register');

        $this->post('/register/verify-otp', ['otp' => '123'])
            ->assertSessionHasErrors('otp');

        $this->assertDatabaseCount('users', 0);
    }

    public function test_email_verification_link_redirects_to_login_with_a_visible_success_message(): void
    {
        $user = User::factory()->unverified()->create();
        $verifyUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(10),
            ['id' => $user->id, 'hash' => sha1($user->getEmailForVerification())]
        );

        $this->get($verifyUrl)->assertRedirect('/login')->assertSessionHas('status');

        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->get('/login')->assertInertia(fn (Assert $page) => $page
            ->component('Auth/Login')
            ->where('status', 'Your email address has been verified successfully! You can now log in.'));
    }

    public function test_five_incorrect_codes_invalidate_the_code_without_creating_an_account(): void
    {
        Mail::fake();

        $this->post('/register', [
            'first_name' => 'Taylor',
            'last_name' => 'Morgan',
            'email' => 'taylor@gmail.com',
            'dob' => now()->subYears(18)->toDateString(),
            'password' => 'StrongPassword123!',
            'password_confirmation' => 'StrongPassword123!',
        ])->assertRedirect('/register');

        $otp = null;
        Mail::assertSent(RegistrationOtpMail::class, function (RegistrationOtpMail $mail) use (&$otp) {
            $otp = $mail->otp;

            return true;
        });

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post('/register/verify-otp', ['otp' => '000000'])
                ->assertSessionHasErrors('otp');
        }

        $this->post('/register/verify-otp', ['otp' => $otp])
            ->assertSessionHasErrors('otp');
        $this->assertDatabaseCount('users', 0);

        $this->travel(61)->seconds();
        $this->from('/register')->post('/register/resend-otp')->assertRedirect('/register');

        Mail::assertSentTimes(RegistrationOtpMail::class, 2);
        $newOtp = Mail::sent(RegistrationOtpMail::class)->last()->otp;

        $this->post('/register/verify-otp', ['otp' => $newOtp])
            ->assertRedirect('/login');
        $this->assertDatabaseCount('users', 1);
    }

    public function test_email_is_checked_again_before_account_creation(): void
    {
        Mail::fake();

        $this->post('/register', [
            'first_name' => 'Taylor',
            'last_name' => 'Morgan',
            'email' => 'taylor@gmail.com',
            'dob' => now()->subYears(18)->toDateString(),
            'password' => 'StrongPassword123!',
            'password_confirmation' => 'StrongPassword123!',
        ])->assertRedirect('/register');

        $otp = null;
        Mail::assertSent(RegistrationOtpMail::class, function (RegistrationOtpMail $mail) use (&$otp) {
            $otp = $mail->otp;

            return true;
        });

        User::factory()->create(['email' => 'taylor@gmail.com']);

        $this->post('/register/verify-otp', ['otp' => $otp])
            ->assertSessionHasErrors('email');
        $this->assertDatabaseCount('users', 1);
    }

    public function test_returning_to_signup_restores_details_and_country_code_without_password(): void
    {
        Mail::fake();

        $this->post('/register', [
            'first_name' => 'Taylor',
            'last_name' => 'Morgan',
            'email' => 'taylor@gmail.com',
            'dob' => now()->subYears(18)->toDateString(),
            'country_code' => '+44',
            'phone' => '2071234567',
            'pincode' => 'AB123',
            'password' => 'StrongPassword123!',
            'password_confirmation' => 'StrongPassword123!',
        ])->assertRedirect('/register');

        $this->post('/register/cancel')->assertRedirect('/register');

        $this->get('/register')
            ->assertInertia(fn ($page) => $page
                ->where('pendingVerification', false)
                ->where('registrationDetails.first_name', 'Taylor')
                ->where('registrationDetails.last_name', 'Morgan')
                ->where('registrationDetails.email', 'taylor@gmail.com')
                ->where('registrationDetails.country_code', '+44')
                ->where('registrationDetails.phone', '2071234567')
                ->where('registrationDetails.pincode', 'AB123')
                ->missing('registrationDetails.password'));

        $this->assertDatabaseCount('users', 0);
    }
}
