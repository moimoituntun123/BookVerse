<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->ulid('order_code')->primary();
            $table->foreignId('customer_id')->constrained('users', 'user_id')->cascadeOnDelete();
            $table->foreignId('staff_id')->nullable()->constrained('users', 'user_id')->nullOnDelete();
            $table->string('shipping_address', 255);
            $table->timestamp('ordered_at')->useCurrent();
            $table->unsignedBigInteger('subtotal');
            $table->unsignedBigInteger('shipping');
            $table->unsignedBigInteger('discount');
            $table->unsignedBigInteger('total');
            $table->string('status', 30)->default('pending');
            $table->text('note')->nullable();
        });

        DB::table('orders')->insertUsing(
            ['order_code', 'customer_id', 'shipping_address', 'ordered_at', 'subtotal', 'shipping', 'discount', 'total'],
            DB::table('checkout_invoices')->select(
                'invoice_code', 'customer_id', 'shipping_address', 'created_at', 'subtotal', 'shipping', 'discount', 'total',
            ),
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
