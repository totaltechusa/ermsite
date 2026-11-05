<?php

namespace Tests\Feature;

use App\Models\Folder;
use App\Models\FolderFile;
use App\Models\FolderSubfolder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GlobalSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_user_search_returns_matching_folder_file_and_empty_subfolder_details(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['name' => 'Client User', 'role' => 'user']);
        $folder = Folder::create(['user_id' => $user->id, 'name' => 'Needle Folder']);
        FolderSubfolder::create(['folder_id' => $folder->id, 'name' => 'Needle Empty Subfolder']);
        FolderFile::create([
            'folder_id' => $folder->id,
            'user_id' => $user->id,
            'name' => 'Needle Document.pdf',
            'sub_folder' => 'Documents',
            'type' => 'pdf',
        ]);

        $this->actingAs($admin)
            ->getJson('/api/v1/users?search=Needle')
            ->assertOk()
            ->assertJsonPath('data.0.id', $user->id)
            ->assertJsonPath('data.0.folders.0.name', 'Needle Folder')
            ->assertJsonPath('data.0.files.0.name', 'Needle Document.pdf')
            ->assertJsonPath('data.0.files.0.folder_name', 'Needle Folder')
            ->assertJsonPath('data.0.subfolders.0.name', 'Needle Empty Subfolder');
    }

    public function test_global_user_search_matches_user_details_and_folder_file_records(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['name' => 'Unique Client', 'role' => 'user']);
        $folder = Folder::create(['user_id' => $user->id, 'name' => 'Records']);
        FolderFile::create([
            'folder_id' => $folder->id,
            'user_id' => $user->id,
            'name' => 'Supporting document.pdf',
            'sub_folder' => 'Case-Zebra',
        ]);

        $this->actingAs($admin)
            ->getJson('/api/v1/users?search=Unique Client')
            ->assertOk()
            ->assertJsonPath('data.0.id', $user->id);

        $this->actingAs($admin)
            ->getJson('/api/v1/users?search=Case-Zebra')
            ->assertOk()
            ->assertJsonPath('data.0.id', $user->id)
            ->assertJsonPath('data.0.files.0.sub_folder', 'Case-Zebra');
    }
}
