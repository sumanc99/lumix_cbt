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
            $table->index(
                ['academic_session_id', 'term_id', 'school_class_id', 'subject_id', 'assessment_type_id'],
                'cbts_academic_context_idx'
            );
        });

        Schema::table('results', function (Blueprint $table) {
            $table->index(
                ['cbt_id', 'class_arm_id', 'student_id'],
                'results_reporting_idx'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('cbts', function (Blueprint $table) {
            $table->dropIndex('cbts_academic_context_idx');
        });

        Schema::table('results', function (Blueprint $table) {
            $table->dropIndex('results_reporting_idx');
        });
    }
};
