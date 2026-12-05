<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class BookCatalogSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $books = collect(config('bookverse.books'))->concat($this->additionalBooks());

        DB::transaction(function () use ($books): void {
            $categoryCodes = DB::table('categories')->pluck('category_code')->flip();

            foreach ($books as $book) {
                $imagePath = 'images/books/'.$book['cover'];
                if (! is_file(public_path($imagePath))) {
                    throw new RuntimeException("Missing cover for {$book['slug']}: {$imagePath}");
                }

                DB::table('books')->insertOrIgnore([
                    'book_code' => $book['slug'],
                    'book_name' => $book['title'],
                    'description' => $book['description'] ?? null,
                    'author' => $book['author'],
                    'publisher' => 'BookVerse',
                    'language' => 'Tiếng Việt',
                    'status' => 1,
                ]);

                $bookId = DB::table('books')->where('book_code', $book['slug'])
                    ->lockForUpdate()->value('book_id');

                DB::table('book_images')->updateOrInsert(
                    ['book_id' => $bookId, 'image_path' => $imagePath],
                    ['is_primary' => true, 'sort_order' => 0],
                );

                DB::table('book_variants')->insertOrIgnore([
                    'book_id' => $bookId,
                    'sku' => 'BV-DEMO-'.strtoupper($book['slug']),
                    'cover_type' => 'Bìa mềm',
                    'publication_year' => 2024,
                    'original_price' => $book['original_price'],
                    'sale_price' => $book['price'],
                    'stock_quantity' => 20,
                    'status' => 1,
                ]);

                if ($categoryCodes->has($book['category'])) {
                    DB::table('book_category')->insertOrIgnore([
                        'book_id' => $bookId,
                        'category_code' => $book['category'],
                    ]);
                }
            }
        });
    }

    private function additionalBooks(): array
    {
        return array_map(
            fn (array $row): array => [
                'slug' => $row[0],
                'title' => $row[1],
                'author' => $row[2],
                'category' => $row[3],
                'price' => $row[4],
                'original_price' => $row[4] + 20000,
                'cover' => $row[0].'.svg',
            ],
            [
                ['ban-do-bau-troi', 'Bản đồ bầu trời', 'Linh An', 'sach-giao-khoa', 85000],
                ['toan-hoc-quanh-ta', 'Toán học quanh ta', 'Minh Kha', 'sach-giao-khoa', 92000],
                ['dau-tich-pho-co', 'Dấu tích phố cổ', 'Hà Vân', 'sach-lich-su', 125000],
                ['nhung-ben-cang-xua', 'Những bến cảng xưa', 'Bảo Nam', 'sach-lich-su', 135000],
                ['can-nha-cuoi-hem', 'Căn nhà cuối hẻm', 'Dạ Lam', 'sach-kinh-di', 99000],
                ['chiec-guong-nua-dem', 'Chiếc gương nửa đêm', 'Vũ Thạch', 'sach-kinh-di', 109000],
                ['dong-tien-dau-tien', 'Đồng tiền đầu tiên', 'Quang Minh', 'kinh-te', 115000],
                ['ke-hoach-trong-tay', 'Kế hoạch trong tay', 'Hồng Vy', 'kinh-te', 129000],
                ['thoi-quen-nho-moi-ngay', 'Thói quen nhỏ mỗi ngày', 'Yến Chi', 'tam-ly-ki-nang', 89000],
                ['lang-nghe-de-hieu', 'Lắng nghe để hiểu', 'An Nhiên', 'tam-ly-ki-nang', 98000],
                ['tieng-anh-qua-cau-chuyen', 'Tiếng Anh qua câu chuyện', 'Khánh Linh', 'ngoai-ngu', 139000],
                ['tu-vung-moi-buoi-sang', 'Từ vựng mỗi buổi sáng', 'Thu Hà', 'ngoai-ngu', 89000],
                ['khu-vuon-cua-meo-mun', 'Khu vườn của Mèo Mun', 'Mai Anh', 'thieu-nhi', 69000],
                ['chuyen-tau-len-mat-trang', 'Chuyến tàu lên mặt trăng', 'Hoài Sơn', 'thieu-nhi', 79000],
            ],
        );
    }
}
