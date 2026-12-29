<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('online_exam_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('online_exam_id')->constrained('online_exams')->cascadeOnDelete();
            $table->foreignId('question_bank_id')->constrained('question_banks')->cascadeOnDelete();
            $table->decimal('marks', 6, 2)->default(1);
            $table->unsignedInteger('order')->default(0);
            $table->timestamps();

            $table->unique(['online_exam_id', 'question_bank_id']);
            $table->index('online_exam_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('online_exam_questions');
    }
};
