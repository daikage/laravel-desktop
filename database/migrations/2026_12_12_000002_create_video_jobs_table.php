<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('video_jobs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('provider')->default('fal_ai');
            $table->string('provider_job_id')->nullable()->unique();
            $table->string('source_image_path')->nullable();
            $table->string('prompt')->nullable();
            $table->string('motion_preset')->nullable();
            $table->string('status')->default('processing'); // processing | completed | failed
            $table->string('output_url')->nullable();
            $table->string('thumbnail_url')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index('provider_job_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('video_jobs');
    }
};
