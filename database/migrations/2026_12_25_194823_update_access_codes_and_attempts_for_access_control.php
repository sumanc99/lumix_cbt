<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('access_codes', function (Blueprint $table) {
            $table->timestamp('used_at')->nullable()->after('status');
            $table->timestamp('expires_at')->nullable()->after('used_at');
            $table->unique('code');
        });

        Schema::table('attempts', function (Blueprint $table) {
            $table->timestamp('started_at')->nullable()->after('status');
            $table->timestamp('expires_at')->nullable()->after('started_at');
            $table->timestamp('submitted_at')->nullable()->after('expires_at');
            $table->json('question_order')->nullable()->after('submitted_at');
            $table->string('ip_address', 45)->nullable()->after('question_order');
            $table->text('user_agent')->nullable()->after('ip_address');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('access_codes', function (Blueprint $table) {
            $table->dropUnique(['code']);
            $table->dropColumn(['used_at', 'expires_at']);
        });

        Schema::table('attempts', function (Blueprint $table) {
            $table->dropColumn([
                'started_at',
                'expires_at',
                'submitted_at',
                'question_order',
                'ip_address',
                'user_agent',
            ]);
        });
    }
};
