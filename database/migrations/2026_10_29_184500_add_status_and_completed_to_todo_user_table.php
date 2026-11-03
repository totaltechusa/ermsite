<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('todo_user', function (Blueprint $table) {
            $table->string('status')->default('pending')->after('user_id');
            $table->boolean('completed')->default(false)->after('status');
        });

        // Initialize existing rows with their todo's status
        $todos = DB::table('todos')->get();
        foreach ($todos as $todo) {
            $effectiveStatus = strtolower($todo->status ?: ($todo->completed ? 'completed' : 'pending'));
            if ($effectiveStatus === 'inprogress') $effectiveStatus = 'in_progress';
            DB::table('todo_user')->where('todo_id', $todo->id)->update([
                'status'    => $effectiveStatus,
                'completed' => ($effectiveStatus === 'completed'),
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('todo_user', function (Blueprint $table) {
            $table->dropColumn(['status', 'completed']);
        });
    }
};

