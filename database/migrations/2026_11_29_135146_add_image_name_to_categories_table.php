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
        Schema::table('categories', function (Blueprint $table) {
            $table->string('image_name')->nullable();
        });

        foreach ([
            'sach-giao-khoa' => 'sach-giao-khoa.png',
            'sach-lich-su' => 'sach-lich-su.jpg',
            'sach-kinh-di' => 'sach-kinh-di.jpg',
            'kinh-te' => 'sach-kinh-te.png',
            'tam-ly-ki-nang' => 'sach-tam-ly-ki-nang.jpg',
            'ngoai-ngu' => 'sach-ngoai-ngu.jpg',
            'thieu-nhi' => 'sach-thieu-nhi.jpg',
        ] as $code => $image) {
            DB::table('categories')->where('category_code', $code)->update(['image_name' => $image]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->dropColumn('image_name');
        });
    }
};
