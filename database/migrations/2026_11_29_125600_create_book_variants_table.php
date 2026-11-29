<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('book_variants', function (Blueprint $table) {
            $table->bigIncrements('variant_id');
            $table->foreignId('book_id')->constrained('books', 'book_id')->cascadeOnDelete();
            $table->string('sku', 64)->unique();
            $table->string('isbn', 20)->nullable();
            $table->string('cover_type', 50);
            $table->unsignedSmallInteger('volume_number')->nullable();
            $table->unsignedSmallInteger('publication_year');
            $table->decimal('original_price', 12, 2);
            $table->decimal('sale_price', 12, 2);
            $table->unsignedTinyInteger('status')->default(1);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('book_variants');
    }
};
