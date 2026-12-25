<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->foreignId('driver_id')->nullable()->constrained('drivers')->nullOnDelete();
            $table->string('vehicle_number');
            $table->string('model')->nullable();
            $table->unsignedSmallInteger('made_year')->nullable();
            $table->string('type')->default('bus'); // bus / van / car
            $table->unsignedInteger('capacity')->default(0);
            $table->string('registration_number')->nullable();
            $table->string('chassis_no')->nullable();
            $table->string('engine_no')->nullable();
            $table->string('insurance_number')->nullable();
            $table->date('insurance_expiry')->nullable();
            $table->date('pollution_expiry')->nullable();
            $table->date('fitness_expiry')->nullable();
            $table->string('permit_details')->nullable();
            $table->string('gps_device_id')->nullable();
            $table->string('note')->nullable();
            $table->string('photo_path')->nullable();
            // SHA-256 of the device token that authorises GPS pushes for this vehicle.
            $table->string('gps_token_hash', 64)->nullable()->unique();
            $table->boolean('status')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index('school_id');
            $table->index('branch_id');
            $table->index('driver_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicles');
    }
};
