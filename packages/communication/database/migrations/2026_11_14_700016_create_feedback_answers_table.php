<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('feedback_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->foreignId('feedback_submission_id')->constrained('feedback_submissions')->cascadeOnDelete();
            $table->foreignId('feedback_question_id')->nullable()->constrained('feedback_questions')->nullOnDelete();
            $table->unsignedTinyInteger('rating')->nullable();
            $table->string('choice')->nullable();
            $table->text('text')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('feedback_answers');
    }
};
