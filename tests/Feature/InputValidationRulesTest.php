<?php

namespace Tests\Feature;

use App\Mail\UserPasswordSetupMail;
use App\Models\Folder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class InputValidationRulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_rejects_names_that_start_with_a_number_after_trimming(): void
    {
        $response = $this->postJson('/register', [
            'first_name' => '  123',
            'last_name' => 'Morgan',
            'email' => 'taylor@example.test',
            'password' => 'StrongPassword123!',
            'password_confirmation' => 'StrongPassword123!',
        ]);

        $response->assertUnprocessable()->assertJsonValidationErrors('first_name');

        $this->postJson('/register', [
            'first_name' => 'Taylor',
            'last_name' => '  456',
            'email' => 'morgan@example.test',
            'password' => 'StrongPassword123!',
            'password_confirmation' => 'StrongPassword123!',
        ])->assertUnprocessable()->assertJsonValidationErrors('last_name');
    }

    public function test_registration_rejects_birthdates_under_18_and_missing_birthdate(): void
    {
        $registration = [
            'first_name' => 'Taylor',
            'last_name' => 'Morgan',
            'email' => 'adult-check@gmail.com',
            'password' => 'StrongPassword123!',
            'password_confirmation' => 'StrongPassword123!',
        ];

        $this->postJson('/register', $registration)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('dob');

        $this->postJson('/register', $registration + [
            'dob' => now()->subYears(18)->addDay()->toDateString(),
        ])->assertUnprocessable()->assertJsonValidationErrors('dob');
    }

    public function test_underage_users_cannot_log_in_through_the_web_or_mobile_api(): void
    {
        $underageUser = User::factory()->create([
            'email' => 'underage@gmail.com',
            'password' => Hash::make('ValidPassword123!'),
            'dob' => now()->subYears(18)->addDay()->toDateString(),
        ]);

        $this->post('/login', [
            'email' => $underageUser->email,
            'password' => 'ValidPassword123!',
        ])->assertSessionHasErrors('email');

        $this->postJson('/api/v1/auth/login', [
            'email' => $underageUser->email,
            'password' => 'ValidPassword123!',
        ])->assertForbidden()
            ->assertJsonPath('message', 'You must be at least 18 years old to log in.');
    }

    public function test_user_api_rejects_first_and_last_names_starting_with_numbers(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $this->postJson('/api/users', [
            'first_name' => '123',
            'last_name' => 'Morgan',
            'email' => 'first@example.test',
        ])->assertUnprocessable()->assertJsonValidationErrors('first_name');

        $this->postJson('/api/users', [
            'first_name' => 'Taylor',
            'last_name' => '456',
            'email' => 'last@example.test',
        ])->assertUnprocessable()->assertJsonValidationErrors('last_name');

        $user = User::factory()->create();
        $this->putJson("/api/users/{$user->id}", [
            'first_name' => '789',
            'last_name' => 'Morgan',
            'email' => $user->email,
        ])->assertUnprocessable()->assertJsonValidationErrors('first_name');
    }

    public function test_user_details_respect_name_email_phone_and_pincode_limits(): void
    {
        Mail::fake();
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $this->postJson('/api/users', [
            'first_name' => str_repeat('T', 101),
            'last_name' => 'Morgan',
            'email' => 'first-limit@example.test',
        ])->assertUnprocessable()->assertJsonValidationErrors('first_name');

        $this->postJson('/api/users', [
            'first_name' => 'Taylor',
            'last_name' => 'Morgan',
            'email' => str_repeat('a', 90) . '@example.test',
        ])->assertUnprocessable()->assertJsonValidationErrors('email');

        $this->postJson('/api/users', [
            'first_name' => 'Taylor',
            'last_name' => 'Morgan',
            'email' => 'phone-limit@example.test',
            'phone' => '123456789012',
        ])->assertUnprocessable()->assertJsonValidationErrors('phone');

        $this->postJson('/api/users', [
            'first_name' => 'Taylor',
            'last_name' => 'Morgan',
            'email' => 'minor-user@gmail.com',
            'dob' => now()->subYears(18)->addDay()->toDateString(),
        ])->assertUnprocessable()->assertJsonValidationErrors('dob');

        $this->postJson('/api/users', [
            'first_name' => 'Taylor',
            'last_name' => 'Morgan',
            'email' => 'valid-limits@gmail.com',
            'phone' => '(555) 123-4567',
            'pincode' => 'ABC1234567',
            'dob' => now()->subYears(18)->toDateString(),
        ])->assertCreated();

        $this->assertDatabaseHas('users', [
            'email' => 'valid-limits@gmail.com',
            'phone' => '5551234567',
            'pincode' => 'ABC1234567',
        ]);
    }

    public function test_authenticated_profile_rejects_first_and_last_names_starting_with_numbers(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->postJson('/api/profile', [
            'first_name' => '23313213',
            'last_name' => 'Taylor',
            'email' => $user->email,
            '_method' => 'PUT',
        ])->assertUnprocessable()->assertJsonValidationErrors('first_name');

        $this->actingAs($user)->postJson('/api/profile', [
            'first_name' => 'Taylor',
            'last_name' => '456',
            'email' => $user->email,
            '_method' => 'PUT',
        ])->assertUnprocessable()->assertJsonValidationErrors('last_name');
    }

    public function test_authenticated_profile_rejects_a_future_date_of_birth(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->postJson('/api/profile', [
            'first_name' => $user->first_name,
            'last_name' => $user->last_name,
            'email' => $user->email,
            'dob' => now()->addDay()->toDateString(),
            '_method' => 'PUT',
        ])->assertUnprocessable()->assertJsonValidationErrors('dob');
    }

    public function test_user_api_rejects_future_dates_of_birth_on_create_and_update(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $this->postJson('/api/users', [
        'first_name' => 'Taylor',
        'last_name' => 'Morgan',
        'email' => 'future-create@gmail.com',
        'dob' => now()->addDay()->toDateString(),
        ])->assertUnprocessable()->assertJsonValidationErrors('dob');

        $user = User::factory()->create();

        $this->putJson("/api/users/{$user->id}", [
        'first_name' => $user->first_name,
        'last_name' => $user->last_name,
        'email' => $user->email,
        'dob' => now()->addDay()->toDateString(),
        ])->assertUnprocessable()->assertJsonValidationErrors('dob');
    }

    public function test_admin_user_creation_sends_a_password_setup_link_without_using_supplied_password(): void
    {
        Mail::fake();
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->postJson('/api/v1/users', [
        'first_name' => 'Taylor',
        'last_name' => 'Morgan',
        'email' => 'new-user@gmail.com',
        'dob' => now()->subYears(18)->toDateString(),
        'password' => 'weak',
        ])->assertCreated()
        ->assertJsonPath('password_setup_email_sent', true);

        $user = User::where('email', 'new-user@gmail.com')->firstOrFail();
        $this->assertNotSame('weak', $user->password);
        $this->assertFalse(Hash::check('weak', $user->password));
        $this->assertArrayNotHasKey('password', $response->json('data'));

        $setupUrl = null;
        Mail::assertSent(UserPasswordSetupMail::class, function (UserPasswordSetupMail $mail) use ($user, &$setupUrl) {
        $setupUrl = $mail->setupUrl;
        $html = $mail->render();

        return $mail->user->is($user)
            && str_contains($mail->setupUrl, '/reset-password/')
            && str_contains($mail->setupUrl, 'email=new-user%40gmail.com')
            && str_contains($html, 'data:image/png;base64,')
            && str_contains($html, '>Set up your password</a>')
            && str_contains($html, 'This link does not expire')
            && !str_contains($html, '60 minutes');
        });

        $token = basename((string) parse_url($setupUrl, PHP_URL_PATH));
        Auth::guard('web')->logout();
        Auth::forgetGuards();

        $this->post('/reset-password', [
        'token' => $token,
        'email' => $user->email,
        'password' => 'StrongPassword123!',
        'password_confirmation' => 'StrongPassword123!',
        ])->assertRedirect('/login');

        $this->assertTrue(Hash::check('StrongPassword123!', $user->fresh()->password));
    }

    public function test_user_api_ignores_password_input_on_update(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $user = User::factory()->create([
            'first_name' => 'Taylor',
            'last_name' => 'Morgan',
            'email' => 'update-password@gmail.com',
        ]);
        $existingPassword = $user->password;

        $this->putJson("/api/users/{$user->id}", [
            'first_name' => $user->first_name,
            'last_name' => $user->last_name,
            'email' => $user->email,
            'password' => 'weak',
        ])->assertOk();

        $this->assertSame($existingPassword, $user->fresh()->password);
    }

    public function test_authenticated_profile_rejects_email_changes(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->postJson('/api/profile', [
            'first_name' => $user->first_name,
            'last_name' => $user->last_name,
            'email' => 'changed@example.com',
            '_method' => 'PUT',
        ])->assertUnprocessable()->assertJsonValidationErrors('email');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'email' => $user->email,
        ]);
    }

    public function test_user_api_rejects_pincodes_outside_five_to_ten_alphanumeric_characters(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $response = $this->postJson('/api/users', [
            'first_name' => 'Taylor',
            'last_name' => 'Morgan',
            'email' => 'taylor@example.test',
            'pincode' => 'AB12',
        ]);

        $response->assertUnprocessable()->assertJsonValidationErrors('pincode');

        $this->postJson('/api/users', [
            'first_name' => 'Taylor',
            'last_name' => 'Morgan',
            'email' => 'taylor2@example.test',
            'pincode' => 'AB123456789',
        ])->assertUnprocessable()->assertJsonValidationErrors('pincode');

        $this->postJson('/api/users', [
            'first_name' => 'Taylor',
            'last_name' => 'Morgan',
            'email' => 'taylor3@example.test',
            'pincode' => 'AB12#',
        ])->assertUnprocessable()->assertJsonValidationErrors('pincode');
    }

    public function test_folder_create_and_rename_enforce_a_thirty_character_limit_and_non_numeric_start(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->postJson('/api/folders', [
            'user_id' => $user->id,
            'name' => '  1Folder',
        ])->assertUnprocessable()->assertJsonValidationErrors('name');

        $this->postJson('/api/folders', [
            'user_id' => $user->id,
            'name' => '3232323',
        ])->assertUnprocessable()->assertJsonValidationErrors('name');

        $this->postJson('/api/folders', [
            'user_id' => $user->id,
            'name' => str_repeat('F', 31),
        ])->assertUnprocessable()->assertJsonValidationErrors('name');

        $folder = Folder::create(['user_id' => $user->id, 'name' => 'Documents']);
        $this->putJson("/api/folders/{$folder->id}", [
            'name' => str_repeat('R', 31),
        ])->assertUnprocessable()->assertJsonValidationErrors('name');
    }

    public function test_file_and_subfolder_names_are_validated_in_batch_uploads(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $folder = Folder::create(['user_id' => $user->id, 'name' => 'Documents']);
        $file = UploadedFile::fake()->create('document.pdf', 1, 'application/pdf');

        $this->postJson('/api/files/batch', [
            'folder_id' => $folder->id,
            'user_id' => $user->id,
            'file_count' => 1,
            'files' => [$file],
            'names' => ['3232323.pdf'],
        ])->assertUnprocessable()->assertJsonValidationErrors('names.0');

        $this->postJson('/api/files/batch', [
            'folder_id' => $folder->id,
            'user_id' => $user->id,
            'file_count' => 1,
            'files' => [$file],
            'names' => ['document.pdf'],
            'sub_folder' => str_repeat('S', 31),
        ])->assertUnprocessable()->assertJsonValidationErrors('sub_folder');

        $this->postJson('/api/files/batch', [
            'folder_id' => $folder->id,
            'user_id' => $user->id,
            'file_count' => 1,
            'files' => [$file],
            'names' => ['D' . str_repeat('F', 100) . '.pdf'],
        ])->assertUnprocessable()->assertJsonValidationErrors('names.0');
    }

    public function test_single_file_create_update_and_subfolder_reject_names_starting_with_a_number(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $folder = Folder::create(['user_id' => $user->id, 'name' => 'Documents']);

        $this->postJson('/api/files', [
            'folder_id' => $folder->id,
            'user_id' => $user->id,
            'name' => '98765.pdf',
        ])->assertUnprocessable()->assertJsonValidationErrors('name');

        $this->postJson('/api/files', [
            'folder_id' => $folder->id,
            'user_id' => $user->id,
            'name' => 'document.pdf',
            'sub_folder' => '2026 Reports',
        ])->assertUnprocessable()->assertJsonValidationErrors('sub_folder');

        $created = $this->postJson('/api/files', [
            'folder_id' => $folder->id,
            'user_id' => $user->id,
            'name' => 'document.pdf',
        ])->assertCreated();

        $this->putJson('/api/files/' . $created->json('data.id'), [
            'name' => '123-renamed.pdf',
        ])->assertUnprocessable()->assertJsonValidationErrors('name');
    }
}
