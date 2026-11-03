<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('folder_subfolders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('folder_id')->constrained()->cascadeOnDelete();
            $table->string('name', 30);
            $table->timestamps();
            $table->unique(['folder_id', 'name']);
        });

        DB::table('folder_files')
            ->select(['folder_id', 'sub_folder'])
            ->whereNotNull('sub_folder')
            ->where('sub_folder', '!=', '')
            ->distinct()
            ->orderBy('folder_id')
            ->orderBy('sub_folder')
            ->chunk(500, function ($legacySubfolders) {
                $now = now();
                $rows = $legacySubfolders->map(fn ($subfolder) => [
                    'folder_id' => $subfolder->folder_id,
                    'name' => $subfolder->sub_folder,
                    'created_at' => $now,
                    'updated_at' => $now,
                ])->all();

                if ($rows) {
                    DB::table('folder_subfolders')->insertOrIgnore($rows);
                }
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('folder_subfolders');
    }
};
