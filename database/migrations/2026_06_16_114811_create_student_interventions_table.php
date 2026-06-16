<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_interventions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('teacher_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_year_id')->constrained()->cascadeOnDelete();
            $table->enum('status', ['pending', 'mended'])->default('pending');
            $table->text('remarks')->nullable();
            $table->json('risk_context')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->unique(['student_id', 'school_year_id'], 'student_intervention_unique_per_year');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_interventions');
    }
};
