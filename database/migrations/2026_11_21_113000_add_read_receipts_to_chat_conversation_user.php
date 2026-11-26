<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('chat_conversation_user', function (Blueprint $table) {
            $table->unsignedBigInteger('last_read_message_id')->nullable();
            $table->timestamp('last_read_at')->nullable();
        });

        DB::table('chat_conversation_user')->update([
            'last_read_message_id' => DB::table('chat_messages')
                ->select('id')
                ->whereColumn('chat_messages.conversation_id', 'chat_conversation_user.conversation_id')
                ->orderByDesc('id')
                ->limit(1),
            'last_read_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::table('chat_conversation_user', function (Blueprint $table) {
            $table->dropColumn(['last_read_message_id', 'last_read_at']);
        });
    }
};
