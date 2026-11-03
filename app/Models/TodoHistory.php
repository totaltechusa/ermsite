<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TodoHistory extends Model
{
    protected $fillable = [
        'todo_id',
        'actor_id',
        'actor_name',
        'affected_user_id',
        'affected_user_name',
        'event_type',
        'from_value',
        'to_value',
        'cycle_id',
    ];

    public function todo(): BelongsTo
    {
        return $this->belongsTo(Todo::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function affectedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'affected_user_id');
    }
}
