<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('book_variants', function (Blueprint $table): void {
            $table->unsignedInteger('stock_quantity')->default(0)->after('sale_price');
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->foreignId('customer_id')->nullable()->change();
            $table->string('pos_token', 64)->nullable()->unique()->after('order_code');
            $table->unsignedBigInteger('cash_received')->nullable()->after('total');
            $table->unsignedBigInteger('change_amount')->nullable()->after('cash_received');
        });

        Schema::table('checkout_invoices', function (Blueprint $table): void {
            $table->foreignId('customer_id')->nullable()->change();
            $table->string('phone_number', 20)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('checkout_invoices', function (Blueprint $table): void {
            $table->string('phone_number', 20)->nullable(false)->change();
            $table->foreignId('customer_id')->nullable(false)->change();
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->dropUnique(['pos_token']);
            $table->dropColumn(['pos_token', 'cash_received', 'change_amount']);
            $table->foreignId('customer_id')->nullable(false)->change();
        });

        Schema::table('book_variants', function (Blueprint $table): void {
            $table->dropColumn('stock_quantity');
        });
    }
};
