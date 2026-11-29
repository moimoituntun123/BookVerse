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
        Schema::create('role_permissions', function (Blueprint $table) {
            $table->string('permission', 40);
            $table->unsignedTinyInteger('role');
            $table->boolean('allowed');
            $table->primary(['permission', 'role']);
        });

        foreach (['view-dashboard', 'catalog', 'orders', 'users', 'permissions', 'vouchers', 'reports'] as $permission) {
            DB::table('role_permissions')->insert([
                ['permission' => $permission, 'role' => 1, 'allowed' => false],
                ['permission' => $permission, 'role' => 2, 'allowed' => in_array($permission, ['view-dashboard', 'catalog', 'orders'], true)],
                ['permission' => $permission, 'role' => 3, 'allowed' => true],
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('role_permissions');
    }
};
