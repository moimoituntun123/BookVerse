<?php

use App\Models\User;
use Database\Seeders\BookCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

it('stores the cover and supplemental images under the book code and displays them on the storefront', function (int $role, string $area) {
    $disk = Storage::fake('book_images');
    $samples = Storage::fake('local');
    $user = User::factory()->create(['role' => $role, 'account_status' => true]);
    $image = fn (string $name) => UploadedFile::fake()->createWithContent(
        $name, file_get_contents(public_path('images/categories/sach-giao-khoa.png')),
    );

    $form = $this->actingAs($user)->get(route($area.'.books.create'))->assertOk()
        ->assertSee('name="cover_image"', false)
        ->assertSee('type="checkbox" name="category_codes[]" value="kinh-te"', false)
        ->assertSee('type="checkbox" name="category_codes[]" value="thieu-nhi"', false)
        ->assertSee('name="isbn"', false)
        ->assertSee('name="additional_images[]"', false)
        ->assertSee('name="sample_pdf" accept=".pdf,application/pdf"', false);

    if ($area === 'staff') {
        $form->assertSee('aria-label="Điều hướng nhân viên"', false)
            ->assertSee('href="'.route('staff.catalog.index').'"', false)
            ->assertSee('staff-assets/navigation.js', false)
            ->assertDontSee('name="book_code"', false);
    } else {
        $form->assertSee('name="book_code"', false);
    }

    $data = [
        'book_code' => $area === 'staff' ? 'ma-tu-nhap' : 'sach-thu-nghiem',
        'book_name' => 'Sách thử nghiệm',
        'author' => 'BookVerse',
        'publisher' => 'BookVerse',
        'language' => 'Tiếng Việt',
        'cover_type' => 'Bìa mềm',
        'publication_year' => 2026,
        'original_price' => 100000,
        'sale_price' => 90000,
        'isbn' => '0-306-40615-2',
        'category_codes' => ['kinh-te', 'thieu-nhi'],
        'cover_image' => $image('cover.png'),
        'additional_images' => [$image('page-one.png'), $image('page-two.png')],
    ];
    $pdf = "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF\n";
    if ($area === 'staff') {
        $data['sample_pdf'] = UploadedFile::fake()->createWithContent('chuong-mot.pdf', $pdf);
        DB::table('categories')->where('category_code', 'ngoai-ngu')->update(['status' => 0]);
        $this->from(route('staff.books.create'))->post(route('staff.books.store'), array_replace($data, [
            'category_codes' => ['kinh-te', 'ngoai-ngu'],
        ]))->assertSessionHasErrors('category_codes.1');
        $this->assertDatabaseCount('books', 0);
    }
    $destination = $area === 'staff' ? 'staff.books.create' : 'admin.books.index';
    $this->post(route($area.'.books.store'), $data)->assertRedirect(route($destination))->assertSessionHasNoErrors();

    $bookId = DB::table('books')->where('book_code', 'sach-thu-nghiem')->value('book_id');
    $this->assertDatabaseHas('book_category', ['book_id' => $bookId, 'category_code' => 'kinh-te']);
    $this->assertDatabaseHas('book_category', ['book_id' => $bookId, 'category_code' => 'thieu-nhi']);
    $this->assertDatabaseHas('book_variants', ['book_id' => $bookId, 'isbn' => '9780306406157']);
    $images = DB::table('book_images')->where('book_id', $bookId)->orderBy('sort_order')->get();

    expect($images->pluck('sort_order')->all())->toBe([0, 1, 2])
        ->and($images->pluck('is_primary')->map(fn ($value) => (bool) $value)->all())->toBe([true, false, false]);

    foreach ($images as $bookImage) {
        expect($bookImage->image_path)->toStartWith('images/books/sach-thu-nghiem/');
        $disk->assertExists(substr($bookImage->image_path, strlen('images/books/')));
    }

    $this->get(route('home'))->assertOk()
        ->assertSee('/'.$images[0]->image_path)
        ->assertDontSee('/'.$images[1]->image_path)
        ->assertDontSee('/'.$images[2]->image_path);

    $this->post(route('logout'));
    $this->get(route('home', ['category' => 'kinh-te']))->assertOk()->assertSee('Sách thử nghiệm');
    $this->get(route('home', ['category' => 'thieu-nhi']))->assertOk()->assertSee('Sách thử nghiệm');
    $detail = $this->get(route('books.show', 'sach-thu-nghiem'))->assertOk()
        ->assertSee('data-autoplay-interval="3000"', false)
        ->assertSeeInOrder($images->pluck('image_path')->map(fn ($path) => '/'.$path)->all());

    $url = route('books.sample', 'sach-thu-nghiem');
    if ($area === 'staff') {
        $path = DB::table('books')->where('book_id', $bookId)->value('sample_pdf_path');
        $samples->assertExists($path);
        $detail->assertSeeInOrder(['href="'.$url.'"', 'Đọc thử', 'Thêm vào giỏ hàng'], false);
        $response = $this->get($url)->assertOk()->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'inline; filename=doc-thu.pdf');
        expect($response->baseResponse->getFile()->getContent())->toBe($pdf);
        $samples->delete($path);
        $this->get($url)->assertNotFound();
    } else {
        $detail->assertSee('Sách chưa có bản đọc thử')->assertDontSee($url);
        $this->get($url)->assertNotFound();
    }
})->with([
    'admin' => [3, 'admin'],
    'staff' => [2, 'staff'],
]);

it('denies staff book creation when catalog permission is revoked', function () {
    $staff = User::factory()->create(['role' => 2, 'account_status' => true]);
    DB::table('role_permissions')->where(['role' => 2, 'permission' => 'catalog'])->update(['allowed' => false]);

    $this->actingAs($staff)->get(route('staff.dashboard'))->assertOk()->assertDontSee(route('staff.books.create'), false);
    $this->get(route('staff.books.create'))->assertForbidden();
    $this->post(route('staff.books.store'))->assertForbidden();
});

it('generates a unique book code for staff without requiring a manually supplied code', function () {
    $this->seed(BookCatalogSeeder::class);
    $disk = Storage::fake('book_images');
    $staff = User::factory()->create(['role' => 2, 'account_status' => true]);
    $cover = UploadedFile::fake()->createWithContent('cover.png', file_get_contents(public_path('images/categories/sach-giao-khoa.png')));

    $this->actingAs($staff)->post(route('staff.books.store'), [
        'book_name' => 'Nhà Giả Kim',
        'author' => 'Paulo Coelho',
        'publisher' => 'BookVerse',
        'language' => 'Tiếng Việt',
        'cover_type' => 'Bìa cứng',
        'publication_year' => 2026,
        'original_price' => 150000,
        'sale_price' => 129000,
        'cover_image' => $cover,
    ])->assertRedirect(route('staff.books.create'))->assertSessionHasNoErrors()
        ->assertSessionHas('success', 'Đã thêm đầu sách. Mã sách: nha-gia-kim-2.');

    $this->assertDatabaseHas('books', ['book_code' => 'nha-gia-kim-2', 'book_name' => 'Nhà Giả Kim']);
    $disk->assertExists('nha-gia-kim-2/'.$cover->hashName());
});

it('lists and edits an existing book with multiple categories and variants', function () {
    $this->seed(BookCatalogSeeder::class);
    $admin = User::factory()->create(['role' => 3, 'account_status' => true]);
    $code = 'ban-do-bau-troi';
    $book = DB::table('books')->where('book_code', $code)->value('book_id');
    $variant = DB::table('book_variants')->where('book_id', $book)->value('variant_id');
    $second = DB::table('book_variants')->insertGetId([
        'book_id' => $book, 'sku' => 'BV-TEST-HARDCOVER', 'cover_type' => 'Bìa cứng',
        'publication_year' => 2024, 'original_price' => 150000, 'sale_price' => 100000,
    ], 'variant_id');
    DB::table('book_category')->insert(['book_id' => $book, 'category_code' => 'thieu-nhi']);

    $this->actingAs($admin)->get(route('admin.books.index'))->assertOk()
        ->assertSee('Quản lý đầu sách')
        ->assertSee(route('admin.books.create'), false)
        ->assertSee(route('admin.books.edit', $book), false)
        ->assertSee(route('admin.books.destroy', $book), false);
    $this->get(route('admin.books.edit', $book))->assertOk()
        ->assertSee('value="Bản đồ bầu trời"', false)
        ->assertSee('value="thieu-nhi" checked', false)
        ->assertSee('name="variants['.$second.'][sale_price]"', false);

    $details = [
        'book_code' => 'ma-khac',
        'book_name' => 'Bản đồ các vì sao',
        'author' => 'Linh An',
        'publisher' => 'BookVerse',
        'language' => 'Tiếng Việt',
        'status' => '1',
        'sync_categories' => '1',
        'category_codes' => ['sach-giao-khoa', 'kinh-te'],
        'variants' => [
            $variant => ['cover_type' => 'Bìa mềm', 'publication_year' => 2025, 'original_price' => 100000, 'sale_price' => 80000],
            $second => ['cover_type' => 'Bìa cứng', 'publication_year' => 2026, 'original_price' => 150000, 'sale_price' => 110000],
        ],
    ];
    $this->post(route('admin.books.update', $book), ['_method' => 'PATCH'] + $details)
        ->assertRedirect(route('admin.books.index'))->assertSessionHasNoErrors();

    $this->assertDatabaseHas('books', ['book_id' => $book, 'book_code' => $code, 'book_name' => 'Bản đồ các vì sao']);
    $this->assertDatabaseHas('book_images', ['book_id' => $book, 'image_path' => 'images/books/'.$code.'.svg']);
    $this->assertDatabaseMissing('book_category', ['book_id' => $book, 'category_code' => 'thieu-nhi']);
    $this->assertDatabaseHas('book_category', ['book_id' => $book, 'category_code' => 'kinh-te']);
    $this->assertDatabaseHas('book_category', ['book_id' => $book, 'category_code' => 'sach-giao-khoa']);
    $this->assertDatabaseHas('book_variants', ['variant_id' => $variant, 'sale_price' => 80000]);
    $this->assertDatabaseHas('book_variants', ['variant_id' => $second, 'sale_price' => 110000]);
    $this->assertDatabaseHas('admin_activity_logs', ['admin_id' => $admin->getKey(), 'action' => 'Sửa đầu sách '.$code]);
    $this->get(route('books.show', $code))->assertOk()->assertSee('Bản đồ các vì sao');

    $details['variants'][$second]['sale_price'] = 160000;
    $this->patch(route('admin.books.update', $book), $details)->assertSessionHasErrors('variants.'.$second.'.sale_price');
    $this->assertDatabaseHas('book_variants', ['variant_id' => $second, 'sale_price' => 110000]);
});

it('replaces a book cover and sample then removes uploaded files when the unsold book is deleted', function () {
    $this->seed(BookCatalogSeeder::class);
    $disk = Storage::fake('book_images');
    $samples = Storage::fake('local');
    $admin = User::factory()->create(['role' => 3, 'account_status' => true]);
    $code = 'ban-do-bau-troi';
    $book = DB::table('books')->where('book_code', $code)->first();
    $oldCover = $code.'/'.str_repeat('a', 40).'.png';
    $galleryImage = $code.'/'.str_repeat('c', 40).'.png';
    $oldSample = 'book-samples/'.str_repeat('b', 40).'.pdf';
    $disk->put($oldCover, 'old cover');
    $disk->put($galleryImage, 'supplemental image');
    $samples->put($oldSample, 'old sample');
    DB::table('books')->where('book_id', $book->book_id)->update(['sample_pdf_path' => $oldSample]);
    DB::table('book_images')->where('book_id', $book->book_id)->update(['image_path' => 'images/books/'.$oldCover]);
    DB::table('book_images')->insert(['book_id' => $book->book_id, 'image_path' => 'images/books/'.$galleryImage, 'sort_order' => 1]);
    $image = UploadedFile::fake()->createWithContent('cover.png', file_get_contents(public_path('images/categories/sach-giao-khoa.png')));
    $sample = UploadedFile::fake()->createWithContent('preview.pdf', "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF\n");

    $this->actingAs($admin)->post(route('admin.books.update', $book->book_id), [
        '_method' => 'PATCH',
        'book_name' => $book->book_name, 'author' => $book->author, 'publisher' => $book->publisher,
        'language' => $book->language, 'status' => '1', 'sync_categories' => '1',
        'cover_image' => $image, 'sample_pdf' => $sample,
    ])->assertRedirect(route('admin.books.index'))->assertSessionHasNoErrors();

    $newCover = $code.'/'.$image->hashName();
    $newSample = 'book-samples/'.$sample->hashName();
    $disk->assertExists([$newCover, $galleryImage]);
    $disk->assertMissing($oldCover);
    $samples->assertExists($newSample);
    $samples->assertMissing($oldSample);
    $this->assertDatabaseMissing('book_category', ['book_id' => $book->book_id]);

    $this->delete(route('admin.books.destroy', $book->book_id))->assertRedirect(route('admin.books.index'));

    $this->assertDatabaseMissing('books', ['book_id' => $book->book_id]);
    $this->assertDatabaseMissing('book_variants', ['book_id' => $book->book_id]);
    $this->assertDatabaseMissing('book_images', ['book_id' => $book->book_id]);
    $this->assertDatabaseHas('admin_activity_logs', ['admin_id' => $admin->getKey(), 'action' => 'Xóa đầu sách '.$code]);
    $disk->assertMissing([$newCover, $galleryImage]);
    $samples->assertMissing($newSample);
    $this->get(route('books.show', $code))->assertNotFound();
});

it('takes a purchased book off sale while preserving its order and review', function () {
    $this->seed(BookCatalogSeeder::class);
    $admin = User::factory()->create(['role' => 3, 'account_status' => true]);
    $customer = User::factory()->create();
    $code = 'ban-do-bau-troi';
    $book = DB::table('books')->where('book_code', $code)->value('book_id');
    $order = (string) Str::ulid();
    DB::table('orders')->insert([
        'order_code' => $order, 'customer_id' => $customer->getKey(), 'shipping_address' => '12 Nguyễn Huệ',
        'subtotal' => 85000, 'shipping' => 0, 'discount' => 0, 'total' => 85000,
        'status' => 'completed', 'received_at' => now(),
    ]);
    DB::table('order_books')->insert(['order_code' => $order, 'book_id' => $book]);
    DB::table('book_reviews')->insert(['order_code' => $order, 'book_id' => $book, 'customer_id' => $customer->getKey(), 'stars' => 5]);

    $this->actingAs($admin)->delete(route('admin.books.destroy', $book))
        ->assertRedirect(route('admin.books.index'))
        ->assertSessionHas('success', 'Đã ngừng kinh doanh đầu sách để giữ lịch sử đơn hàng và đánh giá.');

    $this->assertDatabaseHas('books', ['book_id' => $book, 'status' => 0]);
    $this->assertDatabaseHas('order_books', ['order_code' => $order, 'book_id' => $book]);
    $this->assertDatabaseHas('book_reviews', ['order_code' => $order, 'book_id' => $book, 'stars' => 5]);
    $this->assertDatabaseHas('admin_activity_logs', ['admin_id' => $admin->getKey(), 'action' => 'Ngừng kinh doanh đầu sách '.$code]);
    $this->get(route('books.show', $code))->assertNotFound();
});

it('restricts admin book management to admins', function () {
    $staff = User::factory()->create(['role' => 2, 'account_status' => true]);

    $this->actingAs($staff)->get(route('admin.books.index'))->assertForbidden();
    $this->get(route('admin.books.edit', 1))->assertForbidden();
    $this->patch(route('admin.books.update', 1))->assertForbidden();
    $this->delete(route('admin.books.destroy', 1))->assertForbidden();
});

it('rejects a non-PDF sample even when the filename ends in pdf', function () {
    $staff = User::factory()->create(['role' => 2, 'account_status' => true]);
    $text = UploadedFile::fake()->createWithContent('sample.txt', 'This is plain text.');
    $this->actingAs($staff)->post(route('staff.books.store'), [
        'sample_pdf' => new UploadedFile($text->getPathname(), 'sample.pdf', 'application/pdf', test: true),
    ])->assertSessionHasErrors('sample_pdf');
    $this->assertDatabaseCount('books', 0);
});
