<?php

namespace Tests\Feature;

use App\Models\TodoAttachment;
use App\Models\Todo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TodoAttachmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_task_creation_stores_private_attachments_and_returns_download_metadata(): void
    {
        Storage::fake('local');
        $user = User::factory()->create(['role' => 'user']);

        $response = $this->actingAs($user)->post('/api/v1/todos', [
            'title' => 'Review the application',
            'attachments' => [
                UploadedFile::fake()->createWithContent('supporting-note.txt', 'private task attachment'),
            ],
        ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.attachments.0.name', 'supporting-note.txt')
            ->assertJsonPath('data.attachments.0.mime_type', 'text/plain');

        $attachment = TodoAttachment::firstOrFail();
        Storage::disk('local')->assertExists($attachment->path);

        $this->actingAs($user)
            ->get($response->json('data.attachments.0.url'))
            ->assertOk();

        $this->actingAs($user)
            ->getJson('/api/v1/todos')
            ->assertOk()
            ->assertJsonPath('data.0.attachments.0.id', $attachment->id);
    }

    public function test_task_update_adds_files_and_removes_selected_files(): void
    {
        Storage::fake('local');
        $user = User::factory()->create(['role' => 'user']);
        $created = $this->actingAs($user)->post('/api/v1/todos', [
            'title' => 'Prepare meeting',
            'attachments' => [UploadedFile::fake()->createWithContent('old.txt', 'old file')],
        ], ['Accept' => 'application/json'])->assertCreated();
        $oldAttachment = TodoAttachment::firstOrFail();

        $this->actingAs($user)->post(
            "/api/v1/todos/{$created->json('data.id')}",
            [
                '_method' => 'PUT',
                'remove_attachment_ids' => [$oldAttachment->id],
                'attachments' => [UploadedFile::fake()->createWithContent('new.txt', 'new file')],
            ],
            ['Accept' => 'application/json']
        )->assertOk()
            ->assertJsonCount(1, 'data.attachments')
            ->assertJsonPath('data.attachments.0.name', 'new.txt');

        $this->assertDatabaseMissing('todo_attachments', ['id' => $oldAttachment->id]);
        $this->assertSame(1, TodoAttachment::count());
        Storage::disk('local')->assertMissing($oldAttachment->path);
        Storage::disk('local')->assertExists(TodoAttachment::firstOrFail()->path);
    }

    public function test_task_attachment_can_be_deleted_with_its_own_api_endpoint(): void
    {
        Storage::fake('local');
        $user = User::factory()->create(['role' => 'user']);
        $created = $this->actingAs($user)->post('/api/v1/todos', [
            'title' => 'Remove one file',
            'attachments' => [UploadedFile::fake()->createWithContent('remove-me.txt', 'file contents')],
        ], ['Accept' => 'application/json'])->assertCreated();
        $attachment = TodoAttachment::firstOrFail();

        $this->actingAs($user)
            ->deleteJson("/api/v1/todos/{$created->json('data.id')}/attachments/{$attachment->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $created->json('data.id'))
            ->assertJsonCount(0, 'data.attachments');

        $this->assertDatabaseMissing('todo_attachments', ['id' => $attachment->id]);
        Storage::disk('local')->assertMissing($attachment->path);
    }

    public function test_task_attachment_download_and_removal_are_scoped_to_task_access(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create(['role' => 'user']);
        $outsider = User::factory()->create(['role' => 'user']);
        $created = $this->actingAs($owner)->post('/api/v1/todos', [
            'title' => 'Private task',
            'attachments' => [UploadedFile::fake()->createWithContent('private.txt', 'secret')],
        ], ['Accept' => 'application/json'])->assertCreated();
        $attachment = TodoAttachment::firstOrFail();

        $this->actingAs($outsider)
            ->get($created->json('data.attachments.0.url'))
            ->assertForbidden();

        $this->actingAs($outsider)->post(
            "/api/v1/todos/{$created->json('data.id')}",
            [
                '_method' => 'PUT',
                'remove_attachment_ids' => [$attachment->id],
            ],
            ['Accept' => 'application/json']
        )->assertForbidden();

        $this->actingAs($outsider)
            ->deleteJson("/api/v1/todos/{$created->json('data.id')}/attachments/{$attachment->id}")
            ->assertForbidden();

        Storage::disk('local')->assertExists($attachment->path);
    }

    public function test_assigned_users_can_manage_attachments_on_shared_tasks_but_not_edit_task_fields(): void
    {
        Storage::fake('local');
        $assignedUser = User::factory()->create(['role' => 'user']);
        $otherAssignee = User::factory()->create(['role' => 'user']);
        $todo = Todo::create([
            'title' => 'Shared task',
            'status' => 'pending',
            'completed' => false,
        ]);
        $todo->users()->attach([
            $assignedUser->id => ['status' => 'pending', 'completed' => false],
            $otherAssignee->id => ['status' => 'pending', 'completed' => false],
        ]);
        $path = 'todos/'.$todo->id.'/shared.txt';
        Storage::disk('local')->put($path, 'shared attachment');
        $attachment = $todo->attachments()->create([
            'original_name' => 'shared.txt',
            'path' => $path,
            'mime_type' => 'text/plain',
            'size' => strlen('shared attachment'),
        ]);

        $this->actingAs($assignedUser)->post(
            "/api/v1/todos/{$todo->id}",
            [
                '_method' => 'PUT',
                'remove_attachment_ids' => [$attachment->id],
            ],
            ['Accept' => 'application/json']
        )->assertOk()->assertJsonCount(0, 'data.attachments');

        $this->actingAs($assignedUser)->post(
            "/api/v1/todos/{$todo->id}",
            [
                '_method' => 'PUT',
                'title' => 'Changed shared task',
            ],
            ['Accept' => 'application/json']
        )->assertForbidden();

        $this->assertDatabaseHas('todos', ['id' => $todo->id, 'title' => 'Shared task']);
        $this->assertDatabaseMissing('todo_attachments', ['id' => $attachment->id]);
    }

    public function test_task_attachments_validate_count_and_file_size(): void
    {
        Storage::fake('local');
        $user = User::factory()->create(['role' => 'user']);
        $tooManyFiles = array_map(
            fn ($index) => UploadedFile::fake()->createWithContent("file-{$index}.txt", 'content'),
            range(1, 11)
        );

        $this->actingAs($user)->post('/api/v1/todos', [
            'title' => 'Too many files',
            'attachments' => $tooManyFiles,
        ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('attachments');

        $this->actingAs($user)->post('/api/v1/todos', [
            'title' => 'File too large',
            'attachments' => [UploadedFile::fake()->create('large.txt', 10241)],
        ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('attachments.0');
    }
}
