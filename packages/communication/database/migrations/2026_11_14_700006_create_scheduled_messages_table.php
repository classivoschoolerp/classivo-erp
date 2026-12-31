<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scheduled_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->string('channel'); // sms | email | whatsapp
            $table->json('audience');
            $table->string('template_type')->nullable();
            $table->unsignedBigInteger('template_id')->nullable();
            $table->string('subject')->nullable();
            $table->text('body');
            $table->timestamp('scheduled_at');
            $table->string('status')->default('pending'); // pending | processing | sent | failed | cancelled
            $table->timestamp('sent_at')->nullable();
            $table->unsignedInteger('dispatched_count')->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'scheduled_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scheduled_messages');
    }
};
