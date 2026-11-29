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
        Schema::create('admin_activity_logs', function (Blueprint $table) {
            $table->bigIncrements('activity_id');
            $table->foreignId('admin_id')->constrained('users', 'user_id')->cascadeOnDelete();
            $table->string('action', 255);
            $table->timestamp('created_at')->useCurrent();
            $table->index(['admin_id', 'activity_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('admin_activity_logs');
    }
};
