<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TodoUser extends Model
{
    protected $table = 'todo_user';
    
    protected $fillable = [
        'todo_id',
        'user_id',
        'status',
        'completed',
    ];

}
