<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invitee_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->unsignedBigInteger('event_id')->nullable(); // optional link to a calendar event
            $table->string('title');
            $table->text('description')->nullable();
            $table->dateTime('event_at')->nullable();
            $table->string('venue')->nullable();
            $table->dateTime('rsvp_deadline')->nullable();
            $table->string('status')->default('draft'); // draft / published / closed
            $table->timestamps();
            $table->softDeletes();

            $table->index('school_id');
            $table->index('branch_id');

        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invitee_events');
    }
};
