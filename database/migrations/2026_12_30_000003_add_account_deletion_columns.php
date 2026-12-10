<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public $withinTransaction = false;

    public function up(): void
    {
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (!Schema::hasColumn('users', 'deleted_at')) {
                    $table->timestamp('deleted_at')->nullable()->after('is_blocked');
                }
                if (!Schema::hasColumn('users', 'permanent_delete_at')) {
                    $table->timestamp('permanent_delete_at')->nullable()->after('deleted_at');
                }
            });
        }

        if (Schema::hasTable('campus_students')) {
            Schema::table('campus_students', function (Blueprint $table) {
                if (!Schema::hasColumn('campus_students', 'deleted_at')) {
                    $table->timestamp('deleted_at')->nullable()->after('status');
                }
                if (!Schema::hasColumn('campus_students', 'permanent_delete_at')) {
                    $table->timestamp('permanent_delete_at')->nullable()->after('deleted_at');
                }
            });
        }
    }

    public function down(): void
    {
        // Preserve columns on rollback
    }
};
