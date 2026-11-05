<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('todo_histories', function (Blueprint $table) {
            $table->string('from_user_name')->nullable();
            $table->string('to_user_name')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('todo_histories', function (Blueprint $table) {
            $table->dropColumn(['from_user_name', 'to_user_name']);
        });
    }
};
