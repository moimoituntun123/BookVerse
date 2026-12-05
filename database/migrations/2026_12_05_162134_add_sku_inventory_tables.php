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
        Schema::table('book_variants', function (Blueprint $table) {
            $table->unsignedInteger('stock_on_hand')->default(0);
            $table->unsignedInteger('stock_reserved')->default(0);
        });

        Schema::create('order_inventory_items', function (Blueprint $table) {
            $table->foreignUlid('order_code')->constrained('orders', 'order_code')->cascadeOnDelete();
            $table->foreignId('variant_id')->constrained('book_variants', 'variant_id');
            $table->unsignedInteger('quantity');
            $table->primary(['order_code', 'variant_id']);
        });

        Schema::create('inventory_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('variant_id')->nullable()->constrained('book_variants', 'variant_id')->nullOnDelete();
            $table->foreignId('staff_id')->nullable()->constrained('users', 'user_id')->nullOnDelete();
            $table->string('sku', 64)->index();
            $table->string('book_name', 255);
            $table->string('direction', 3);
            $table->unsignedInteger('quantity');
            $table->string('note', 255);
            $table->ulid('order_code')->nullable();
            $table->uuid('request_token')->nullable()->unique();
            $table->timestamp('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('inventory_movements');
        Schema::dropIfExists('order_inventory_items');
        Schema::table('book_variants', function (Blueprint $table) {
            $table->dropColumn(['stock_on_hand', 'stock_reserved']);
        });
    }
};
