<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('visitors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->foreignId('visit_purpose_id')->nullable()->constrained('visit_purposes')->nullOnDelete();
            $table->string('meeting_with_type')->default('other'); // staff / student / other
            $table->unsignedBigInteger('meeting_with_id')->nullable();
            $table->string('meeting_with_name')->nullable();
            $table->string('name');
            $table->string('phone')->nullable();
            $table->string('id_card_no')->nullable();
            $table->unsignedInteger('num_persons')->default(1);
            $table->date('date');
            $table->time('in_time')->nullable();
            $table->time('out_time')->nullable();
            $table->unsignedInteger('duration_minutes')->nullable();
            $table->string('token_no')->nullable();
            $table->text('note')->nullable();
            $table->string('photo_path')->nullable();
            $table->string('id_photo_path')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('school_id');
            $table->index('branch_id');
            $table->index('date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visitors');
    }
};
