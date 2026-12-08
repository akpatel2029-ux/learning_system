<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Create technical_reports if not exists
        if (!Schema::hasTable('technical_reports')) {
            Schema::create('technical_reports', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id');
                $table->string('title');
                $table->text('description');
                $table->string('screenshot_path')->nullable();
                $table->string('page_url')->nullable();
                $table->string('browser')->nullable();
                $table->string('device_type')->nullable();
                $table->string('status', 30)->default('pending');
                $table->string('priority', 20)->default('medium');
                $table->text('admin_notes')->nullable();
                $table->unsignedBigInteger('assigned_to')->nullable();
                $table->timestamp('started_at')->nullable();
                $table->timestamp('solved_at')->nullable();
                $table->timestamps();
                $table->index(['status']);
                $table->index(['user_id']);
            });
        }

        // Create technical_report_updates if not exists
        if (!Schema::hasTable('technical_report_updates')) {
            Schema::create('technical_report_updates', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('report_id');
                $table->string('old_status', 30)->nullable();
                $table->string('new_status', 30);
                $table->text('note')->nullable();
                $table->unsignedBigInteger('changed_by')->nullable();
                $table->timestamps();
                $table->index(['report_id']);
            });
        }

        // Add missing columns if table exists but columns are missing
        Schema::table('technical_reports', function (Blueprint $table) {
            if (!Schema::hasColumn('technical_reports', 'admin_notes')) {
                $table->text('admin_notes')->nullable()->after('priority');
            }
            if (!Schema::hasColumn('technical_reports', 'assigned_to')) {
                $table->unsignedBigInteger('assigned_to')->nullable()->after('admin_notes');
            }
            if (!Schema::hasColumn('technical_reports', 'started_at')) {
                $table->timestamp('started_at')->nullable()->after('assigned_to');
            }
            if (!Schema::hasColumn('technical_reports', 'solved_at')) {
                $table->timestamp('solved_at')->nullable()->after('started_at');
            }
            if (!Schema::hasColumn('technical_reports', 'screenshot_path')) {
                $table->string('screenshot_path')->nullable()->after('description');
            }
            if (!Schema::hasColumn('technical_reports', 'page_url')) {
                $table->string('page_url')->nullable()->after('screenshot_path');
            }
            if (!Schema::hasColumn('technical_reports', 'browser')) {
                $table->string('browser')->nullable()->after('page_url');
            }
            if (!Schema::hasColumn('technical_reports', 'device_type')) {
                $table->string('device_type')->nullable()->after('browser');
            }
        });
    }

    public function down(): void {}
};
