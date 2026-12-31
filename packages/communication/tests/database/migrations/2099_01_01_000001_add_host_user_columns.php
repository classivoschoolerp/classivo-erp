<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Columns the host application's users table is expected to carry (the HR package syncs phone and the active flag). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_admin')->default(false);
        });
    }
};
