<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sms_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->string('name');
            $table->string('event')->nullable();
            $table->string('channel')->default('sms'); // sms | whatsapp
            $table->text('body');
            $table->json('variables')->nullable();
            $table->string('dlt_template_id')->nullable();
            $table->string('dlt_entity_id')->nullable();
            $table->string('dlt_sender_id')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index('event');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sms_templates');
    }
};
