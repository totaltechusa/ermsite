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
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('user')->after('email')->index();
            $table->string('status')->default('active')->after('role')->index(); // 'active' or 'inactive'
            $table->string('first_name')->nullable()->after('status');
            $table->string('last_name')->nullable()->after('first_name');
            $table->string('phone')->nullable()->after('last_name')->index();
            $table->string('dob')->nullable()->after('phone');
            $table->string('address')->nullable()->after('dob');
            $table->string('city')->nullable()->after('address')->index();
            $table->string('country')->nullable()->after('city');
            $table->integer('family_members')->default(1)->after('country');
            $table->string('nationality')->nullable()->after('family_members');
            $table->string('insurance')->nullable()->after('nationality');
            $table->string('marital_status')->nullable()->after('insurance');
            $table->string('desired_job')->nullable()->after('marital_status');
            $table->text('notes')->nullable()->after('desired_job');
            $table->string('service')->default('Job Search')->after('notes')->index();
            $table->string('consultant')->nullable()->after('service');
            $table->integer('total_files')->default(0)->after('consultant');
            $table->integer('files_modified')->default(0)->after('total_files');
            $table->string('password')->nullable()->change();

            // Indexes for fast searching, filtering, and sorting
            $table->index('name');
            $table->index(['first_name', 'last_name']);
            $table->index(['role', 'status']);
            $table->index(['status', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'role',
                'status',
                'first_name',
                'last_name',
                'phone',
                'dob',
                'address',
                'city',
                'country',
                'family_members',
                'nationality',
                'insurance',
                'marital_status',
                'desired_job',
                'notes',
                'service',
                'consultant',
                'total_files',
                'files_modified',
            ]);
        });
    }
};
