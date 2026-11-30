<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

it('stores the cover and supplemental images under the book code and displays them on the storefront', function (int $role, string $area) {
    $disk = Storage::fake('book_images');
    $user = User::factory()->create(['role' => $role, 'account_status' => true]);
    $image = fn (string $name) => UploadedFile::fake()->createWithContent(
        $name, file_get_contents(public_path('images/categories/sach-giao-khoa.png')),
    );

    $form = $this->actingAs($user)->get(route($area.'.books.create'))->assertOk()
        ->assertSee('name="cover_image"', false)
        ->assertSee('name="additional_images[]"', false);

    if ($area === 'staff') {
        $form->assertSee('aria-label="Điều hướng nhân viên"', false)
            ->assertSee('href="'.route('staff.dashboard', ['view' => 'catalog']).'"', false)
            ->assertSee('staff-assets/navigation.js', false);
    }

    $this->post(route($area.'.books.store'), [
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
    ])->assertRedirect(route($area.'.books.create'))->assertSessionHasNoErrors();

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

    $this->get(route('books.show', 'sach-thu-nghiem'))->assertOk()
        ->assertSee('data-autoplay-interval="3000"', false)
        ->assertSeeInOrder($images->pluck('image_path')->map(fn ($path) => '/'.$path)->all());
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
