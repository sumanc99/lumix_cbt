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
        Schema::table('cbts', function (Blueprint $table) {
            $table->foreignId('assessment_type_id')->nullable()->after('id')->constrained()->restrictOnDelete();
            $table->foreignId('academic_session_id')->nullable()->after('assessment_type_id')->constrained()->restrictOnDelete();
            $table->foreignId('term_id')->nullable()->after('academic_session_id')->constrained()->restrictOnDelete();
            $table->foreignId('subject_id')->nullable()->after('term_id')->constrained()->restrictOnDelete();
            $table->foreignId('school_class_id')->nullable()->after('subject_id')->constrained()->restrictOnDelete();
            $table->foreignId('class_arm_id')->nullable()->after('school_class_id')->constrained()->nullOnDelete();
            $table->text('instructions')->nullable()->after('title');
            $table->timestamp('starts_at')->nullable()->after('total_marks');
            $table->timestamp('ends_at')->nullable()->after('starts_at');
            $table->boolean('shuffle_questions')->default(false)->after('ends_at');
            $table->boolean('shuffle_options')->default(false)->after('shuffle_questions');
            $table->unsignedTinyInteger('max_attempts')->default(1)->after('shuffle_options');
            $table->boolean('show_result_immediately')->default(false)->after('max_attempts');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('cbts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('class_arm_id');
            $table->dropConstrainedForeignId('school_class_id');
            $table->dropConstrainedForeignId('subject_id');
            $table->dropConstrainedForeignId('term_id');
            $table->dropConstrainedForeignId('academic_session_id');
            $table->dropConstrainedForeignId('assessment_type_id');
            $table->dropColumn([
                'instructions',
                'starts_at',
                'ends_at',
                'shuffle_questions',
                'shuffle_options',
                'max_attempts',
                'show_result_immediately',
            ]);
        });
    }
};
