<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('verification_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('provider')->default('sumsub');
            $table->string('provider_reference_id')->nullable()->unique();
            $table->string('applicant_id')->nullable();
            $table->string('status')->default('pending'); // pending | approved | needs_attention | rejected
            $table->string('level_name')->nullable();
            $table->json('result_summary')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index('provider_reference_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('verification_sessions');
    }
};
