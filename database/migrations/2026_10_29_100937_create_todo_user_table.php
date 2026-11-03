<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('todo_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('todo_id')->constrained('todos')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['todo_id', 'user_id']);
            $table->index(['user_id', 'todo_id']);
        });

        // Migrate existing todos assignments to the pivot table
        $todos = \Illuminate\Support\Facades\DB::table('todos')->whereNotNull('user_id')->get();
        foreach ($todos as $todo) {
            \Illuminate\Support\Facades\DB::table('todo_user')->updateOrInsert(
                ['todo_id' => $todo->id, 'user_id' => $todo->user_id],
                ['created_at' => now(), 'updated_at' => now()]
            );
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('todo_user');
    }
};
