<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('feedback_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->foreignId('session_id')->nullable()->constrained('academic_sessions')->nullOnDelete();
            $table->foreignId('feedback_campaign_id')->nullable()->constrained('feedback_campaigns')->nullOnDelete();
            $table->string('submitter_type')->default('parent'); // parent | student | staff | anonymous
            $table->unsignedBigInteger('submitter_id')->nullable();
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('subject_type')->default('school'); // teacher | class | school
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->string('category')->nullable(); // academic | behavioural | administrative | facility
            $table->boolean('is_anonymous')->default(false);
            $table->unsignedTinyInteger('overall_rating')->nullable();
            $table->text('message')->nullable();
            $table->string('status')->default('open'); // open | in_progress | resolved
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('resolved_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('status');
            $table->index('category');
            $table->index(['subject_type', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('feedback_submissions');
    }
};
