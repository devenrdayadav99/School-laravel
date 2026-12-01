<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            $table->string('code', 40)->nullable();
            $table->string('type', 60)->nullable();
            $table->string('address')->nullable();
            $table->string('city', 100)->nullable();
            $table->string('state', 100)->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('email')->nullable();
            $table->unique(['organization_id', 'code'], 'schools_organization_code_unique');
        });

        Schema::create('academic_classes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('organization_id');
            $table->unsignedBigInteger('school_id');
            $table->string('name', 100);
            $table->unsignedSmallInteger('display_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['organization_id', 'school_id', 'name'], 'academic_classes_school_name_unique');
            $table->unique(['organization_id', 'school_id', 'id'], 'academic_classes_scope_id_unique');
            $table->foreign(['organization_id', 'school_id'], 'academic_classes_school_scope_foreign')
                ->references(['organization_id', 'id'])->on('schools')->restrictOnDelete();
        });

        Schema::create('academic_streams', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('organization_id');
            $table->unsignedBigInteger('school_id');
            $table->string('name', 100);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['organization_id', 'school_id', 'name'], 'academic_streams_school_name_unique');
            $table->unique(['organization_id', 'school_id', 'id'], 'academic_streams_scope_id_unique');
            $table->foreign(['organization_id', 'school_id'], 'academic_streams_school_scope_foreign')
                ->references(['organization_id', 'id'])->on('schools')->restrictOnDelete();
        });

        Schema::create('academic_class_streams', function (Blueprint $table) {
            $table->unsignedBigInteger('organization_id');
            $table->unsignedBigInteger('school_id');
            $table->unsignedBigInteger('academic_class_id');
            $table->unsignedBigInteger('academic_stream_id');
            $table->timestamps();
            $table->primary(['organization_id', 'school_id', 'academic_class_id', 'academic_stream_id'], 'academic_class_streams_primary');
            $table->foreign(['organization_id', 'school_id', 'academic_class_id'], 'academic_class_streams_class_scope_foreign')
                ->references(['organization_id', 'school_id', 'id'])->on('academic_classes')->restrictOnDelete();
            $table->foreign(['organization_id', 'school_id', 'academic_stream_id'], 'academic_class_streams_stream_scope_foreign')
                ->references(['organization_id', 'school_id', 'id'])->on('academic_streams')->restrictOnDelete();
        });

        Schema::create('academic_sections', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('organization_id');
            $table->unsignedBigInteger('school_id');
            $table->unsignedBigInteger('academic_session_id');
            $table->unsignedBigInteger('academic_class_id');
            $table->unsignedBigInteger('academic_stream_id')->nullable();
            $table->string('stream_scope', 24)->default('none');
            $table->string('name', 40);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(
                ['organization_id', 'school_id', 'academic_session_id', 'academic_class_id', 'stream_scope', 'name'],
                'academic_sections_scope_name_unique',
            );
            $table->unique(['organization_id', 'school_id', 'id'], 'academic_sections_scope_id_unique');
            $table->foreign(['organization_id', 'school_id', 'academic_session_id'], 'academic_sections_session_scope_foreign')
                ->references(['organization_id', 'school_id', 'id'])->on('academic_sessions')->restrictOnDelete();
            $table->foreign(['organization_id', 'school_id', 'academic_class_id'], 'academic_sections_class_scope_foreign')
                ->references(['organization_id', 'school_id', 'id'])->on('academic_classes')->restrictOnDelete();
            $table->foreign(['organization_id', 'school_id', 'academic_class_id', 'academic_stream_id'], 'academic_sections_class_stream_scope_foreign')
                ->references(['organization_id', 'school_id', 'academic_class_id', 'academic_stream_id'])
                ->on('academic_class_streams')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('academic_sections');
        Schema::dropIfExists('academic_class_streams');
        Schema::dropIfExists('academic_streams');
        Schema::dropIfExists('academic_classes');

        Schema::table('schools', function (Blueprint $table) {
            $table->dropUnique('schools_organization_code_unique');
            $table->dropColumn(['code', 'type', 'address', 'city', 'state', 'phone', 'email']);
        });
    }
};
