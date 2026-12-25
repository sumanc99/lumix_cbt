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
        Schema::table('results', function (Blueprint $table) {
            $table->foreignId('class_arm_id')->nullable()->after('attempt_id')->constrained()->nullOnDelete();
            $table->decimal('total_marks', 8, 2)->default(0)->after('score');
            $table->decimal('percentage', 5, 2)->default(0)->after('total_marks');
            $table->unsignedInteger('total_questions')->default(0)->after('percentage');
            $table->unsignedInteger('correct_answers')->default(0)->after('total_questions');
            $table->unsignedInteger('wrong_answers')->default(0)->after('correct_answers');
            $table->unsignedInteger('unanswered')->default(0)->after('wrong_answers');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('results', function (Blueprint $table) {
            $table->dropConstrainedForeignId('class_arm_id');
            $table->dropColumn([
                'total_marks',
                'percentage',
                'total_questions',
                'correct_answers',
                'wrong_answers',
                'unanswered',
            ]);
        });
    }
};
