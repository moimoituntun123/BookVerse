<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

function posBook(int $stock, int $reserved = 0): array
{
    $bookId = DB::table('books')->insertGetId([
        'book_code' => 'pos-book-'.Str::lower(Str::random(8)), 'book_name' => 'POS Book',
        'author' => 'Author', 'publisher' => 'BookVerse', 'language' => 'Tiếng Việt', 'status' => 1,
    ], 'book_id');
    $variantId = DB::table('book_variants')->insertGetId([
        'book_id' => $bookId, 'sku' => 'POS-'.Str::upper(Str::random(8)), 'cover_type' => 'Bìa mềm',
        'publication_year' => 2026, 'original_price' => 100000, 'sale_price' => 90000,
        'stock_on_hand' => $stock, 'stock_reserved' => $reserved, 'status' => 1,
    ], 'variant_id');

    return [$bookId, $variantId];
}

it('allows staff to sell books with server-side price and stock checks', function () {
    $staff = User::factory()->create(['role' => 2, 'account_status' => true]);
    [$bookId, $variantId] = posBook(3, reserved: 1);
    $token = Str::random(32);
    $sku = DB::table('book_variants')->where('variant_id', $variantId)->value('sku');

    $this->actingAs($staff)->get(route('staff.pos.create'))->assertOk()
        ->assertSee('staff-assets/pos.js')->assertSee(route('staff.inventory.index'), false)->assertSee(route('staff.orders.index'), false);
    $this->get(route('staff.pos.search', ['code' => $sku]))->assertOk()->assertJsonPath('stock', 2);
    $response = $this->actingAs($staff)->post(route('staff.pos.store'), [
        'pos_token' => $token, 'cash_received' => 200000, 'discount' => 10000,
        'lines' => [['variant_id' => $variantId, 'quantity' => 2]],
    ]);

    $code = DB::table('orders')->value('order_code');
    $response->assertRedirect(route('staff.pos.invoice', $code));
    $this->assertDatabaseHas('orders', ['order_code' => $code, 'staff_id' => $staff->getKey(), 'total' => 170000, 'change_amount' => 30000]);
    $this->assertDatabaseHas('book_variants', ['variant_id' => $variantId, 'stock_on_hand' => 1, 'stock_reserved' => 1]);
    $this->assertDatabaseHas('order_books', ['order_code' => $code, 'book_id' => $bookId]);
    $this->assertDatabaseHas('inventory_movements', ['order_code' => $code, 'sku' => $sku, 'direction' => 'out', 'quantity' => 2]);
    $this->get(route('staff.pos.invoice', $code))->assertOk()->assertSee('Hóa đơn bán hàng');

    $this->actingAs($staff)->post(route('staff.pos.store'), [
        'pos_token' => $token, 'cash_received' => 200000, 'lines' => [['variant_id' => $variantId, 'quantity' => 2]],
    ])->assertRedirect(route('staff.pos.invoice', $code));
    $this->assertDatabaseCount('orders', 1);
    $this->assertDatabaseCount('inventory_movements', 1);
});

it('lists previously saved counter sales and opens their invoices only for the selling staff member', function () {
    $staff = User::factory()->create(['role' => 2, 'account_status' => true]);
    $otherStaff = User::factory()->create(['role' => 2, 'account_status' => true]);
    $code = (string) Str::ulid();
    $amounts = ['subtotal' => 90000, 'shipping' => 0, 'discount' => 0, 'total' => 90000];
    DB::table('orders')->insert($amounts + [
        'order_code' => $code, 'pos_token' => Str::random(32), 'customer_id' => null, 'staff_id' => $staff->getKey(),
        'shipping_address' => 'Bán trực tiếp tại quầy', 'payment_method' => 'cash', 'status' => 'completed',
        'cash_received' => 100000, 'change_amount' => 10000,
    ]);
    DB::table('checkout_invoices')->insert($amounts + [
        'invoice_code' => $code, 'customer_id' => null, 'recipient_name' => 'Khách mua tại quầy',
        'shipping_address' => 'Bán trực tiếp tại quầy',
        'items' => json_encode([['title' => 'Sách bán tại quầy', 'sku' => 'POS-LEGACY', 'quantity' => 1, 'unit_price' => 90000, 'line_total' => 90000]], JSON_THROW_ON_ERROR),
    ]);
    $history = route('staff.orders.index', ['scope' => 'counter', 'q' => $code]);
    $invoice = route('staff.pos.invoice', $code);

    $this->actingAs($staff)->get($history)->assertOk()
        ->assertSee('Tổng quan đơn hàng')->assertSee('Sách bán tại quầy × 1')->assertSee('Tiền mặt tại quầy')
        ->assertSee('Hoàn thành')->assertSee($invoice, false);
    $this->get(route('staff.orders.index'))->assertOk()->assertSee($invoice, false);
    $this->get(route('staff.dashboard'))->assertOk()->assertSee($invoice, false);
    $this->get(route('staff.orders.index', ['scope' => 'delivery']))->assertOk()->assertDontSee($code);
    $this->get(route('staff.orders.show', $code))->assertRedirect($invoice);
    $this->get($invoice)->assertOk()->assertSee('Sách bán tại quầy');

    $this->actingAs($otherStaff)->get(route('staff.orders.index', ['scope' => 'counter']))->assertOk()->assertDontSee($code);
    $this->get(route('staff.orders.show', $code))->assertNotFound();
    $this->get($invoice)->assertNotFound();
});

it('rejects staff sales that exceed stock and blocks other roles', function () {
    $staff = User::factory()->create(['role' => 2, 'account_status' => true]);
    $customer = User::factory()->create(['role' => 1, 'account_status' => true]);
    [, $variantId] = posBook(2, reserved: 1);

    $this->actingAs($staff)->post(route('staff.pos.store'), [
        'pos_token' => Str::random(32), 'cash_received' => 90000,
        'lines' => [['variant_id' => $variantId, 'quantity' => 2]],
    ])->assertSessionHasErrors('lines');
    $this->assertDatabaseCount('orders', 0);
    $this->actingAs($customer)->get(route('staff.pos.create'))->assertForbidden();

    DB::table('role_permissions')->where(['role' => 2, 'permission' => 'orders'])->update(['allowed' => false]);
    $this->actingAs($staff)->get(route('staff.pos.create'))->assertForbidden();
    $this->post(route('staff.pos.store'))->assertForbidden();
});
