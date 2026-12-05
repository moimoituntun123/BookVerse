<?php

use App\Models\User;
use Database\Seeders\BookCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(BookCatalogSeeder::class);
});

it('lists database books by every assigned category and opens their detail page', function () {
    $bookId = DB::table('books')->where('book_code', 'ban-do-bau-troi')->value('book_id');
    DB::table('book_category')->insert(['book_id' => $bookId, 'category_code' => 'thieu-nhi']);

    $this->get(route('home', ['category' => 'sach-giao-khoa']))
        ->assertOk()
        ->assertSee('Bản đồ bầu trời')
        ->assertSee('/images/books/ban-do-bau-troi.svg')
        ->assertDontSee('Căn nhà cuối hẻm');

    $this->get(route('home', ['category' => 'thieu-nhi', 'q' => 'ban do']))
        ->assertOk()
        ->assertSee('Bản đồ bầu trời');

    $this->get(route('books.show', 'ban-do-bau-troi'))->assertOk()->assertSee('Bản đồ bầu trời');
    $variantId = DB::table('book_variants')->where('book_id', $bookId)->value('variant_id');
    $this->post(route('cart.add', 'ban-do-bau-troi'), ['quantity' => 1])
        ->assertRedirect(route('cart'))->assertSessionHas('bookverse_cart.ban-do-bau-troi~'.$variantId, 1);
});

it('stores an admin category image and uses its filename on the home page', function () {
    Storage::fake('category_images');
    $admin = User::factory()->create(['role' => 3, 'account_status' => true]);
    $image = UploadedFile::fake()->createWithContent('cover.png', file_get_contents(public_path('images/categories/sach-giao-khoa.png')));

    $this->actingAs($admin)->get(route('admin.categories.index'))->assertOk()
        ->assertSee('Quản lý danh mục')
        ->assertSee('Sách giáo khoa')
        ->assertSee(route('admin.categories.create'), false)
        ->assertSee(route('admin.categories.edit', 'sach-giao-khoa'), false)
        ->assertSee(route('admin.categories.destroy', 'sach-giao-khoa'), false)
        ->assertSee('aria-label="Điều hướng quản trị"', false)
        ->assertSee('admin-assets/navigation.js', false)
        ->assertSee('href="'.route('admin.dashboard', ['view' => 'users']).'"', false)
        ->assertSee('aria-current="page"', false)
        ->assertDontSee('admin-assets/dashboard.js', false);

    $this->get(route('admin.categories.create'))->assertOk()->assertSee('multipart/form-data');

    $this->post(route('admin.categories.store'), [
        'category_code' => 'nghe-thuat',
        'category_name' => 'Sách nghệ thuật',
        'status' => '1',
        'image' => $image,
    ])->assertRedirect(route('admin.categories.index'))->assertSessionHasNoErrors();

    $filename = DB::table('categories')->where('category_code', 'nghe-thuat')->value('image_name');
    $this->assertDatabaseHas('admin_activity_logs', ['admin_id' => $admin->getKey(), 'action' => 'Thêm danh mục nghe-thuat']);
    expect($filename)->toBe($image->hashName());
    Storage::disk('category_images')->assertExists($filename);

    $this->get(route('home'))->assertOk()
        ->assertSee(asset('images/categories/'.$filename), false);
});

it('updates category details and retains its image and book links when no replacement is uploaded', function () {
    $admin = User::factory()->create(['role' => 3, 'account_status' => true]);
    $code = 'sach-giao-khoa';
    $bookId = DB::table('books')->where('book_code', 'ban-do-bau-troi')->value('book_id');

    $this->actingAs($admin)->get(route('admin.categories.edit', $code))
        ->assertOk()
        ->assertSee('value="Sách giáo khoa"', false)
        ->assertSee(asset('images/categories/sach-giao-khoa.png'), false);

    $this->patch(route('admin.categories.update', $code), [
        'category_code' => 'ma-khac',
        'category_name' => 'Sách học tập',
        'status' => '0',
        'description' => 'Sách dành cho học sinh.',
    ])->assertRedirect(route('admin.categories.index'))->assertSessionHasNoErrors();

    $this->assertDatabaseHas('categories', [
        'category_code' => $code,
        'category_name' => 'Sách học tập',
        'description' => 'Sách dành cho học sinh.',
        'status' => 0,
        'image_name' => 'sach-giao-khoa.png',
    ]);
    $this->assertDatabaseHas('book_category', ['book_id' => $bookId, 'category_code' => $code]);
    $this->assertDatabaseHas('admin_activity_logs', ['admin_id' => $admin->getKey(), 'action' => 'Sửa danh mục '.$code]);
    $this->get(route('home'))->assertOk()->assertDontSee('Sách học tập');
});

it('replaces an uploaded category image and removes the old upload', function () {
    $disk = Storage::fake('category_images');
    $admin = User::factory()->create(['role' => 3, 'account_status' => true]);
    $code = 'sach-giao-khoa';
    $oldImage = str_repeat('a', 40).'.png';
    $disk->put($oldImage, 'old upload');
    DB::table('categories')->where('category_code', $code)->update(['image_name' => $oldImage]);
    $image = UploadedFile::fake()->createWithContent('cover.png', file_get_contents(public_path('images/categories/sach-giao-khoa.png')));

    $this->actingAs($admin)->patch(route('admin.categories.update', $code), [
        'category_name' => 'Sách giáo khoa',
        'status' => '1',
        'image' => $image,
    ])->assertRedirect(route('admin.categories.index'))->assertSessionHasNoErrors();

    $this->assertDatabaseHas('categories', ['category_code' => $code, 'image_name' => $image->hashName()]);
    $disk->assertExists($image->hashName());
    $disk->assertMissing($oldImage);
});

it('deletes a category and its uploaded image while preserving its assigned books', function () {
    $disk = Storage::fake('category_images');
    $admin = User::factory()->create(['role' => 3, 'account_status' => true]);
    $code = 'sach-giao-khoa';
    $bookId = DB::table('books')->where('book_code', 'ban-do-bau-troi')->value('book_id');
    $image = str_repeat('a', 40).'.png';
    $disk->put($image, 'old upload');
    DB::table('categories')->where('category_code', $code)->update(['image_name' => $image]);
    DB::table('book_category')->insert(['book_id' => $bookId, 'category_code' => 'thieu-nhi']);

    $this->actingAs($admin)->delete(route('admin.categories.destroy', $code))
        ->assertRedirect(route('admin.categories.index'))
        ->assertSessionHas('success');

    $this->assertDatabaseMissing('categories', ['category_code' => $code]);
    $this->assertDatabaseMissing('book_category', ['category_code' => $code]);
    $this->assertDatabaseHas('book_category', ['book_id' => $bookId, 'category_code' => 'thieu-nhi']);
    $this->assertDatabaseHas('books', ['book_id' => $bookId]);
    $this->assertDatabaseHas('admin_activity_logs', ['admin_id' => $admin->getKey(), 'action' => 'Xóa danh mục '.$code]);
    $disk->assertMissing($image);
    $this->get(route('admin.categories.edit', $code))->assertNotFound();
    $this->delete(route('admin.categories.destroy', $code))->assertNotFound();
});

it('protects category management from non-admin users', function () {
    $user = User::factory()->create(['role' => 2, 'account_status' => true]);
    $code = 'sach-giao-khoa';

    $this->actingAs($user)->get(route('admin.categories.index'))->assertForbidden();
    $this->get(route('admin.categories.edit', $code))->assertForbidden();
    $this->patch(route('admin.categories.update', $code))->assertForbidden();
    $this->delete(route('admin.categories.destroy', $code))->assertForbidden();

    $this->assertDatabaseHas('categories', ['category_code' => $code]);
});

it('rejects category uploads from customers and rejects non-image files from admins', function () {
    Storage::fake('category_images');
    $customer = User::factory()->create(['role' => 1, 'account_status' => true]);
    $admin = User::factory()->create(['role' => 3, 'account_status' => true]);
    $invalidFile = UploadedFile::fake()->createWithContent('cover.png', 'invalid image content');

    $this->actingAs($customer)->post(route('admin.categories.store'))->assertForbidden();
    $this->actingAs($admin)->post(route('admin.categories.store'), [
        'category_code' => 'nghe-thuat',
        'category_name' => 'Sách nghệ thuật',
        'status' => '1',
        'image' => new UploadedFile($invalidFile->getPathname(), 'cover.png', test: true),
    ])->assertSessionHasErrors('image');

    $this->assertDatabaseMissing('categories', ['category_code' => 'nghe-thuat']);
    expect(Storage::disk('category_images')->allFiles())->toBeEmpty();
});

it('shows active database categories and hides inactive category links on the home page', function () {
    DB::table('categories')->where('category_code', 'ngoai-ngu')->update(['status' => 0]);
    DB::table('categories')->insert([
        ['category_code' => 'nghe-thuat', 'category_name' => 'Sách nghệ thuật', 'status' => 1],
        ['category_code' => 'bi-an', 'category_name' => 'Sách bí ẩn', 'status' => 0],
    ]);

    $this->get(route('home'))->assertOk()
        ->assertSee('Sách nghệ thuật')
        ->assertSee(route('home', ['category' => 'nghe-thuat']), false)
        ->assertDontSee('Sách bí ẩn')
        ->assertDontSee(route('home', ['category' => 'ngoai-ngu']), false);
});

it('does not list books when a closed category is requested directly', function () {
    DB::table('categories')->where('category_code', 'sach-lich-su')->update(['status' => 0]);

    $this->get(route('home', ['category' => 'sach-lich-su']))->assertOk()
        ->assertSee('Không tìm thấy sách phù hợp')
        ->assertDontSee('Sapiens: Lược Sử Loài Người');
});

it('renders six categories at a time and keeps the remaining categories in order', function () {
    $response = $this->get(route('home'));

    $response->assertOk()
        ->assertSeeInOrder([
            'sach-giao-khoa.png',
            'Sách giáo khoa',
            'sach-lich-su.jpg',
            'Sách lịch sử',
            'sach-kinh-di.jpg',
            'Sách kinh dị',
            'sach-kinh-te.png',
            'Sách kinh tế',
            'sach-tam-ly-ki-nang.jpg',
            'Tâm lý kĩ năng',
            'sach-ngoai-ngu.jpg',
            'Góc ngoại ngữ',
            'sach-thieu-nhi.jpg',
            'Sách thiếu nhi',
        ])
        ->assertSee('data-carousel-prev aria-controls="category-pages"', false)
        ->assertSee('data-carousel-next aria-controls="category-pages"', false);

    $document = new DOMDocument;
    $document->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
    $xpath = new DOMXPath($document);

    expect($xpath->evaluate('count(//*[@id="category-pages"]/*[not(@hidden)]//a)'))->toBe(6.0)
        ->and($xpath->evaluate('count(//*[@id="category-pages"]/*[@hidden]//a)'))->toBe(1.0);
});

it('omits category navigation when only six categories are open', function () {
    DB::table('categories')->where('category_code', 'thieu-nhi')->update(['status' => 0]);

    $this->get(route('home'))->assertOk()
        ->assertDontSee('data-carousel-prev aria-controls="category-pages"', false)
        ->assertDontSee('data-carousel-next aria-controls="category-pages"', false);
});

it('renders independent navigation and five visible books for both homepage book carousels', function () {
    $response = $this->get(route('home'))->assertOk();
    $document = new DOMDocument;
    $document->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
    $xpath = new DOMXPath($document);

    foreach (['sale-book-pages', 'suggested-book-pages'] as $id) {
        $response->assertSee('data-carousel-prev aria-controls="'.$id.'"', false)
            ->assertSee('data-carousel-next aria-controls="'.$id.'"', false);

        $pages = '//*[@id="'.$id.'"]/*';
        expect($xpath->evaluate('count('.$pages.'[not(@hidden)]//article)'))->toBe(5.0)
            ->and($xpath->evaluate('count('.$pages.'[@hidden]//article)'))->toBeGreaterThan(0);
    }
});

it('shows real book covers in the banners and links to the foreign language category', function () {
    $response = $this->get(route('home'));

    $response->assertOk()
        ->assertSee('GÓC NGOẠI NGỮ')
        ->assertSee('Sách học tiếng Anh')
        ->assertSee(route('home', ['category' => 'ngoai-ngu']), false);

    $content = $response->getContent();

    foreach ([
        'hero-psychology.jpg',
        'banner-economics.png',
        'banner-foreign-language.jpg',
    ] as $image) {
        expect(substr_count($content, 'src="'.asset('images/banners/'.$image).'"'))->toBe(1);
    }

    $bannerContent = strstr($content, '<section id="danh-muc"', true);

    expect($bannerContent)->not->toContain('/images/books/conan-tap-1.svg');
});

it('omits the lower literature and skills banners from the home page', function () {
    $response = $this->get(route('home'));

    $response->assertOk()
        ->assertDontSee('Góc văn học')
        ->assertDontSee('Tủ sách kỹ năng');
});

it('filters books using the updated history and psychology categories', function () {
    $historyResponse = $this->get(route('home', ['category' => 'sach-lich-su']));

    $historyResponse->assertOk()
        ->assertSee('Sapiens: Lược Sử Loài Người')
        ->assertDontSee('Thói Quen Nguyên Tử');

    $psychologyResponse = $this->get(route('home', ['category' => 'tam-ly-ki-nang']));

    $psychologyResponse->assertOk()
        ->assertSee('Thói Quen Nguyên Tử')
        ->assertSee('Tư Duy Nhanh Và Chậm')
        ->assertDontSee('Sapiens: Lược Sử Loài Người');
});
