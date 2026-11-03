<?php

namespace Tests\Feature;

use App\Models\Folder;
use App\Models\FolderFile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FolderSubfolderApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_subfolder_api_creates_lists_renames_and_deletes_subfolders(): void
    {
        $user = User::factory()->create();
        $folder = Folder::create(['user_id' => $user->id, 'name' => 'Documents']);
        $token = $user->createToken('test')->plainTextToken;
        $endpoint = "/api/v1/folders/{$folder->id}/subfolders";

        $created = $this->withToken($token)
            ->postJson($endpoint, ['name' => 'Certificates'])
            ->assertCreated()
            ->assertJsonPath('data.folder_id', $folder->id)
            ->assertJsonPath('data.name', 'Certificates')
            ->assertJsonPath('data.file_count', 0);
        $subfolderId = $created->json('data.id');

        $this->withToken($token)
            ->getJson($endpoint)
            ->assertOk()
            ->assertJsonPath('pagination.total', 1)
            ->assertJsonPath('data.0.name', 'Certificates');

        $file = FolderFile::create([
            'folder_id' => $folder->id,
            'user_id' => $user->id,
            'name' => 'certificate.pdf',
            'sub_folder' => 'Certificates',
        ]);

        $this->withToken($token)
            ->putJson("/api/v1/subfolders/{$subfolderId}", ['name' => 'Awards'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Awards')
            ->assertJsonPath('data.file_count', 1);
        $this->assertDatabaseHas('folder_files', [
            'id' => $file->id,
            'sub_folder' => 'Awards',
        ]);

        $this->withToken($token)
            ->deleteJson("/api/v1/subfolders/{$subfolderId}")
            ->assertStatus(409)
            ->assertJsonPath('status', 'error');

        $file->delete();
        $this->withToken($token)
            ->deleteJson("/api/v1/subfolders/{$subfolderId}")
            ->assertOk()
            ->assertJsonPath('status', 'success');
        $this->assertDatabaseMissing('folder_subfolders', ['id' => $subfolderId]);
    }

    public function test_folder_files_view_serves_browser_previewable_files_and_explains_unsupported_types(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $folder = Folder::create(['user_id' => $user->id, 'name' => 'Documents']);
        Storage::disk('public')->put('uploads/sample.pdf', '%PDF-1.4 sample content');
        $pdf = FolderFile::create([
            'folder_id' => $folder->id,
            'user_id' => $user->id,
            'name' => 'sample.pdf',
            'file_path' => 'uploads/sample.pdf',
        ]);

        $response = $this->get("/files/{$pdf->id}/view")
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $this->assertSame(
            '%PDF-1.4 sample content',
            file_get_contents($response->baseResponse->getFile()->getPathname())
        );

        Storage::disk('public')->put('uploads/sample.docx', 'document bytes');
        $docx = FolderFile::create([
            'folder_id' => $folder->id,
            'user_id' => $user->id,
            'name' => 'sample.docx',
            'file_path' => 'uploads/sample.docx',
        ]);

        $this->get("/files/{$docx->id}/view")
            ->assertOk()
            ->assertSee('Preview unavailable')
            ->assertSee("/files/{$docx->id}/download");
    }

    public function test_batch_file_upload_registers_its_subfolder(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $folder = Folder::create(['user_id' => $user->id, 'name' => 'Documents']);
        $token = $user->createToken('test')->plainTextToken;

        $this->withToken($token)
            ->post('/api/v1/files/batch', [
                'folder_id' => $folder->id,
                'user_id' => $user->id,
                'file_count' => 1,
                'files' => [UploadedFile::fake()->createWithContent('contract.pdf', 'pdf content')],
                'names' => ['contract.pdf'],
                'sub_folder' => 'Contracts',
            ])
            ->assertCreated()
            ->assertJsonPath('data.0.sub_folder', 'Contracts');

        $this->assertDatabaseHas('folder_subfolders', [
            'folder_id' => $folder->id,
            'name' => 'Contracts',
        ]);
    }
}
