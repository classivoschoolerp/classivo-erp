<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('communication_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->string('channel'); // sms | email | whatsapp | in_app
            $table->string('event')->nullable();
            $table->nullableMorphs('recipient');
            $table->string('recipient_name')->nullable();
            $table->string('recipient_address')->nullable();
            $table->string('template_type')->nullable();
            $table->unsignedBigInteger('template_id')->nullable();
            $table->string('subject')->nullable();
            $table->text('message')->nullable();
            $table->string('status')->default('queued'); // queued | sent | failed | delivered
            $table->string('gateway')->nullable();
            $table->text('gateway_response')->nullable();
            $table->unsignedInteger('credits')->default(0);
            $table->foreignId('sent_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('channel');
            $table->index('status');
            $table->index('event');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('communication_logs');
    }
};
