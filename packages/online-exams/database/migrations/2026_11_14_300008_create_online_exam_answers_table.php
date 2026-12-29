<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('online_exam_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('online_exam_attempt_id')->constrained('online_exam_attempts')->cascadeOnDelete();
            $table->foreignId('question_bank_id')->constrained('question_banks')->cascadeOnDelete();
            $table->json('selected_options')->nullable();
            $table->text('answer_text')->nullable();
            $table->boolean('is_marked_for_review')->default(false);
            $table->boolean('is_correct')->nullable();
            $table->decimal('marks_awarded', 6, 2)->default(0);
            $table->boolean('needs_review')->default(false);
            $table->timestamps();

            $table->unique(['online_exam_attempt_id', 'question_bank_id'], 'oe_answers_attempt_question_unique');
            $table->index('question_bank_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('online_exam_answers');
    }
};
