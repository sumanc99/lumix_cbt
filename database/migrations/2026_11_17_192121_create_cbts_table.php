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
        Schema::create('cbts', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->unsignedInteger('duration');
            $table->unsignedInteger('total_questions');
            $table->string('status')->default('active');
            $table->decimal('total_marks', 8, 2);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cbts');
    }
};
