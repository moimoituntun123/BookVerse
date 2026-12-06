<?php

use App\Models\User;
use Database\Seeders\BookCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

it('ranks best sellers by completed copies across variants, channels and older invoices', function () {
    $this->seed(BookCatalogSeeder::class);
    $this->get(route('home'))->assertOk()->assertSee('Chưa có dữ liệu bán hàng.')->assertSee('Đã bán 0 cuốn');

    $variants = DB::table('book_variants')->join('books', 'books.book_id', '=', 'book_variants.book_id')
        ->orderBy('book_variants.variant_id')->limit(3)
        ->get(['book_variants.variant_id', 'books.book_id', 'books.book_code', 'books.book_name']);
    [$first, $second, $legacy] = $variants->all();
    DB::table('book_variants')->where('variant_id', $first->variant_id)
        ->update(['stock_on_hand' => 11, 'stock_reserved' => 2]);
    $otherEdition = DB::table('book_variants')->insertGetId([
        'book_id' => $first->book_id, 'sku' => 'BOOK-SALES-HARDCOVER', 'cover_type' => 'Bìa cứng',
        'publication_year' => 2025, 'original_price' => 120000, 'sale_price' => 110000,
    ], 'variant_id');
    $customer = User::factory()->create();
    $staff = User::factory()->create(['role' => 2]);

    foreach ([
        ['completed', [[$first->variant_id, 4], [$otherEdition, 3]], false],
        ['completed', [[$second->variant_id, 5]], true],
        ['completed', [], false],
        ['pending', [[$second->variant_id, 50]], false],
        ['shipping', [[$second->variant_id, 50]], false],
        ['canceled', [[$second->variant_id, 50]], false],
        ['returned', [[$second->variant_id, 50]], false],
    ] as [$status, $items, $atCounter]) {
        $code = (string) Str::ulid();
        DB::table('orders')->insert([
            'order_code' => $code, 'customer_id' => $atCounter ? null : $customer->getKey(),
            'staff_id' => $atCounter ? $staff->getKey() : null, 'pos_token' => $atCounter ? 'sales-test' : null,
            'shipping_address' => 'BookVerse', 'subtotal' => 100000, 'shipping' => 0,
            'discount' => 0, 'total' => 100000, 'status' => $status,
        ]);

        foreach ($items as [$variantId, $quantity]) {
            DB::table('order_inventory_items')->insert([
                'order_code' => $code, 'variant_id' => $variantId, 'quantity' => $quantity,
            ]);
        }

        if ($status === 'completed' && ($items === [] || $atCounter)) {
            $snapshotBook = $atCounter ? $second : $legacy;
            DB::table('checkout_invoices')->insert([
                'invoice_code' => $code, 'customer_id' => $atCounter ? null : $customer->getKey(),
                'recipient_name' => 'Khách hàng', 'phone_number' => '0912345678', 'shipping_address' => 'BookVerse',
                'items' => json_encode([['title' => $snapshotBook->book_name, 'quantity' => $atCounter ? 5 : 6]], JSON_THROW_ON_ERROR),
                'subtotal' => 100000, 'shipping' => 0, 'discount' => 0, 'total' => 100000,
            ]);
        }
    }

    $response = $this->get(route('home'))->assertOk()->assertDontSee('Chưa có dữ liệu bán hàng.');
    expect($response->viewData('bestBooks')->pluck('slug')->all())
        ->toBe([$first->book_code, $legacy->book_code, $second->book_code]);
    $this->get(route('home', ['q' => $first->book_name]))->assertOk()
        ->assertSeeInOrder(['Còn 9 cuốn', 'Đã bán 7 cuốn']);
});
