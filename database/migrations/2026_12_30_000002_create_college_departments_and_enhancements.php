<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public $withinTransaction = false;

    public function up(): void
    {
        // 1. College Departments (per college)
        if (!Schema::hasTable('college_departments')) {
            Schema::create('college_departments', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('college_admin_id')->index();
                $table->string('name', 150);
                $table->string('code', 30)->nullable();
                $table->string('head_name', 150)->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        // 2. Enhance campus_students with ID Card fields
        if (Schema::hasTable('campus_students')) {
            Schema::table('campus_students', function (Blueprint $table) {
                if (!Schema::hasColumn('campus_students', 'course')) {
                    $table->string('course', 150)->nullable()->after('department');
                }
                if (!Schema::hasColumn('campus_students', 'academic_year')) {
                    $table->string('academic_year', 40)->nullable()->after('semester');
                }
                if (!Schema::hasColumn('campus_students', 'photo')) {
                    $table->string('photo', 255)->nullable()->after('phone');
                }
                if (!Schema::hasColumn('campus_students', 'valid_until')) {
                    $table->date('valid_until')->nullable()->after('academic_year');
                }
            });
        }

        // 3. Enhance college_exams with instructions
        if (Schema::hasTable('college_exams') && !Schema::hasColumn('college_exams', 'instructions')) {
            Schema::table('college_exams', function (Blueprint $table) {
                $table->text('instructions')->nullable()->after('description');
            });
        }

        // 4. Student Result Inquiries
        if (!Schema::hasTable('exam_result_inquiries')) {
            Schema::create('exam_result_inquiries', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('exam_id')->index();
                $table->unsignedBigInteger('campus_student_id')->index();
                $table->unsignedBigInteger('college_admin_id')->nullable()->index();
                $table->string('subject', 200);
                $table->text('message');
                $table->string('status', 30)->default('pending'); // pending, in_review, resolved, rejected
                $table->text('admin_response')->nullable();
                $table->timestamp('responded_at')->nullable();
                $table->timestamps();
            });
        }

        // 5. General / College Student Feedbacks (for both Normal & College Students)
        if (!Schema::hasTable('student_feedbacks')) {
            Schema::create('student_feedbacks', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->nullable()->index();
                $table->unsignedBigInteger('campus_student_id')->nullable()->index();
                $table->string('student_type', 30)->default('normal'); // normal, college
                $table->string('category', 80)->default('general');
                $table->unsignedTinyInteger('rating')->default(5);
                $table->string('subject', 200)->nullable();
                $table->text('message');
                $table->string('status', 30)->default('new'); // new, reviewed, resolved
                $table->text('admin_reply')->nullable();
                $table->timestamps();
            });
        }

        // 6. Team Collaboration Tasks / Notes (Admin, Staff, Finance)
        if (!Schema::hasTable('team_collaborations')) {
            Schema::create('team_collaborations', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('created_by')->index();
                $table->unsignedBigInteger('assigned_to')->nullable()->index();
                $table->string('title', 200);
                $table->text('description')->nullable();
                $table->string('department', 50)->default('all'); // all, admin, staff, finance
                $table->string('priority', 20)->default('medium'); // low, medium, high, urgent
                $table->string('status', 30)->default('open'); // open, in_progress, completed
                $table->date('due_date')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('team_collaborations');
        Schema::dropIfExists('student_feedbacks');
        Schema::dropIfExists('exam_result_inquiries');
        Schema::dropIfExists('college_departments');
    }
};
