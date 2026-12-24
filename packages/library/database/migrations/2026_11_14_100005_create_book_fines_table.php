<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('book_fines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->string('name')->default('Default fine rule');
            $table->decimal('fine_per_day', 15, 2)->default(1);
            $table->unsignedInteger('issue_duration_days')->default(14);
            $table->unsignedInteger('grace_days')->default(0);
            $table->unsignedInteger('max_books')->default(3);
            $table->unsignedInteger('renewal_limit')->default(2);
            $table->boolean('status')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index('school_id');
            $table->index('branch_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('book_fines');
    }
};
