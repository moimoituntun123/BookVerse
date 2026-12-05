<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

function posBook(int $stock = 3): array
{
    $bookId = \Illuminate\Support\Facades\DB::table('books')->insertGetId([
        'book_code' => 'pos-book-'.Str::lower(Str::random(8)), 'book_name' => 'POS Book',
        'author' => 'Author', 'publisher' => 'BookVerse', 'language' => 'Tiếng Việt', 'status' => 1,
    ], 'book_id');
    $variantId = \Illuminate\Support\Facades\DB::table('book_variants')->insertGetId([
        'book_id' => $bookId, 'sku' => 'POS-'.Str::upper(Str::random(8)), 'cover_type' => 'Bìa mềm',
        'publication_year' => 2026, 'original_price' => 100000, 'sale_price' => 90000,
        'stock_quantity' => $stock, 'status' => 1,
    ], 'variant_id');

    return [$bookId, $variantId];
}

it('allows staff to sell books with server-side price and stock checks', function () {
    $staff = User::factory()->create(['role' => 2, 'account_status' => true]);
    [$bookId, $variantId] = posBook(2);
    $token = Str::random(32);

    $this->actingAs($staff)->get(route('staff.pos.search', ['code' => \Illuminate\Support\Facades\DB::table('book_variants')->where('variant_id', $variantId)->value('sku')]))->assertOk();
    $response = $this->actingAs($staff)->post(route('staff.pos.store'), [
        'pos_token' => $token, 'cash_received' => 200000, 'discount' => 10000,
        'lines' => [['variant_id' => $variantId, 'quantity' => 2]],
    ]);

    $code = \Illuminate\Support\Facades\DB::table('orders')->value('order_code');
    $response->assertRedirect(route('staff.pos.invoice', $code));
    $this->assertDatabaseHas('orders', ['order_code' => $code, 'staff_id' => $staff->getKey(), 'total' => 170000, 'change_amount' => 30000]);
    $this->assertDatabaseHas('book_variants', ['variant_id' => $variantId, 'stock_quantity' => 0]);
    $this->assertDatabaseHas('order_books', ['order_code' => $code, 'book_id' => $bookId]);

    $this->actingAs($staff)->post(route('staff.pos.store'), [
        'pos_token' => $token, 'cash_received' => 200000, 'lines' => [['variant_id' => $variantId, 'quantity' => 2]],
    ])->assertRedirect(route('staff.pos.invoice', $code));
    expect(\Illuminate\Support\Facades\DB::table('orders')->count())->toBe(1);
});

it('rejects staff sales that exceed stock and blocks other roles', function () {
    $staff = User::factory()->create(['role' => 2, 'account_status' => true]);
    $customer = User::factory()->create(['role' => 1, 'account_status' => true]);
    [, $variantId] = posBook(1);

    $this->actingAs($staff)->post(route('staff.pos.store'), [
        'pos_token' => Str::random(32), 'cash_received' => 90000,
        'lines' => [['variant_id' => $variantId, 'quantity' => 2]],
    ])->assertSessionHasErrors('lines');
    expect(\Illuminate\Support\Facades\DB::table('orders')->count())->toBe(0);
    $this->actingAs($customer)->get(route('staff.pos.create'))->assertForbidden();
});
