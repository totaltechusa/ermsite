<?php

namespace Tests\Feature;

use App\Models\Folder;
use App\Models\FolderFile;
use App\Models\Todo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_api_returns_current_users_summary_and_dashboard_widgets(): void
    {
        $user = User::factory()->create(['role' => 'user', 'name' => 'Dashboard User']);
        $otherUser = User::factory()->create(['role' => 'user']);
        $folder = Folder::create(['user_id' => $user->id, 'name' => 'My documents']);
        $otherFolder = Folder::create(['user_id' => $otherUser->id, 'name' => 'Private']);
        $file = FolderFile::create([
            'folder_id' => $folder->id,
            'user_id' => $user->id,
            'name' => 'recent.pdf',
            'type' => 'pdf',
        ]);
        FolderFile::create([
            'folder_id' => $otherFolder->id,
            'user_id' => $otherUser->id,
            'name' => 'other.pdf',
        ]);
        $todo = Todo::create([
            'user_id' => $user->id,
            'title' => 'Complete paperwork',
            'status' => 'pending',
        ]);
        Todo::create([
            'user_id' => $otherUser->id,
            'title' => 'Other user task',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($user)
            ->getJson('/api/v1/dashboard?task_per_page=5&folder_per_page=5')
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.stats.tasks.total', 1)
            ->assertJsonPath('data.stats.tasks.pending', 1)
            ->assertJsonPath('data.stats.files', 1)
            ->assertJsonPath('data.stats.folders', 1)
            ->assertJsonPath('data.tasks.data.0.id', $todo->id)
            ->assertJsonPath('data.folders.data.0.id', $folder->id)
            ->assertJsonPath('data.recent_files.0.id', $file->id)
            ->assertJsonPath('data.profile.id', $user->id)
            ->assertJsonPath('data.graph.datasets.0.key', 'todos');

        $this->assertSame(1, $response->json('data.tasks.pagination.total'));
        $this->assertSame(1, $response->json('data.folders.pagination.total'));
        $this->assertSame(
            array_column($response->json('data.activity'), 'date'),
            $response->json('data.graph.labels')
        );
        $this->assertSame(
            array_column($response->json('data.activity'), 'todos'),
            $response->json('data.graph.datasets.0.data')
        );
        $this->assertStringContainsString(
            "/api/v1/files/{$file->id}/view",
            $response->json('data.recent_files.0.viewUrl')
        );
    }

    public function test_dashboard_api_requires_authentication(): void
    {
        $this->getJson('/api/v1/dashboard')->assertUnauthorized();
    }

    public function test_dashboard_activity_is_filtered_to_the_authenticated_users_records(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $otherUser = User::factory()->create(['role' => 'user']);
        $folder = Folder::create(['user_id' => $user->id, 'name' => 'My folder']);
        $otherFolder = Folder::create(['user_id' => $otherUser->id, 'name' => 'Other folder']);
        FolderFile::create([
            'folder_id' => $folder->id,
            'user_id' => $user->id,
            'name' => 'mine.pdf',
        ]);
        FolderFile::create([
            'folder_id' => $otherFolder->id,
            'user_id' => $otherUser->id,
            'name' => 'other.pdf',
        ]);
        Todo::create(['user_id' => $user->id, 'title' => 'My task', 'status' => 'pending']);
        Todo::create(['user_id' => $otherUser->id, 'title' => 'Other task', 'status' => 'pending']);

        $response = $this->actingAs($user)
            ->getJson("/api/v1/dashboard?period=alltime&user_id={$otherUser->id}")
            ->assertOk()
            ->assertJsonPath('data.stats.tasks.total', 1)
            ->assertJsonPath('data.stats.files', 1)
            ->assertJsonPath('data.stats.folders', 1)
            ->assertJsonPath('data.activity.0.todos', 1)
            ->assertJsonPath('data.activity.0.folders', 1)
            ->assertJsonPath('data.activity.0.files', 1);

        $this->assertSame(1, collect($response->json('data.activity'))->sum('todos'));
        $this->assertSame(1, collect($response->json('data.activity'))->sum('folders'));
        $this->assertSame(1, collect($response->json('data.activity'))->sum('files'));
    }
}
