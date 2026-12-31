<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->string('event');
            $table->string('channel'); // in_app | email | sms | whatsapp
            $table->boolean('is_enabled')->default(false);
            $table->json('recipients')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['event', 'channel']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_settings');
    }
};
