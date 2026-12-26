<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admission_enquiries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->string('enquiry_no')->nullable();
            $table->string('name');
            $table->string('phone');
            $table->string('email')->nullable();
            $table->text('address')->nullable();
            $table->text('description')->nullable();
            $table->date('enquiry_date');
            $table->date('next_follow_up_date')->nullable();
            $table->foreignId('class_id')->nullable()->constrained('classes')->nullOnDelete();
            $table->unsignedInteger('number_of_children')->nullable();
            $table->foreignId('source_id')->nullable()->constrained('enquiry_sources')->nullOnDelete();
            $table->foreignId('reference_id')->nullable()->constrained('enquiry_references')->nullOnDelete();
            $table->unsignedBigInteger('assigned_to')->nullable(); // staff id (classivo/hr, optional)
            $table->string('status')->default('active'); // active / won / lost / passive / dead
            $table->unsignedBigInteger('converted_student_id')->nullable();
            $table->text('note')->nullable();
            $table->string('attachment_path')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('school_id');
            $table->index('branch_id');
            $table->index('status');
            $table->index('next_follow_up_date');
            $table->index('converted_student_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admission_enquiries');
    }
};
