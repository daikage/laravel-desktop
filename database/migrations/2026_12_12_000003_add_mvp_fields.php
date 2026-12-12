<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users') && ! Schema::hasColumn('users', 'phone')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('phone')->nullable()->after('email');
            });
        }

        if (Schema::hasTable('verification_sessions') && ! Schema::hasColumn('verification_sessions', 'consent_confirmed')) {
            Schema::table('verification_sessions', function (Blueprint $table) {
                $table->boolean('consent_confirmed')->default(false)->after('level_name');
                $table->timestamp('consent_given_at')->nullable()->after('consent_confirmed');
            });
        }

        if (Schema::hasTable('video_jobs') && ! Schema::hasColumn('video_jobs', 'consent_confirmed')) {
            Schema::table('video_jobs', function (Blueprint $table) {
                $table->boolean('consent_confirmed')->default(false)->after('motion_preset');
                $table->boolean('ai_generated')->default(true)->after('consent_confirmed');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('video_jobs') && Schema::hasColumn('video_jobs', 'consent_confirmed')) {
            Schema::table('video_jobs', function (Blueprint $table) {
                $table->dropColumn(['consent_confirmed', 'ai_generated']);
            });
        }

        if (Schema::hasTable('verification_sessions') && Schema::hasColumn('verification_sessions', 'consent_confirmed')) {
            Schema::table('verification_sessions', function (Blueprint $table) {
                $table->dropColumn(['consent_confirmed', 'consent_given_at']);
            });
        }

        if (Schema::hasTable('users') && Schema::hasColumn('users', 'phone')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('phone');
            });
        }
    }
};
