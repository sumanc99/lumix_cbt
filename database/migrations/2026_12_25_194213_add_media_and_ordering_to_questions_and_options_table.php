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
        Schema::table('questions', function (Blueprint $table) {
            $table->string('image_path')->nullable()->after('question');
            $table->unsignedInteger('position')->default(0)->after('mark');
            $table->text('explanation')->nullable()->after('position');
        });

        Schema::table('options', function (Blueprint $table) {
            $table->string('image_path')->nullable()->after('option_text');
            $table->unsignedTinyInteger('position')->default(0)->after('is_correct');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('questions', function (Blueprint $table) {
            $table->dropColumn(['image_path', 'position', 'explanation']);
        });

        Schema::table('options', function (Blueprint $table) {
            $table->dropColumn(['image_path', 'position']);
        });
    }
};
