<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('academic_sections', function (Blueprint $table): void {
            $table->unique(
                ['organization_id', 'school_id', 'academic_session_id', 'academic_class_id', 'id'],
                'academic_sections_assignment_scope_unique',
            );
            $table->unique(
                ['organization_id', 'school_id', 'academic_session_id', 'academic_class_id', 'stream_scope', 'id'],
                'academic_sections_stream_assignment_scope_unique',
            );
        });

        Schema::create('school_student_number_settings', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('organization_id');
            $table->unsignedBigInteger('school_id');
            $table->string('prefix', 16)->default('SCH');
            $table->string('number_format', 60)->default('{prefix}-{year}-{number}');
            $table->unsignedBigInteger('next_number')->default(1);
            $table->unsignedTinyInteger('padding')->default(4);
            $table->timestamps();

            $table->unique(['organization_id', 'school_id'], 'student_number_settings_school_unique');
            $table->foreign(['organization_id', 'school_id'], 'student_number_settings_school_scope_foreign')
                ->references(['organization_id', 'id'])->on('schools')->restrictOnDelete();
        });

        Schema::create('students', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('organization_id');
            $table->unsignedBigInteger('school_id');
            $table->string('scholar_number', 40);
            $table->string('name', 255);
            $table->date('date_of_birth');
            $table->string('gender', 24);
            $table->string('father_name')->nullable();
            $table->string('mother_name')->nullable();
            $table->string('guardian_name')->nullable();
            $table->string('guardian_mobile', 40)->nullable();
            $table->text('address')->nullable();
            $table->date('admission_date');
            $table->string('previous_school')->nullable();
            $table->string('photo_path', 255)->nullable();
            $table->string('category', 100)->nullable();
            $table->string('religion', 100)->nullable();
            $table->string('status', 20)->default('active');
            $table->timestamps();

            $table->unique(['organization_id', 'school_id', 'scholar_number'], 'students_school_scholar_number_unique');
            $table->unique(['organization_id', 'school_id', 'id'], 'students_school_scope_id_unique');
            $table->index(['organization_id', 'school_id', 'status', 'name'], 'students_school_status_name_index');
            $table->index(['organization_id', 'school_id', 'father_name'], 'students_school_father_name_index');
            $table->index(['organization_id', 'school_id', 'guardian_mobile'], 'students_school_guardian_mobile_index');
            $table->foreign(['organization_id', 'school_id'], 'students_school_scope_foreign')
                ->references(['organization_id', 'id'])->on('schools')->restrictOnDelete();
        });

        Schema::create('student_academic_records', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('organization_id');
            $table->unsignedBigInteger('school_id');
            $table->unsignedBigInteger('student_id');
            $table->unsignedBigInteger('academic_session_id');
            $table->unsignedBigInteger('academic_class_id');
            $table->unsignedBigInteger('academic_stream_id')->nullable();
            $table->unsignedBigInteger('academic_section_id');
            $table->string('section_stream_scope', 24)->default('none');
            $table->unsignedBigInteger('active_student_id')->nullable();
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->string('change_type', 20);
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['organization_id', 'school_id', 'active_student_id'], 'student_academic_records_current_unique');
            $table->index(['organization_id', 'school_id', 'student_id', 'start_date'], 'student_academic_records_history_index');
            $table->index(['organization_id', 'school_id', 'academic_session_id', 'academic_class_id', 'academic_section_id'], 'student_academic_records_assignment_index');
            $table->foreign(['organization_id', 'school_id', 'student_id'], 'student_academic_records_student_scope_foreign')
                ->references(['organization_id', 'school_id', 'id'])->on('students')->restrictOnDelete();
            $table->foreign(['organization_id', 'school_id', 'academic_session_id'], 'student_academic_records_session_scope_foreign')
                ->references(['organization_id', 'school_id', 'id'])->on('academic_sessions')->restrictOnDelete();
            $table->foreign(['organization_id', 'school_id', 'academic_class_id'], 'student_academic_records_class_scope_foreign')
                ->references(['organization_id', 'school_id', 'id'])->on('academic_classes')->restrictOnDelete();
            $table->foreign(['organization_id', 'school_id', 'academic_stream_id'], 'student_academic_records_stream_scope_foreign')
                ->references(['organization_id', 'school_id', 'id'])->on('academic_streams')->restrictOnDelete();
            $table->foreign(['organization_id', 'school_id', 'academic_class_id', 'academic_stream_id'], 'student_academic_records_class_stream_scope_foreign')
                ->references(['organization_id', 'school_id', 'academic_class_id', 'academic_stream_id'])
                ->on('academic_class_streams')->restrictOnDelete();
            $table->foreign(['organization_id', 'school_id', 'academic_section_id'], 'student_academic_records_section_school_foreign')
                ->references(['organization_id', 'school_id', 'id'])->on('academic_sections')->restrictOnDelete();
            $table->foreign(['organization_id', 'school_id', 'academic_session_id', 'academic_class_id', 'academic_section_id'], 'student_academic_records_section_assignment_foreign')
                ->references(['organization_id', 'school_id', 'academic_session_id', 'academic_class_id', 'id'])
                ->on('academic_sections')->restrictOnDelete();
            $table->foreign(['organization_id', 'school_id', 'academic_session_id', 'academic_class_id', 'section_stream_scope', 'academic_section_id'], 'student_academic_records_section_stream_foreign')
                ->references(['organization_id', 'school_id', 'academic_session_id', 'academic_class_id', 'stream_scope', 'id'])
                ->on('academic_sections')->restrictOnDelete();
            $table->foreign(['organization_id', 'school_id', 'active_student_id'], 'student_academic_records_active_student_foreign')
                ->references(['organization_id', 'school_id', 'id'])->on('students')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_academic_records');
        Schema::dropIfExists('students');
        Schema::dropIfExists('school_student_number_settings');

        Schema::table('academic_sections', function (Blueprint $table): void {
            $table->dropUnique('academic_sections_stream_assignment_scope_unique');
            $table->dropUnique('academic_sections_assignment_scope_unique');
        });
    }
};
