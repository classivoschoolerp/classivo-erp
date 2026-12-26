<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('enquiry_followups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->foreignId('admission_enquiry_id')->constrained('admission_enquiries')->cascadeOnDelete();
            $table->date('follow_up_date');
            $table->date('next_follow_up_date')->nullable();
            $table->text('response')->nullable();
            $table->text('note')->nullable();
            $table->unsignedBigInteger('created_by')->nullable(); // user id
            $table->timestamps();
            $table->softDeletes();

            $table->index('school_id');
            $table->index('branch_id');
            $table->index('admission_enquiry_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('enquiry_followups');
    }
};
