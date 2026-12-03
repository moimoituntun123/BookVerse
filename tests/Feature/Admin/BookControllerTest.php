<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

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
        ->assertSee('name="additional_images[]"', false)
        ->assertSee('name="sample_pdf" accept=".pdf,application/pdf"', false);

    if ($area === 'staff') {
        $form->assertSee('aria-label="Điều hướng nhân viên"', false)
            ->assertSee('href="'.route('staff.dashboard', ['view' => 'catalog']).'"', false)
            ->assertSee('staff-assets/navigation.js', false);
    }

    $data = [
        'book_code' => 'sach-thu-nghiem',
        'book_name' => 'Sách thử nghiệm',
        'author' => 'BookVerse',
        'publisher' => 'BookVerse',
        'language' => 'Tiếng Việt',
        'cover_type' => 'Bìa mềm',
        'publication_year' => 2026,
        'original_price' => 100000,
        'sale_price' => 90000,
        'cover_image' => $image('cover.png'),
        'additional_images' => [$image('page-one.png'), $image('page-two.png')],
    ];
    $pdf = "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF\n";
    if ($area === 'staff') {
        $data['sample_pdf'] = UploadedFile::fake()->createWithContent('chuong-mot.pdf', $pdf);
    }
    $this->post(route($area.'.books.store'), $data)->assertRedirect(route($area.'.books.create'))->assertSessionHasNoErrors();

    $bookId = DB::table('books')->where('book_code', 'sach-thu-nghiem')->value('book_id');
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

    $this->actingAs($staff)->get(route('staff.dashboard'))->assertOk()->assertDontSee('data-book-create-url', false);
    $this->get(route('staff.books.create'))->assertForbidden();
    $this->post(route('staff.books.store'))->assertForbidden();
});

it('rejects a non-PDF sample even when the filename ends in pdf', function () {
    $staff = User::factory()->create(['role' => 2, 'account_status' => true]);
    $text = UploadedFile::fake()->createWithContent('sample.txt', 'This is plain text.');
    $this->actingAs($staff)->post(route('staff.books.store'), [
        'sample_pdf' => new UploadedFile($text->getPathname(), 'sample.pdf', 'application/pdf', test: true),
    ])->assertSessionHasErrors('sample_pdf');
    $this->assertDatabaseCount('books', 0);
});
