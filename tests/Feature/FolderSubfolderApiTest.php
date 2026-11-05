<?php

namespace Tests\Feature;

use App\Models\Folder;
use App\Models\FolderFile;
use App\Models\FolderSubfolder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FolderSubfolderApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_folder_and_subfolder_file_apis_only_return_files_in_the_requested_scope(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $otherUser = User::factory()->create(['role' => 'user']);
        $admin = User::factory()->create(['role' => 'admin']);
        $folder = Folder::create(['user_id' => $user->id, 'name' => 'Documents']);
        $otherFolder = Folder::create(['user_id' => $otherUser->id, 'name' => 'Private']);
        $subfolder = FolderSubfolder::create(['folder_id' => $folder->id, 'name' => 'Policies']);
        $otherSubfolder = FolderSubfolder::create(['folder_id' => $otherFolder->id, 'name' => 'Private policies']);
        $requestedFile = FolderFile::create([
            'folder_id' => $folder->id,
            'user_id' => $user->id,
            'name' => 'policy.pdf',
            'sub_folder' => 'Policies',
        ]);
        FolderFile::create([
            'folder_id' => $folder->id,
            'user_id' => $user->id,
            'name' => 'other.pdf',
            'sub_folder' => 'Other',
        ]);
        FolderFile::create([
            'folder_id' => $otherFolder->id,
            'user_id' => $otherUser->id,
            'name' => 'private.pdf',
            'sub_folder' => 'Private policies',
        ]);

        $folderFilesResponse = $this->actingAs($user)
            ->getJson("/api/v1/me/folders/{$folder->id}/files")
            ->assertOk()
            ->assertJsonPath('pagination.total', 2);
        $folderFilesResponse->assertJsonFragment([
            'id' => $requestedFile->id,
            'subfolder_id' => $subfolder->id,
        ]);
        $this->actingAs($user)
            ->getJson("/api/v1/me/folders/{$folder->id}/subfolders/{$subfolder->id}/files")
            ->assertOk()
            ->assertJsonPath('pagination.total', 1)
            ->assertJsonPath('data.0.id', $requestedFile->id);
        $this->actingAs($user)
            ->getJson("/api/v1/me/folders/{$folder->id}/subfolders/{$otherSubfolder->id}/files")
            ->assertNotFound();

        $this->actingAs($admin)
            ->getJson("/api/v1/admin/users/{$user->id}/folders/{$folder->id}/subfolders/{$subfolder->id}/files")
            ->assertOk()
            ->assertJsonPath('pagination.total', 1)
            ->assertJsonPath('data.0.subfolder_id', $subfolder->id);
        $this->actingAs($user)
            ->getJson("/api/v1/admin/users/{$otherUser->id}/folders/{$otherFolder->id}/subfolders/{$otherSubfolder->id}/files")
            ->assertForbidden();
    }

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

    public function test_folder_listing_only_returns_subfolders_for_the_requested_folder(): void
    {
        $user = User::factory()->create();
        $firstFolder = Folder::create(['user_id' => $user->id, 'name' => 'First']);
        $secondFolder = Folder::create(['user_id' => $user->id, 'name' => 'Second']);
        FolderSubfolder::create(['folder_id' => $firstFolder->id, 'name' => 'First subfolder']);
        FolderSubfolder::create(['folder_id' => $secondFolder->id, 'name' => 'Second subfolder']);

        $this->actingAs($user)
            ->getJson("/api/v1/me/folders-files?folder_id={$secondFolder->id}")
            ->assertOk()
            ->assertJsonPath('subFolders', ['Second subfolder']);

        $this->actingAs($user)
            ->getJson('/api/v1/me/folders-files')
            ->assertOk()
            ->assertJsonPath('subFolders', []);
    }

    public function test_global_folder_search_returns_matching_folders_subfolders_and_files(): void
    {
        $user = User::factory()->create();
        $folder = Folder::create(['user_id' => $user->id, 'name' => 'Archive']);
        $otherFolder = Folder::create(['user_id' => $user->id, 'name' => 'Other']);
        FolderSubfolder::create(['folder_id' => $folder->id, 'name' => 'Needle Subfolder']);
        FolderSubfolder::create(['folder_id' => $otherFolder->id, 'name' => 'Empty Needle']);
        $file = FolderFile::create([
            'folder_id' => $folder->id,
            'user_id' => $user->id,
            'name' => 'Needle Report.pdf',
            'sub_folder' => 'Needle Subfolder',
        ]);

        $this->actingAs($user)
            ->getJson('/api/v1/me/folders-files?folder_search=Needle')
            ->assertOk()
            ->assertJsonPath('folders.0.id', $folder->id)
            ->assertJsonPath('matchingFiles.0.id', $file->id)
            ->assertJsonPath('matchingFiles.0.folderName', 'Archive')
            ->assertJsonCount(2, 'matchingSubfolders');
    }

    public function test_search_inside_a_folder_only_returns_that_folders_files_and_subfolders(): void
    {
        $user = User::factory()->create();
        $folder = Folder::create(['user_id' => $user->id, 'name' => 'Current']);
        $otherFolder = Folder::create(['user_id' => $user->id, 'name' => 'Other']);
        FolderSubfolder::create(['folder_id' => $folder->id, 'name' => 'Current Subfolder']);
        FolderSubfolder::create(['folder_id' => $otherFolder->id, 'name' => 'Current Elsewhere']);
        $currentFile = FolderFile::create([
            'folder_id' => $folder->id,
            'user_id' => $user->id,
            'name' => 'Needle current.pdf',
        ]);
        FolderFile::create([
            'folder_id' => $otherFolder->id,
            'user_id' => $user->id,
            'name' => 'Needle other.pdf',
        ]);

        $this->actingAs($user)
            ->getJson("/api/v1/me/folders-files?folder_id={$folder->id}&search=Needle")
            ->assertOk()
            ->assertJsonPath('filesPagination.total', 1)
            ->assertJsonPath('filesMap.0.0.id', $currentFile->id)
            ->assertJsonPath('subFolders', ['Current Subfolder']);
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

        $response = $this->actingAs($user)->get("/files/{$pdf->id}/view")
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

        $this->actingAs($user)->get("/files/{$docx->id}/view")
            ->assertOk()
            ->assertSee('Preview unavailable')
            ->assertSee("/files/{$docx->id}/download");

        $this->actingAs($user)->get("/api/v1/files/{$docx->id}/view")
            ->assertOk()
            ->assertSee("/api/v1/files/{$docx->id}/download");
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
