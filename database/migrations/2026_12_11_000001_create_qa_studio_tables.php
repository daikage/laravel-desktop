<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('qa_studio_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('device_id');
            $table->string('mrz')->nullable();
            $table->integer('risk_score')->default(0);
            $table->enum('verdict', ['pass', 'review', 'reject'])->default('pass');
            $table->json('forensics_data')->nullable();
            $table->timestamps();
        });

        Schema::create('qa_studio_fixtures', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('fixture_id');
            $table->string('type')->default('verification');
            $table->text('svg_content');
            $table->timestamps();
        });

        Schema::create('qa_studio_risk_events', function (Blueprint $table) {
            $table->id();
            $table->string('device_id');
            $table->string('event_type');
            $table->integer('risk_contribution')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('qa_studio_risk_events');
        Schema::dropIfExists('qa_studio_fixtures');
        Schema::dropIfExists('qa_studio_sessions');
    }
};