<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('todo_histories', function (Blueprint $table) {
            $table->unsignedBigInteger('cycle_id')->nullable()->index();
        });

        $activeCycles = [];
        DB::table('todo_histories')->orderBy('id')->chunkById(500, function ($entries) use (&$activeCycles): void {
            foreach ($entries as $entry) {
                if ($entry->affected_user_id === null) {
                    continue;
                }

                $key = $entry->todo_id . ':' . $entry->affected_user_id;
                if ($entry->event_type === 'assigned') {
                    $activeCycles[$key] = $entry->id;
                }

                $cycleId = $activeCycles[$key] ?? null;
                if ($cycleId !== null) {
                    DB::table('todo_histories')->where('id', $entry->id)->update(['cycle_id' => $cycleId]);
                }

                if ($entry->event_type === 'unassigned') {
                    unset($activeCycles[$key]);
                }
            }
        });
    }

    public function down(): void
    {
        Schema::table('todo_histories', function (Blueprint $table) {
            $table->dropIndex(['cycle_id']);
            $table->dropColumn('cycle_id');
        });
    }
};
