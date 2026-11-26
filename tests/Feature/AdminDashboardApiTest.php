<?php

namespace Tests\Feature;

use App\Models\Folder;
use App\Models\FolderFile;
use App\Models\Todo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AdminDashboardApiTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_admin_dashboard_api_filters_dashboard_data_by_preset_and_custom_dates(): void
    {
        Carbon::setTestNow('2026-11-05 12:00:00');
        $admin = User::factory()->create(['role' => 'admin']);
        $newUser = User::factory()->create(['role' => 'user']);
        $oldUser = User::factory()->create(['role' => 'user']);
        $admin->forceFill(['created_at' => '2026-10-01 10:00:00'])->saveQuietly();
        $newUser->forceFill(['created_at' => '2026-11-01 09:00:00'])->saveQuietly();
        $oldUser->forceFill(['created_at' => '2026-10-01 09:00:00'])->saveQuietly();
        $folder = Folder::create(['user_id' => $newUser->id, 'name' => 'Documents']);
        $recentFile = FolderFile::create([
            'folder_id' => $folder->id,
            'user_id' => $newUser->id,
            'name' => 'recent.pdf',
        ]);
        $recentFile->forceFill(['created_at' => '2026-11-03 15:00:00'])->saveQuietly();
        $oldFile = FolderFile::create([
            'folder_id' => $folder->id,
            'user_id' => $newUser->id,
            'name' => 'old.pdf',
        ]);
        $oldFile->forceFill(['created_at' => '2026-10-01 15:00:00'])->saveQuietly();
        $recentTodo = Todo::create([
            'user_id' => $newUser->id,
            'title' => 'Recent task',
        ]);
        $recentTodo->forceFill(['created_at' => '2026-11-03 15:00:00'])->saveQuietly();
        $oldTodo = Todo::create([
            'user_id' => $oldUser->id,
            'title' => 'Old task',
        ]);
        $oldTodo->forceFill(['created_at' => '2026-10-01 15:00:00'])->saveQuietly();

        $response = $this->actingAs($admin)
            ->getJson('/api/v1/admin/dashboard?period=7days')
            ->assertOk()
            ->assertJsonPath('data.filters.period', '7days')
            ->assertJsonPath('data.stats.newUsers', 1)
            ->assertJsonPath('data.stats.files', 1)
            ->assertJsonPath('data.stats.folders', 1)
            ->assertJsonPath('data.stats.todos', 1)
            ->assertJsonPath('data.graph.datasets.0.key', 'users')
            ->assertJsonPath('data.recent_users.0.id', $newUser->id)
            ->assertJsonPath('data.recent_uploads.0.id', $recentFile->id)
            ->assertJsonPath('data.recent_todos.0.text', 'Recent task');
        $this->assertSame(1, collect($response->json('data.activity'))->sum('users'));
        $this->assertSame(1, collect($response->json('data.activity'))->sum('files'));
        $this->assertSame(1, collect($response->json('data.activity'))->sum('folders'));
        $this->assertSame(1, collect($response->json('data.activity'))->sum('todos'));
        $this->assertSame(
            array_column($response->json('data.activity'), 'date'),
            $response->json('data.graph.labels')
        );
        $this->assertSame(
            array_column($response->json('data.activity'), 'files'),
            $response->json('data.graph.datasets.3.data')
        );

        $customResponse = $this->actingAs($admin)
            ->getJson('/api/v1/admin/dashboard?period=custom&from_date=2026-10-01&to_date=2026-10-01')
            ->assertOk()
            ->assertJsonPath('data.filters.from_date', '2026-10-01')
            ->assertJsonPath('data.stats.newUsers', 2)
            ->assertJsonPath('data.stats.files', 1)
            ->assertJsonPath('data.stats.folders', 0)
            ->assertJsonPath('data.stats.todos', 1)
            ->assertJsonFragment(['id' => $oldUser->id]);
        $this->assertSame(2, collect($customResponse->json('data.activity'))->sum('users'));
        $this->assertSame(1, collect($customResponse->json('data.activity'))->sum('files'));
        $this->assertSame(0, collect($customResponse->json('data.activity'))->sum('folders'));
        $this->assertSame(1, collect($customResponse->json('data.activity'))->sum('todos'));
    }

    public function test_admin_dashboard_api_rejects_non_admin_users_and_invalid_date_ranges(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($user)
            ->getJson('/api/v1/admin/dashboard')
            ->assertForbidden();

        $this->actingAs($admin)
            ->getJson('/api/v1/admin/dashboard?period=custom&from_date=2026-11-05&to_date=2026-11-01')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('to_date');

        $this->actingAs($admin)
            ->getJson('/api/v1/admin/dashboard?period=custom&from_date=2026-11-05')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('to_date');
    }
}
