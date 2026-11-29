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
        Schema::create('categories', function (Blueprint $table) {
            $table->string('category_code', 50)->primary();
            $table->string('category_name', 150);
            $table->text('description')->nullable();
            $table->unsignedTinyInteger('status')->default(1);
        });

        DB::table('categories')->insert([
            ['category_code' => 'sach-giao-khoa', 'category_name' => 'Sách giáo khoa'],
            ['category_code' => 'sach-lich-su', 'category_name' => 'Sách lịch sử'],
            ['category_code' => 'sach-kinh-di', 'category_name' => 'Sách kinh dị'],
            ['category_code' => 'kinh-te', 'category_name' => 'Sách kinh tế'],
            ['category_code' => 'tam-ly-ki-nang', 'category_name' => 'Tâm lý kĩ năng'],
            ['category_code' => 'ngoai-ngu', 'category_name' => 'Góc ngoại ngữ'],
            ['category_code' => 'thieu-nhi', 'category_name' => 'Sách thiếu nhi'],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};
