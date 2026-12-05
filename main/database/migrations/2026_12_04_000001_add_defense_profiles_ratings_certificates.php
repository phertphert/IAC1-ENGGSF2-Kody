<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('creator_profiles', function (Blueprint $table): void {
            $table->string('organization', 120)->nullable();
            $table->string('expertise_areas', 255)->nullable();
            $table->unsignedSmallInteger('years_experience')->nullable();
            $table->string('teaching_languages', 120)->nullable();
        });

        Schema::create('creator_ratings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('creator_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('rater_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedSmallInteger('rating');
            $table->string('review', 500)->nullable();
            $table->timestamps();
            $table->unique(['creator_id', 'rater_id']);
            $table->index(['creator_id', 'created_at']);
        });
        DB::statement('ALTER TABLE creator_ratings ADD CONSTRAINT creator_ratings_bounds CHECK (rating >= 1 AND rating <= 5 AND creator_id <> rater_id)');

        Schema::create('course_certificates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('course_id')->constrained('learning_courses')->cascadeOnDelete();
            $table->unsignedBigInteger('course_revision_id');
            $table->string('certificate_code', 40)->unique();
            $table->string('course_title', 150);
            $table->string('instructor_username', 60);
            $table->timestamp('issued_at');
            $table->timestamps();
            $table->unique(['user_id', 'course_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('course_certificates');
        Schema::dropIfExists('creator_ratings');
        Schema::table('creator_profiles', function (Blueprint $table): void {
            $table->dropColumn(['organization', 'expertise_areas', 'years_experience', 'teaching_languages']);
        });
    }
};
