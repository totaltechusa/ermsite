<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FolderFile extends Model
{
    use HasFactory;

    protected $fillable = [
        'folder_id',
        'user_id',
        'name',
        'sub_folder',
        'uploaded_by',
        'type',
        'size',
        'file_path',
        'url',
        'uploaded_at',
        'start_date',
        'end_date',
        'cancellation_date',
        'admin_note',
        'data',
    ];

    protected $casts = [
        'data' => 'array',
    ];

    public function folder(): BelongsTo
    {
        return $this->belongsTo(Folder::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

