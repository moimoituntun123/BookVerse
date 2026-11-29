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
        Schema::create('checkout_invoices', function (Blueprint $table) {
            $table->ulid('invoice_code')->primary();
            $table->foreignId('customer_id')->constrained('users', 'user_id')->cascadeOnDelete();
            $table->string('recipient_name', 100);
            $table->string('phone_number', 20);
            $table->string('shipping_address', 255);
            $table->json('items');
            $table->string('voucher_code', 30)->nullable();
            $table->unsignedBigInteger('subtotal');
            $table->unsignedBigInteger('discount');
            $table->unsignedBigInteger('shipping');
            $table->unsignedBigInteger('total');
            $table->timestamp('created_at')->useCurrent();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('checkout_invoices');
    }
};
