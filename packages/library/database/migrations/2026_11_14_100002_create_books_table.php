<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('books', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->foreignId('book_category_id')->nullable()->constrained('book_categories')->nullOnDelete();
            $table->string('title');
            $table->string('book_no');
            $table->string('isbn')->nullable();
            $table->string('author')->nullable();
            $table->string('publisher')->nullable();
            $table->string('edition')->nullable();
            $table->string('publish_year')->nullable();
            $table->string('language')->nullable();
            $table->unsignedInteger('pages')->nullable();
            $table->string('rack_no')->nullable();
            $table->unsignedInteger('quantity')->default(1);
            $table->unsignedInteger('available_qty')->default(1);
            $table->decimal('price', 15, 2)->nullable();
            $table->date('purchase_date')->nullable();
            $table->string('vendor')->nullable();
            $table->string('barcode')->nullable();
            $table->text('description')->nullable();
            $table->string('cover_path')->nullable();
            $table->boolean('status')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['school_id', 'book_no']);
            $table->index('branch_id');
            $table->index('book_category_id');
            $table->index('barcode');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('books');
    }
};
