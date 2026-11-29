<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('vouchers', function (Blueprint $table) {
            $table->string('voucher_code', 30)->primary();
            $table->string('voucher_name', 150);
            $table->string('voucher_type', 16);
            $table->decimal('discount_value', 12, 2);
            $table->decimal('minimum_order_amount', 12, 2)->default(0);
            $table->decimal('maximum_discount', 12, 2)->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->unsignedInteger('quantity')->nullable();
            $table->unsignedTinyInteger('status')->default(1);
        });

        DB::table('vouchers')->insert([
            ['voucher_code' => 'BOOK10', 'voucher_name' => 'Giảm 10% tiền sách', 'voucher_type' => 'percent', 'discount_value' => 10],
            ['voucher_code' => 'FREESHIP', 'voucher_name' => 'Miễn phí vận chuyển', 'voucher_type' => 'shipping', 'discount_value' => 100],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vouchers');
    }
};
