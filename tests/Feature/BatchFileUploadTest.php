<?php

namespace Tests\Feature;

use App\Models\Folder;
use App\Models\FolderFile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BatchFileUploadTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_uploads_ten_documents_images_and_videos_in_one_request(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $folder = Folder::create(['user_id' => $user->id, 'name' => 'Documents']);
        $files = [];
        $names = [];
        foreach (range(1, 10) as $index) {
            $files[] = UploadedFile::fake()->create("agreement-{$index}.pdf", 10, 'application/pdf');
            $files[] = UploadedFile::fake()->create("photo-{$index}.png", 10, 'image/png');
            $files[] = UploadedFile::fake()->create("intro-{$index}.mp4", 10, 'video/mp4');
            $names[] = "agreement-{$index}.pdf";
            $names[] = "photo-{$index}.png";
            $names[] = "intro-{$index}.mp4";
        }

        $response = $this->actingAs($user)->post('/api/files/batch', [
            'folder_id' => $folder->id,
            'user_id' => $user->id,
            'file_count' => count($files),
            'files' => $files,
            'names' => $names,
        ]);

        $response->assertCreated()->assertJsonCount(30, 'data');
        $this->assertDatabaseCount('folder_files', 30);
        $this->assertSame(10, FolderFile::where('type', 'pdf')->count());
        $this->assertSame(10, FolderFile::where('type', 'photo')->count());
        $this->assertSame(10, FolderFile::where('type', 'video')->count());
        $this->assertSame(30, $user->fresh()->total_files);
    }

    public function test_it_accepts_common_cad_and_engineering_design_formats(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $folder = Folder::create(['user_id' => $user->id, 'name' => 'Engineering']);
        $extensions = [
            'sldprt', 'sldasm', 'slddrw', 'dwg', 'dxf', 'step', 'stp', 'iges', 'igs', 'stl',
            '3mf', 'obj', '3ds', 'fbx', 'ipt', 'iam', 'idw', 'ipn', 'x_t', 'x_b',
            'sat', 'sab', '3dm', 'skp', 'jt', 'bip', 'ksp', 'ai', 'psd', 'psb',
        ];

        foreach (array_chunk($extensions, 10) as $batch) {
            $files = array_map(
                fn (string $extension) => UploadedFile::fake()->create("design.{$extension}", 10, 'application/octet-stream'),
                $batch,
            );
            $names = array_map(fn (string $extension) => "design.{$extension}", $batch);

            $this->actingAs($user)->post('/api/v1/files/batch', [
                'folder_id' => $folder->id,
                'user_id' => $user->id,
                'file_count' => count($files),
                'files' => $files,
                'names' => $names,
            ])->assertCreated();
        }

        $this->assertDatabaseCount('folder_files', count($extensions));
        $this->assertSame(count($extensions), $user->fresh()->total_files);
    }

    public function test_it_rejects_more_than_ten_images_in_a_batch(): void
    {
        $user = User::factory()->create();
        $folder = Folder::create(['user_id' => $user->id, 'name' => 'Documents']);
        $images = array_map(
            fn () => UploadedFile::fake()->create('photo.png', 1, 'image/png'),
            range(1, 11),
        );

        $response = $this->actingAs($user)->postJson('/api/files/batch', [
            'folder_id' => $folder->id,
            'user_id' => $user->id,
            'file_count' => count($images),
            'files' => $images,
            'names' => array_fill(0, count($images), 'photo.png'),
        ]);

        $response->assertUnprocessable()
            ->assertJsonPath('message', 'You can upload a maximum of 10 images in one request.');
        $this->assertDatabaseCount('folder_files', 0);
    }

    public function test_it_rejects_a_file_larger_than_fifty_megabytes(): void
    {
        $user = User::factory()->create();
        $folder = Folder::create(['user_id' => $user->id, 'name' => 'Documents']);

        $response = $this->actingAs($user)->postJson('/api/files/batch', [
            'folder_id' => $folder->id,
            'user_id' => $user->id,
            'file_count' => 1,
            'files' => [UploadedFile::fake()->create('large.pdf', 51201, 'application/pdf')],
            'names' => ['large.pdf'],
        ]);

        $response->assertUnprocessable()->assertJsonValidationErrors('files.0');
        $this->assertDatabaseCount('folder_files', 0);
    }

    public function test_it_does_not_report_success_when_the_server_receives_only_part_of_the_batch(): void
    {
        $user = User::factory()->create();
        $folder = Folder::create(['user_id' => $user->id, 'name' => 'Documents']);

        $response = $this->actingAs($user)->postJson('/api/files/batch', [
            'folder_id' => $folder->id,
            'user_id' => $user->id,
            'file_count' => 2,
            'files' => [UploadedFile::fake()->create('agreement.pdf', 10, 'application/pdf')],
            'names' => ['agreement.pdf', 'missing.pdf'],
        ]);

        $response->assertUnprocessable()
            ->assertJsonPath('message', 'The server did not receive all selected files. Configure PHP to accept at least 30 files per request and ensure the request size limit supports the selected files.');
        $this->assertDatabaseCount('folder_files', 0);
    }
}
