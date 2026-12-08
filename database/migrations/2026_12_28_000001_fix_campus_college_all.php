<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Log;

/**
 * Idempotent fix migration — safe to run on any environment.
 * Ensures every column required by the campus/college feature exists.
 * Never drops or modifies existing data.
 */
return new class extends Migration
{
    public function up(): void
    {
        // ── 1. college_admins ─────────────────────────────────────────────────
        if (!Schema::hasTable('college_admins')) {
            Schema::create('college_admins', function (Blueprint $table) {
                $table->id();
                $table->string('college_name');
                $table->string('email')->unique();
                $table->string('password');
                $table->string('phone')->nullable();
                $table->string('address')->nullable();
                $table->string('website')->nullable();
                $table->string('logo')->nullable();
                $table->string('contact_person')->nullable();
                $table->string('domain')->nullable();
                $table->string('status')->default('pending');
                $table->text('notes')->nullable();
                $table->rememberToken();
                $table->timestamps();
            });
            Log::info('[fix-migration] Created: college_admins');
        } else {
            // Add missing columns on existing table
            Schema::table('college_admins', function (Blueprint $table) {
                if (!Schema::hasColumn('college_admins', 'logo')) {
                    $table->string('logo')->nullable()->after('website');
                    Log::info('[fix-migration] Added: college_admins.logo');
                }
                if (!Schema::hasColumn('college_admins', 'notes')) {
                    $table->text('notes')->nullable();
                    Log::info('[fix-migration] Added: college_admins.notes');
                }
                if (!Schema::hasColumn('college_admins', 'domain')) {
                    $table->string('domain')->nullable();
                    Log::info('[fix-migration] Added: college_admins.domain');
                }
            });
        }

        // ── 2. campus_students ────────────────────────────────────────────────
        if (!Schema::hasTable('campus_students')) {
            Schema::create('campus_students', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('college_email')->unique();
                $table->string('password');
                $table->string('college_name')->nullable();
                $table->string('student_id')->nullable();
                $table->string('department')->nullable();
                $table->string('semester')->nullable();
                $table->string('phone')->nullable();
                $table->string('status')->default('pending');
                $table->text('rejection_reason')->nullable();
                $table->timestamp('approved_at')->nullable();
                $table->unsignedBigInteger('approved_by')->nullable();
                $table->string('otp')->nullable();
                $table->timestamp('otp_expires_at')->nullable();
                $table->boolean('email_verified')->default(false);
                $table->unsignedBigInteger('college_admin_id')->nullable();
                $table->rememberToken();
                $table->timestamps();
            });
            Log::info('[fix-migration] Created: campus_students');
        } else {
            Schema::table('campus_students', function (Blueprint $table) {
                if (!Schema::hasColumn('campus_students', 'college_admin_id')) {
                    $table->unsignedBigInteger('college_admin_id')->nullable()->after('email_verified');
                    Log::info('[fix-migration] Added: campus_students.college_admin_id');
                }
                if (!Schema::hasColumn('campus_students', 'email_verified')) {
                    $table->boolean('email_verified')->default(false)->after('otp_expires_at');
                    Log::info('[fix-migration] Added: campus_students.email_verified');
                }
                if (!Schema::hasColumn('campus_students', 'approved_by')) {
                    $table->unsignedBigInteger('approved_by')->nullable()->after('approved_at');
                    Log::info('[fix-migration] Added: campus_students.approved_by');
                }
                if (!Schema::hasColumn('campus_students', 'otp')) {
                    $table->string('otp')->nullable()->after('phone');
                    Log::info('[fix-migration] Added: campus_students.otp');
                }
                if (!Schema::hasColumn('campus_students', 'otp_expires_at')) {
                    $table->timestamp('otp_expires_at')->nullable()->after('otp');
                    Log::info('[fix-migration] Added: campus_students.otp_expires_at');
                }
                if (!Schema::hasColumn('campus_students', 'rejection_reason')) {
                    $table->text('rejection_reason')->nullable()->after('status');
                    Log::info('[fix-migration] Added: campus_students.rejection_reason');
                }
            });
        }

        // ── 3. campus_domains ─────────────────────────────────────────────────
        if (!Schema::hasTable('campus_domains')) {
            Schema::create('campus_domains', function (Blueprint $table) {
                $table->id();
                $table->string('domain')->unique();
                $table->string('college_name');
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
            Log::info('[fix-migration] Created: campus_domains');
        }

        // ── 4. campus_enrollments ─────────────────────────────────────────────
        if (!Schema::hasTable('campus_enrollments')) {
            Schema::create('campus_enrollments', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('campus_student_id');
                $table->unsignedBigInteger('course_id');
                $table->integer('progress')->default(0);
                $table->timestamp('completed_at')->nullable();
                $table->timestamps();
                $table->unique(['campus_student_id', 'course_id']);
            });
            Log::info('[fix-migration] Created: campus_enrollments');
        }

        // ── 5. college_exams ──────────────────────────────────────────────────
        if (!Schema::hasTable('college_exams')) {
            Schema::create('college_exams', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('college_admin_id');
                $table->string('title', 200);
                $table->string('subject', 100)->nullable();
                $table->text('description')->nullable();
                $table->date('exam_date');
                $table->time('start_time');
                $table->unsignedSmallInteger('duration_minutes')->default(60);
                $table->unsignedInteger('total_marks')->default(100);
                $table->string('status', 30)->default('scheduled');
                $table->string('faculty_name')->nullable();
                $table->string('principal_name')->nullable();
                $table->timestamp('live_at')->nullable();
                $table->timestamp('closed_at')->nullable();
                $table->timestamp('results_published_at')->nullable();
                $table->timestamps();
                $table->index(['college_admin_id', 'status']);
            });
            Log::info('[fix-migration] Created: college_exams');
        }

        // ── 6. college_exam_questions ─────────────────────────────────────────
        if (!Schema::hasTable('college_exam_questions')) {
            Schema::create('college_exam_questions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('exam_id');
                $table->string('type', 20);
                $table->text('question');
                $table->string('option_a', 500)->nullable();
                $table->string('option_b', 500)->nullable();
                $table->string('option_c', 500)->nullable();
                $table->string('option_d', 500)->nullable();
                $table->text('correct_answer')->nullable();
                $table->unsignedInteger('marks')->default(1);
                $table->unsignedInteger('order')->default(0);
                $table->timestamps();
                $table->index('exam_id');
            });
            Log::info('[fix-migration] Created: college_exam_questions');
        }

        // ── 7. college_exam_attempts ──────────────────────────────────────────
        if (!Schema::hasTable('college_exam_attempts')) {
            Schema::create('college_exam_attempts', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('exam_id');
                $table->unsignedBigInteger('campus_student_id');
                $table->timestamp('started_at')->nullable();
                $table->timestamp('submitted_at')->nullable();
                $table->boolean('auto_submitted')->default(false);
                $table->unsignedInteger('total_score')->default(0);
                $table->string('status', 20)->default('in_progress');
                $table->timestamps();
                $table->unique(['exam_id', 'campus_student_id']);
                $table->index('campus_student_id');
            });
            Log::info('[fix-migration] Created: college_exam_attempts');
        }

        // ── 8. college_exam_answers ───────────────────────────────────────────
        if (!Schema::hasTable('college_exam_answers')) {
            Schema::create('college_exam_answers', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('attempt_id');
                $table->unsignedBigInteger('question_id');
                $table->text('answer_text')->nullable();
                $table->string('selected_option', 2)->nullable();
                $table->boolean('is_correct')->default(false);
                $table->unsignedInteger('marks_awarded')->default(0);
                $table->timestamps();
                $table->unique(['attempt_id', 'question_id']);
                $table->index('attempt_id');
            });
            Log::info('[fix-migration] Created: college_exam_answers');
        }
    }

    public function down(): void
    {
        // This migration only adds — nothing to roll back safely.
    }
};
