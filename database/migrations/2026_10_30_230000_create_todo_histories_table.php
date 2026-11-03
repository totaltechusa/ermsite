<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('todo_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('todo_id')->constrained('todos')->cascadeOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('actor_name');
            $table->foreignId('affected_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('affected_user_name')->nullable();
            $table->string('event_type');
            $table->string('from_value')->nullable();
            $table->string('to_value')->nullable();
            $table->timestamps();

            $table->index(['todo_id', 'created_at']);
            $table->index(['affected_user_id', 'todo_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('todo_histories');
    }
};
