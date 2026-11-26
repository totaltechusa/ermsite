<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('chat_conversation_user', function (Blueprint $table) {
            $table->timestamp('hidden_at')->nullable();
            $table->index(
                ['user_id', 'hidden_at', 'conversation_id'],
                'chat_conversation_user_visibility_index'
            );
        });
    }

    public function down(): void
    {
        Schema::table('chat_conversation_user', function (Blueprint $table) {
            $table->dropIndex('chat_conversation_user_visibility_index');
            $table->dropColumn('hidden_at');
        });
    }
};
