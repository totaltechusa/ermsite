<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$abc = App\Models\User::where('name', 'like', '%abc%')->first();
echo "User: {$abc->id} - {$abc->name}\n";
foreach (\App\Models\Folder::where('user_id', $abc->id)->get() as $f) {
    echo "Folder: {$f->id} - {$f->name}\n";
    foreach (\App\Models\FolderFile::where('folder_id', $f->id)->get() as $file) {
        echo "   File ID {$file->id}: name='{$file->name}' | sub_folder='{$file->sub_folder}' | type='{$file->type}' | url='{$file->url}'\n";
    }
}

