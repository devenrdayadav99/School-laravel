<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academic_sessions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('organization_id');
            $table->unsignedBigInteger('school_id');
            $table->string('name', 100);
            $table->date('start_date');
            $table->date('end_date');
            $table->timestamps();

            $table->unique(
                ['organization_id', 'school_id', 'name'],
                'academic_sessions_school_name_unique',
            );
            $table->unique(
                ['organization_id', 'school_id', 'id'],
                'academic_sessions_scope_id_unique',
            );
            $table->foreign(
                ['organization_id', 'school_id'],
                'academic_sessions_school_scope_foreign',
            )->references(['organization_id', 'id'])
                ->on('schools')
                ->restrictOnDelete();
        });

        Schema::create('school_active_academic_sessions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('organization_id');
            $table->unsignedBigInteger('school_id');
            $table->unsignedBigInteger('academic_session_id')->nullable();
            $table->timestamps();

            $table->unique(
                ['organization_id', 'school_id'],
                'school_active_sessions_school_unique',
            );
            $table->unique('academic_session_id', 'school_active_sessions_session_unique');
            $table->foreign(
                ['organization_id', 'school_id'],
                'school_active_sessions_school_scope_foreign',
            )->references(['organization_id', 'id'])
                ->on('schools')
                ->restrictOnDelete();
            $table->foreign(
                ['organization_id', 'school_id', 'academic_session_id'],
                'school_active_sessions_session_scope_foreign',
            )->references(['organization_id', 'school_id', 'id'])
                ->on('academic_sessions')
                ->restrictOnDelete();
        });

        Schema::create('academic_session_activation_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('organization_id');
            $table->unsignedBigInteger('school_id');
            $table->unsignedBigInteger('academic_session_id');
            $table->unsignedBigInteger('user_id');
            $table->string('action', 24);
            $table->timestamp('occurred_at');

            $table->index(
                ['organization_id', 'school_id', 'occurred_at'],
                'academic_session_logs_school_time_index',
            );
            $table->index(
                ['academic_session_id', 'occurred_at'],
                'academic_session_logs_session_time_index',
            );
            $table->foreign(
                ['organization_id', 'school_id'],
                'academic_session_logs_school_scope_foreign',
            )->references(['organization_id', 'id'])
                ->on('schools')
                ->restrictOnDelete();
            $table->foreign(
                ['organization_id', 'school_id', 'academic_session_id'],
                'academic_session_logs_session_scope_foreign',
            )->references(['organization_id', 'school_id', 'id'])
                ->on('academic_sessions')
                ->restrictOnDelete();
            $table->foreign('user_id', 'academic_session_logs_user_foreign')
                ->references('id')
                ->on('users')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('academic_session_activation_logs');
        Schema::dropIfExists('school_active_academic_sessions');
        Schema::dropIfExists('academic_sessions');
    }
};
