<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vouchers', function (Blueprint $table) {
            $table->boolean('requires_claim')->default(true);
            $table->unsignedInteger('per_customer_limit')->default(1);
        });

        Schema::table('checkout_invoices', function (Blueprint $table) {
            $table->index(['customer_id', 'voucher_code']);
        });
    }

    public function down(): void
    {
        Schema::table('checkout_invoices', function (Blueprint $table) {
            $table->dropIndex(['customer_id', 'voucher_code']);
        });

        Schema::table('vouchers', function (Blueprint $table) {
            $table->dropColumn(['requires_claim', 'per_customer_limit']);
        });
    }
};
