<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('content_validator_applications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('status', 20)->default('Pending');
            $table->string('motivation', 500);
            $table->unsignedInteger('published_modules_count')->default(0);
            $table->unsignedInteger('published_courses_count')->default(0);
            $table->string('review_notes', 500)->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->unsignedInteger('record_version')->default(1);
            $table->timestamps();
            $table->index(['status', 'updated_at']);
        });
        DB::statement("ALTER TABLE content_validator_applications ADD CONSTRAINT content_validator_status_valid CHECK (status IN ('Pending','Approved','Rejected','Revoked'))");

        Schema::table('google_identities', function (Blueprint $table): void {
            $table->string('youtube_channel_id', 64)->nullable();
            $table->string('youtube_channel_title', 120)->nullable();
            $table->timestamp('youtube_verified_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('google_identities', function (Blueprint $table): void {
            $table->dropColumn(['youtube_channel_id', 'youtube_channel_title', 'youtube_verified_at']);
        });
        Schema::dropIfExists('content_validator_applications');
    }
};
