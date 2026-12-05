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
        Schema::create('checkout_requests', function (Blueprint $table) {
            $table->id();
            $table->ulid('order_code')->unique();
            $table->foreignId('customer_id')->constrained('users', 'user_id')->cascadeOnDelete();
            $table->string('status', 12)->default('pending');
            $table->json('payload')->nullable();
            $table->json('errors')->nullable();
            $table->index(['status', 'id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('checkout_requests');
    }
};
