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
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('confirmed_by_staff_id')->nullable()->constrained('users', 'user_id')->nullOnDelete();
        });

        DB::table('orders')->where('status', 'packed')->whereNotNull('products_verified_at')->whereNotNull('staff_id')
            ->update(['confirmed_by_staff_id' => DB::raw('staff_id')]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('confirmed_by_staff_id');
        });
    }
};
