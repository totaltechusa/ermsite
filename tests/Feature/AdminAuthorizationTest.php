<?php

namespace Tests\Feature;

use App\Models\Folder;
use App\Models\FolderFile;
use App\Models\FolderSubfolder;
use App\Models\Todo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_management_routes_require_admin_authorization(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $this->getJson('/api/v1/users')->assertUnauthorized();
        $this->postJson('/api/users', [])->assertUnauthorized();

        $this->actingAs($user)
            ->getJson('/api/v1/users')
            ->assertForbidden();
        $this->actingAs($user)
            ->postJson('/api/users', [
                'first_name' => 'Unauthorised',
                'last_name' => 'User',
                'email' => 'unauthorised@example.test',
            ])
            ->assertForbidden();
        $this->actingAs($user)
            ->deleteJson('/api/v1/clients/' . $user->id)
            ->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => 'unauthorised@example.test']);
        $this->assertDatabaseHas('users', ['id' => $user->id]);
    }

    public function test_admin_can_view_and_update_their_own_profile(): void
    {
        $admin = User::factory()->create([
            'name' => 'Original Admin',
            'first_name' => 'Original',
            'last_name' => 'Admin',
            'role' => 'admin',
        ]);

        $this->actingAs($admin)->get('/profile')->assertInertia(
            fn (Assert $page) => $page
                ->component('User/Profile')
                ->where('user.id', $admin->id)
                ->where('user.role', 'admin')
        );

        $this->actingAs($admin)->postJson('/api/v1/profile', [
            'first_name' => 'Updated',
            'last_name' => 'Administrator',
            'email' => $admin->email,
            'phone' => '5551234567',
            'city' => 'Austin',
        ])->assertOk()
            ->assertJsonPath('data.name', 'Updated Administrator')
            ->assertJsonPath('data.role', 'admin');

        $this->assertDatabaseHas('users', [
            'id' => $admin->id,
            'name' => 'Updated Administrator',
            'role' => 'admin',
            'phone' => '5551234567',
            'city' => 'Austin',
        ]);
    }

    public function test_regular_users_only_see_and_change_their_own_tasks(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $otherUser = User::factory()->create(['role' => 'user']);
        $ownTodo = Todo::create(['user_id' => $user->id, 'title' => 'Own task']);
        $otherTodo = Todo::create(['user_id' => $otherUser->id, 'title' => 'Other task']);

        $this->actingAs($user)
            ->getJson('/api/v1/todos?user_id=' . $otherUser->id)
            ->assertOk()
            ->assertJsonPath('pagination.total', 1)
            ->assertJsonPath('data.0.id', $ownTodo->id);

        $this->actingAs($user)
            ->postJson("/api/v1/todos/{$otherTodo->id}/toggle", [
                'user_id' => $otherUser->id,
                'status' => 'completed',
            ])
            ->assertForbidden();
        $this->actingAs($user)
            ->postJson("/api/v1/todos/{$ownTodo->id}/assign", ['user_ids' => [$otherUser->id]])
            ->assertForbidden();
        $this->actingAs($user)
            ->deleteJson("/api/v1/todos/{$otherTodo->id}?user_id={$otherUser->id}")
            ->assertForbidden();

        $this->assertDatabaseHas('todos', ['id' => $otherTodo->id, 'completed' => false]);
    }

    public function test_regular_users_cannot_access_another_users_folders_or_files(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $otherUser = User::factory()->create(['role' => 'user']);
        $folder = Folder::create(['user_id' => $otherUser->id, 'name' => 'Private']);
        $file = FolderFile::create([
            'folder_id' => $folder->id,
            'user_id' => $otherUser->id,
            'name' => 'private.pdf',
        ]);

        $this->actingAs($user)
            ->getJson("/api/v1/users/{$otherUser->id}/folders-files")
            ->assertForbidden();
        $this->actingAs($user)
            ->deleteJson("/api/v1/folders/{$folder->id}")
            ->assertForbidden();
        $this->actingAs($user)
            ->get("/files/{$file->id}/view")
            ->assertForbidden();
        $this->actingAs($user)
            ->postJson('/api/v1/folders', [
                'user_id' => $otherUser->id,
                'name' => 'Injected',
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('folders', ['id' => $folder->id]);
        $this->assertDatabaseHas('folder_files', ['id' => $file->id]);
    }

    public function test_role_scoped_folder_apis_limit_hierarchy_to_the_selected_user(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['role' => 'user']);
        $otherUser = User::factory()->create(['role' => 'user']);
        $admin = User::factory()->create(['role' => 'admin']);
        $ownFolder = Folder::create(['user_id' => $user->id, 'name' => 'My documents']);
        $otherFolder = Folder::create(['user_id' => $otherUser->id, 'name' => 'Private']);
        FolderSubfolder::create(['folder_id' => $otherFolder->id, 'name' => 'Policies']);
        FolderFile::create([
            'folder_id' => $otherFolder->id,
            'user_id' => $otherUser->id,
            'name' => 'policy.pdf',
            'sub_folder' => 'Policies',
        ]);
        Storage::disk('public')->put('uploads/private.pdf', '%PDF-1.4 test');
        FolderFile::create([
            'folder_id' => $ownFolder->id,
            'user_id' => $user->id,
            'name' => 'own.pdf',
            'file_path' => 'uploads/private.pdf',
            'admin_note' => 'Confidential admin note',
        ]);

        $this->actingAs($user)
            ->getJson("/api/v1/me/folders-files?folder_id={$ownFolder->id}")
            ->assertOk()
            ->assertJsonPath('folders.0.id', $ownFolder->id)
            ->assertJsonMissing(['name' => 'Private'])
            ->assertJsonPath('filesMap.0.0.adminNote', '');

        $this->actingAs($user)
            ->getJson("/api/v1/me/folders/{$ownFolder->id}/files")
            ->assertOk()
            ->assertJsonPath('data.0.can_print', true)
            ->assertJsonPath('data.0.admin_note', null);
        $this->actingAs($user)
            ->getJson("/api/v1/me/folders/{$ownFolder->id}/subfolders")
            ->assertOk()
            ->assertJsonPath('pagination.total', 0);

        $this->actingAs($user)
            ->getJson("/api/v1/me/folders/{$otherFolder->id}/files")
            ->assertNotFound();
        $this->actingAs($user)
            ->getJson("/api/v1/me/folders/{$otherFolder->id}/subfolders")
            ->assertNotFound();
        $this->actingAs($user)
            ->getJson("/api/v1/admin/users/{$otherUser->id}/folders-files")
            ->assertForbidden();
        $this->actingAs($user)
            ->getJson("/api/v1/admin/users/{$otherUser->id}/folder-tree")
            ->assertForbidden();

        $this->actingAs($admin)
            ->getJson("/api/v1/admin/users/{$otherUser->id}/folders-files")
            ->assertOk()
            ->assertJsonPath('folders.0.id', $otherFolder->id);
        $this->actingAs($admin)
            ->getJson("/api/v1/admin/users/{$otherUser->id}/folder-tree")
            ->assertOk()
            ->assertJsonPath('data.0.id', $otherFolder->id)
            ->assertJsonPath('data.0.subfolders.0.name', 'Policies')
            ->assertJsonPath('data.0.files.0.name', 'policy.pdf')
            ->assertJsonPath('data.0.files.0.sub_folder', 'Policies');
        $this->actingAs($admin)
            ->getJson("/api/v1/admin/users/{$otherUser->id}/folders/{$otherFolder->id}/subfolders")
            ->assertOk()
            ->assertJsonPath('pagination.total', 1);
        $this->actingAs($admin)
            ->getJson("/api/v1/admin/users/{$otherUser->id}/folders/{$ownFolder->id}/files")
            ->assertNotFound();
    }

    public function test_admins_retain_user_management_and_task_assignment_access(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'user']);
        $todo = Todo::create(['title' => 'Admin task']);

        $this->actingAs($admin)
            ->getJson('/api/v1/users')
            ->assertOk();
        $this->actingAs($admin)
            ->postJson("/api/v1/todos/{$todo->id}/assign", ['user_ids' => [$user->id]])
            ->assertOk();

        $this->assertDatabaseHas('todo_user', [
            'todo_id' => $todo->id,
            'user_id' => $user->id,
        ]);
    }

    public function test_user_and_todo_deletes_are_soft_deletes(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'user']);
        $todo = Todo::create([
            'user_id' => $user->id,
            'title' => 'Keep for history',
            'status' => 'completed',
            'completed' => true,
        ]);

        $this->actingAs($admin)
            ->deleteJson("/api/v1/users/{$user->id}")
            ->assertOk();
        $this->assertSoftDeleted('users', ['id' => $user->id]);
        $this->assertNotNull(User::withTrashed()->find($user->id));

        $this->actingAs($admin)
            ->deleteJson("/api/v1/todos/{$todo->id}")
            ->assertOk();
        $this->assertSoftDeleted('todos', ['id' => $todo->id]);
        $this->assertNotNull(Todo::withTrashed()->find($todo->id));
    }

    public function test_incomplete_assigned_todos_cannot_be_deleted_or_detached(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $assignee = User::factory()->create(['role' => 'user']);
        $todo = Todo::create([
            'user_id' => $assignee->id,
            'title' => 'Work in progress',
            'status' => 'in_progress',
            'completed' => false,
        ]);
        $todo->users()->attach($assignee->id, [
            'status' => 'in_progress',
            'completed' => false,
        ]);

        $this->actingAs($admin)
            ->deleteJson("/api/v1/todos/{$todo->id}")
            ->assertStatus(409)
            ->assertJsonPath('message', 'This task is in progress and cannot be deleted until it is completed.');

        $this->actingAs($admin)
            ->deleteJson("/api/v1/todos/{$todo->id}?user_id={$assignee->id}")
            ->assertStatus(409);

        $this->assertDatabaseHas('todos', ['id' => $todo->id, 'deleted_at' => null]);
        $this->assertDatabaseHas('todo_user', [
            'todo_id' => $todo->id,
            'user_id' => $assignee->id,
        ]);
    }

    public function test_user_can_deactivate_their_account_and_revoke_sessions(): void
    {
        $user = User::factory()->create(['status' => 'active']);
        $token = $user->createToken('test-device')->plainTextToken;

        $this->actingAs($user)
            ->withHeader('Origin', 'http://192.168.1.3:8080')
            ->postJson('/api/v1/account/deactivate')
            ->assertOk()
            ->assertJsonPath('message', 'Your account has been deactivated.');

        $this->assertSame('inactive', $user->fresh()->status);
        $this->assertDatabaseMissing('personal_access_tokens', ['tokenable_id' => $user->id]);

        Auth::forgetGuards();
        $this->withToken($token)
            ->getJson('/api/v1/auth/me')
            ->assertUnauthorized();
        $this->withHeader('Origin', 'http://192.168.1.3:8080')
            ->getJson('/api/v1/auth/me')
            ->assertUnauthorized();
    }

    public function test_user_cannot_deactivate_while_assigned_an_incomplete_task(): void
    {
        $user = User::factory()->create(['status' => 'active']);
        $todo = Todo::create([
            'user_id' => $user->id,
            'title' => 'Finish before leaving',
            'status' => 'pending',
            'completed' => false,
        ]);
        $todo->users()->attach($user->id, ['status' => 'pending', 'completed' => false]);

        $this->actingAs($user)
            ->postJson('/api/v1/account/deactivate')
            ->assertStatus(409)
            ->assertJsonPath(
                'message',
                'You cannot deactivate your account while you have incomplete tasks. Complete or reassign them first.'
            );

        $this->assertSame('active', $user->fresh()->status);
        $this->assertNotSoftDeleted('users', ['id' => $user->id]);
    }
}
