<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_transports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            // No foreign key: the students table belongs to the students package.
            $table->unsignedBigInteger('student_id');
            $table->foreignId('route_id')->constrained('routes')->cascadeOnDelete();
            $table->foreignId('stoppage_id')->nullable()->constrained('stoppages')->nullOnDelete();
            $table->foreignId('vehicle_id')->nullable()->constrained('vehicles')->nullOnDelete();
            $table->decimal('fare', 10, 2)->default(0);
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->string('status')->default('active'); // active / inactive
            $table->timestamps();
            $table->softDeletes();

            $table->index('school_id');
            $table->index('branch_id');
            $table->index('student_id');
            $table->index('route_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_transports');
    }
};
