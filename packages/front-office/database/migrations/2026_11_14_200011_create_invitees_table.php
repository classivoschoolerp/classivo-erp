<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invitees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->foreignId('invitee_event_id')->constrained('invitee_events')->cascadeOnDelete();
            $table->string('name');
            $table->string('category')->default('other');
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->unsignedInteger('guest_count')->default(0);
            $table->string('invited_via')->nullable();
            $table->dateTime('invited_at')->nullable();
            $table->string('rsvp_status')->default('pending');
            $table->unsignedInteger('rsvp_headcount')->nullable();
            $table->dateTime('rsvp_at')->nullable();
            $table->string('token')->unique();
            $table->dateTime('checked_in_at')->nullable();
            $table->string('source')->nullable();
            $table->unsignedBigInteger('linked_id')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('school_id');
            $table->index('branch_id');
            $table->index('invitee_event_id');
            $table->index('rsvp_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invitees');
    }
};
