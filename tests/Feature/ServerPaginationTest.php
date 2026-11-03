<?php

namespace Tests\Feature;

use App\Models\Folder;
use App\Models\Todo;
use App\Models\TodoHistory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ServerPaginationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_api_returns_only_the_requested_page_and_pagination_metadata(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        User::factory()->count(5)->create(['role' => 'user']);
        $token = $admin->createToken('test')->plainTextToken;

        $response = $this->withToken($token)
            ->getJson('/api/v1/users?per_page=2&page=2')
            ->assertOk()
            ->assertJsonPath('pagination.current_page', 2)
            ->assertJsonPath('pagination.per_page', 2)
            ->assertJsonPath('pagination.total', 5)
            ->assertJsonCount(2, 'data');

        $this->assertSame(5, $response->json('counts.all'));
    }

    public function test_folder_api_paginates_folders_and_only_returns_files_for_the_requested_folder(): void
    {
        $user = User::factory()->create();
        $folder = Folder::create(['user_id' => $user->id, 'name' => 'Folder 1']);
        Folder::create(['user_id' => $user->id, 'name' => 'Folder 2']);
        Folder::create(['user_id' => $user->id, 'name' => 'Folder 3']);
        $token = $user->createToken('test')->plainTextToken;

        $this->withToken($token)
            ->getJson("/api/v1/users/{$user->id}/folders-files?per_page=2&page=2")
            ->assertOk()
            ->assertJsonPath('foldersPagination.current_page', 2)
            ->assertJsonPath('foldersPagination.total', 3)
            ->assertJsonCount(1, 'folders')
            ->assertJsonCount(1, 'filesMap');
    }

    public function test_todo_api_returns_pages_with_counts_for_the_full_matching_list(): void
    {
        $user = User::factory()->create();
        for ($index = 1; $index <= 5; $index++) {
            Todo::create([
                'user_id' => $user->id,
                'title' => "Task {$index}",
                'completed' => false,
                'status' => 'pending',
            ]);
        }
        $token = $user->createToken('test')->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/v1/todos?per_page=2&page=2')
            ->assertOk()
            ->assertJsonPath('pagination.current_page', 2)
            ->assertJsonPath('pagination.per_page', 2)
            ->assertJsonPath('pagination.total', 5)
            ->assertJsonPath('counts.total', 5)
            ->assertJsonCount(2, 'data');
    }

    public function test_todo_api_filters_and_counts_using_the_selected_users_assignment_status(): void
    {
        $user = User::factory()->create();
        $completedTodo = Todo::create([
            'user_id' => $user->id,
            'title' => 'Completed for user',
            'completed' => false,
            'status' => 'pending',
        ]);
        $pendingTodo = Todo::create([
            'user_id' => $user->id,
            'title' => 'Pending for user',
            'completed' => true,
            'status' => 'completed',
        ]);
        $completedTodo->users()->attach($user->id, ['completed' => true, 'status' => 'completed']);
        $pendingTodo->users()->attach($user->id, ['completed' => false, 'status' => 'pending']);
        $token = $user->createToken('test')->plainTextToken;

        $this->withToken($token)
            ->getJson("/api/v1/todos?user_id={$user->id}&status=completed")
            ->assertOk()
            ->assertJsonPath('pagination.total', 1)
            ->assertJsonPath('counts.total', 2)
            ->assertJsonPath('counts.completed', 1)
            ->assertJsonPath('counts.pending', 1)
            ->assertJsonPath('data.0.title', 'Completed for user')
            ->assertJsonPath('data.0.status', 'completed')
            ->assertJsonPath('data.0.completed', true);
    }

    public function test_user_dashboard_counts_tasks_using_the_users_assignment_status(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $completedTodo = Todo::create([
            'user_id' => $user->id,
            'title' => 'Completed for user',
            'completed' => false,
            'status' => 'pending',
        ]);
        $pendingTodo = Todo::create([
            'user_id' => $user->id,
            'title' => 'Pending for user',
            'completed' => true,
            'status' => 'completed',
        ]);
        $completedTodo->users()->attach($user->id, ['completed' => true, 'status' => 'completed']);
        $pendingTodo->users()->attach($user->id, ['completed' => false, 'status' => 'pending']);

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('User/Dashboard')
                ->where('taskCounts.total', 2)
                ->where('taskCounts.pending', 1)
                ->where('taskCounts.completed', 1));
    }

    public function test_previous_todo_api_returns_a_bounded_page_for_the_authenticated_user(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        for ($index = 1; $index <= 3; $index++) {
            $todo = Todo::create([
                'user_id' => $otherUser->id,
                'title' => "Previous task {$index}",
                'completed' => false,
                'status' => 'pending',
            ]);
            TodoHistory::create([
                'todo_id' => $todo->id,
                'actor_id' => $otherUser->id,
                'actor_name' => $otherUser->name,
                'affected_user_id' => $user->id,
                'affected_user_name' => $user->name,
                'event_type' => 'unassigned',
                'from_value' => 'assigned',
                'to_value' => 'unassigned',
            ]);
        }
        $token = $user->createToken('test')->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/v1/todos/previous?per_page=2&page=2')
            ->assertOk()
            ->assertJsonPath('pagination.current_page', 2)
            ->assertJsonPath('pagination.total', 3)
            ->assertJsonCount(1, 'data');
    }

    public function test_todo_api_accepts_and_updates_a_due_date(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('test')->plainTextToken;

        $createResponse = $this->withToken($token)
            ->postJson('/api/v1/todos', [
                'title' => 'Task with due date',
                'due_date' => '2026-11-10',
            ])
            ->assertCreated()
            ->assertJsonPath('data.due_date', '2026-11-10');

        $this->withToken($token)
            ->putJson('/api/v1/todos/' . $createResponse->json('data.id'), [
                'due_date' => '2026-11-12',
            ])
            ->assertOk()
            ->assertJsonPath('data.due_date', '2026-11-12');
    }

    public function test_overdue_todos_are_completed_for_all_assignees_but_due_today_is_not_overdue(): void
    {
        Carbon::setTestNow('2026-11-03 17:00:00');
        $firstUser = User::factory()->create();
        $secondUser = User::factory()->create();

        $overdue = Todo::create([
            'user_id' => $firstUser->id,
            'title' => 'Overdue task',
            'status' => 'pending',
            'completed' => false,
            'due_date' => '2026-11-02',
        ]);
        $overdue->users()->attach([
            $firstUser->id => ['status' => 'pending', 'completed' => false],
            $secondUser->id => ['status' => 'in_progress', 'completed' => false],
        ]);

        $dueToday = Todo::create([
            'user_id' => $firstUser->id,
            'title' => 'Due today',
            'status' => 'pending',
            'completed' => false,
            'due_date' => '2026-11-03',
        ]);
        $dueToday->users()->attach($firstUser->id, ['status' => 'pending', 'completed' => false]);

        try {
            $this->artisan('todos:complete-overdue')->assertExitCode(0);

            $this->assertDatabaseHas('todos', [
                'id' => $overdue->id,
                'status' => 'completed',
                'completed' => true,
            ]);
            $this->assertDatabaseHas('todo_user', [
                'todo_id' => $overdue->id,
                'user_id' => $secondUser->id,
                'status' => 'completed',
                'completed' => true,
            ]);
            $this->assertDatabaseHas('todos', [
                'id' => $dueToday->id,
                'status' => 'pending',
                'completed' => false,
            ]);
            $this->assertDatabaseCount('todo_histories', 2);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_manage_users_web_page_renders_only_its_initial_page(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        User::factory()->count(8)->create(['role' => 'user']);

        $this->actingAs($admin)
            ->get('/manageUsers')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Users/Index')
                ->has('initialUsers', 6)
                ->where('usersPagination.total', 8)
                ->where('usersPagination.last_page', 2));
    }

    public function test_user_can_upload_a_profile_photo_and_api_user_list_returns_its_url(): void
    {
        Storage::fake('public');
        $user = User::factory()->create([
            'first_name' => 'Photo',
            'last_name' => 'User',
        ]);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($user)
            ->post('/api/v1/profile', [
                'first_name' => $user->first_name,
                'last_name' => $user->last_name,
                'email' => $user->email,
                'profile_photo' => UploadedFile::fake()->createWithContent(
                    'profile.png',
                    base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/l54AAAAASUVORK5CYII=')
                ),
            ])
            ->assertOk()
            ->assertJsonPath('status', 'success');

        $storedPath = $user->fresh()->profile_photo_path;
        $this->assertNotEmpty($storedPath);
        Storage::disk('public')->assertExists($storedPath);

        $this->withToken($admin->createToken('test')->plainTextToken)
            ->getJson('/api/v1/users')
            ->assertOk()
            ->assertJsonPath('data.0.profile_photo_url', Storage::disk('public')->url($storedPath));
    }

    public function test_profile_photo_upload_rejects_non_image_files(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/api/v1/profile', [
                'first_name' => $user->first_name,
                'last_name' => $user->last_name,
                'email' => $user->email,
                'profile_photo' => UploadedFile::fake()->create('not-an-image.txt', 10, 'text/plain'),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('profile_photo');

        $this->assertNull($user->fresh()->profile_photo_path);
    }

    public function test_admin_can_upload_profile_photos_when_creating_and_updating_users(): void
    {
        Storage::fake('public');
        Mail::fake();
        $admin = User::factory()->create(['role' => 'admin']);
        $token = $admin->createToken('test')->plainTextToken;
        $pngContent = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/l54AAAAASUVORK5CYII=');

        $createResponse = $this->withToken($token)
            ->post('/api/v1/users', [
                'first_name' => 'Photo',
                'last_name' => 'Created',
                'email' => 'photo-created@gmail.com',
                'profile_photo' => UploadedFile::fake()->createWithContent('created.png', $pngContent),
            ])
            ->assertCreated()
            ->assertJsonPath('status', 'success');

        $userId = $createResponse->json('data.id');
        $createdPhotoPath = User::findOrFail($userId)->profile_photo_path;
        $this->assertNotEmpty($createdPhotoPath);
        Storage::disk('public')->assertExists($createdPhotoPath);

        $updateResponse = $this->withToken($token)
            ->post("/api/v1/users/{$userId}", [
                '_method' => 'PUT',
                'first_name' => 'Photo',
                'last_name' => 'Updated',
                'email' => 'photo-created@gmail.com',
                'profile_photo' => UploadedFile::fake()->createWithContent('updated.png', $pngContent),
            ])
            ->assertOk()
            ->assertJsonPath('status', 'success');

        $updatedPhotoPath = User::findOrFail($userId)->profile_photo_path;
        $this->assertNotSame($createdPhotoPath, $updatedPhotoPath);
        Storage::disk('public')->assertMissing($createdPhotoPath);
        Storage::disk('public')->assertExists($updatedPhotoPath);
        $this->assertSame(
            Storage::disk('public')->url($updatedPhotoPath),
            $updateResponse->json('data.profile_photo_url')
        );
    }
}
