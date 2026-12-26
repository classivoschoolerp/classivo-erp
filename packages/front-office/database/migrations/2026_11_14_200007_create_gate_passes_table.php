<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gate_passes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->string('pass_no')->nullable();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->text('reason')->nullable();
            $table->date('date');
            $table->time('out_time')->nullable();
            $table->time('expected_return_time')->nullable();
            $table->unsignedBigInteger('approved_by')->nullable(); // staff id (classivo/hr, optional)
            $table->string('guardian_name')->nullable();
            $table->string('guardian_phone')->nullable();
            $table->string('status')->default('pending'); // pending / out / returned / rejected
            $table->timestamp('returned_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('school_id');
            $table->index('branch_id');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gate_passes');
    }
};
