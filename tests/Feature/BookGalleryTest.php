<?php

use Database\Seeders\BookCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(BookCatalogSeeder::class);
});

it('renders a static cover when a book has only one image', function () {
    $response = $this->get(route('books.show', 'thoi-quen-nguyen-tu'));

    $response->assertOk()
        ->assertSee('/images/books/thoi-quen-nguyen-tu.svg')
        ->assertDontSee('data-autoplay-interval', false)
        ->assertDontSee('data-gallery-image', false)
        ->assertDontSee('data-gallery-next', false)
        ->assertDontSee('data-gallery-thumbnail', false);
});

it('shows database book images in an autoplaying slider', function () {
    $galleryImages = [
        'nha-gia-kim-oasis.svg',
        'nha-gia-kim-journey.svg',
        'nha-gia-kim-gallery-03.svg',
        'nha-gia-kim-gallery-04.svg',
        'nha-gia-kim-gallery-05.svg',
        'nha-gia-kim-gallery-06.svg',
        'nha-gia-kim-gallery-07.svg',
        'nha-gia-kim-gallery-08.svg',
        'nha-gia-kim-gallery-09.svg',
        'nha-gia-kim-gallery-10.svg',
    ];
    $bookId = DB::table('books')->where('book_code', 'nha-gia-kim')->value('book_id');
    foreach ($galleryImages as $index => $image) {
        DB::table('book_images')->insert([
            'book_id' => $bookId,
            'image_path' => 'images/books/'.$image,
            'sort_order' => $index + 1,
        ]);
    }

    $response = $this->get(route('books.show', 'nha-gia-kim'));

    $response->assertOk()
        ->assertSee('data-autoplay-interval="3000"', false)
        ->assertSee('data-gallery-prev', false)
        ->assertSee('data-gallery-next', false)
        ->assertSee('aria-label="Xem ảnh 11"', false);

    foreach (['nha-gia-kim.svg', ...$galleryImages] as $image) {
        $response->assertSee('/images/books/'.$image);
    }

    expect(substr_count($response->getContent(), 'data-gallery-image'))->toBe(11);
});
