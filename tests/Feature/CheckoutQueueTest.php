<?php

use App\Models\User;
use App\Support\CheckoutQueue;
use App\Support\ShoppingCart;
use Database\Seeders\BookCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

function queueTestBook(string $code, User $customer, stdClass $variant, ?string $coupon = null): int
{
    if (! CheckoutQueue::find($code, $customer->getKey())) {
        ShoppingCart::add($customer->getKey(), $variant->variant_id, 1, '99000');
    }

    return CheckoutQueue::enqueue($code, $customer->getKey(), [
        'name' => $customer->name, 'phone_number' => '0912345678', 'address' => 'BookVerse', 'payment_method' => 'cod',
    ], [
        'items' => collect([[
            'book' => ['title' => 'Nhà Giả Kim', 'price' => 99000],
            'variant' => $variant,
            'quantity' => 1,
            'lineTotal' => 99000,
        ]]),
        'coupon' => $coupon,
        'subtotal' => 99000,
        'discount' => $coupon ? 9900 : 0,
        'shipping' => 30000,
        'total' => $coupon ? 119100 : 129000,
    ]);
}

it('rejects a price change while an order is queued and rolls back cart consumption', function () {
    $this->seed(BookCatalogSeeder::class);
    $customer = User::factory()->create();
    $book = DB::table('book_variants')->where('sku', 'BV-DEMO-NHA-GIA-KIM');
    $book->update(['stock_on_hand' => 1]);
    $variant = $book->first();
    $variant->label = $variant->cover_type;
    $code = (string) Str::ulid();
    $position = queueTestBook($code, $customer, $variant);

    $book->update(['sale_price' => 110000]);
    CheckoutQueue::processThrough($position);

    $this->assertDatabaseMissing('orders', ['order_code' => $code]);
    $this->assertDatabaseMissing('checkout_invoices', ['invoice_code' => $code]);
    $this->assertDatabaseHas('cart_items', ['variant_id' => $variant->variant_id, 'quantity' => 1]);
    expect(CheckoutQueue::find($code, $customer->getKey())->errors)->toContain('"price"');
});

it('enforces remaining voucher uses and single use per account when processing competing quotes', function (int $quantity, bool $sameAccount, bool $requiresClaim) {
    $this->seed(BookCatalogSeeder::class);
    DB::table('vouchers')->where('voucher_code', 'BOOK10')->update([
        'quantity' => $quantity,
        'requires_claim' => $requiresClaim,
    ]);
    $first = User::factory()->create();
    $second = $sameAccount ? $first : User::factory()->create();
    if ($requiresClaim) {
        $this->actingAs($first)->post(route('vouchers.claim', 'BOOK10'))->assertRedirect(route('vouchers.index'));
    }
    $book = DB::table('book_variants')->where('sku', 'BV-DEMO-NHA-GIA-KIM');
    $book->update(['stock_on_hand' => 2]);
    $variant = $book->first();
    $variant->label = $variant->cover_type;
    $firstCode = (string) Str::ulid();
    $secondCode = (string) Str::ulid();

    queueTestBook($firstCode, $first, $variant, 'BOOK10');
    $target = queueTestBook($secondCode, $second, $variant, 'BOOK10');
    CheckoutQueue::processThrough($target);
    CheckoutQueue::processThrough($target);

    $this->assertDatabaseHas('orders', ['order_code' => $firstCode]);
    $this->assertDatabaseMissing('orders', ['order_code' => $secondCode]);
    $this->assertDatabaseHas('checkout_requests', ['order_code' => $secondCode, 'status' => 'rejected']);
    expect(CheckoutQueue::find($secondCode, $second->getKey())->errors)->toContain('"coupon"');
    $this->assertDatabaseHas('vouchers', [
        'voucher_code' => 'BOOK10',
        'quantity' => $quantity - 1,
        'status' => (int) ($requiresClaim || $quantity > 1),
    ]);
})->with([
    'last public use' => [1, false, false],
    'public code reused by the same account' => [2, true, false],
    'claimed code reused by the same account' => [1, true, true],
]);

it('restores the voucher balance when a queued order cannot reserve stock', function () {
    $this->seed(BookCatalogSeeder::class);
    DB::table('vouchers')->where('voucher_code', 'BOOK10')->update(['quantity' => 1, 'requires_claim' => false]);
    $customer = User::factory()->create();
    $book = DB::table('book_variants')->where('sku', 'BV-DEMO-NHA-GIA-KIM');
    $book->update(['stock_on_hand' => 0]);
    $variant = $book->first();
    $variant->label = $variant->cover_type;
    $code = (string) Str::ulid();

    CheckoutQueue::processThrough(queueTestBook($code, $customer, $variant, 'BOOK10'));

    $this->assertDatabaseCount('orders', 0);
    $this->assertDatabaseCount('checkout_invoices', 0);
    $this->assertDatabaseHas('vouchers', ['voucher_code' => 'BOOK10', 'quantity' => 1, 'status' => 1]);
});

it('allocates the last copy to the first queued request even when the later buyer drives processing', function () {
    $this->seed(BookCatalogSeeder::class);
    $first = User::factory()->create();
    $later = User::factory()->create();
    $book = DB::table('book_variants')->where('sku', 'BV-DEMO-NHA-GIA-KIM');
    $book->update(['stock_on_hand' => 1]);
    $variant = $book->first();
    $variant->label = $variant->cover_type;
    $laterCode = (string) Str::ulid();
    $firstCode = (string) Str::ulid();
    queueTestBook($firstCode, $first, $variant);

    $this->actingAs($later)->withSession([
        'bookverse_cart' => ['nha-gia-kim' => 1],
        'bookverse_checkout' => ['nha-gia-kim' => 1],
        'bookverse_invoice_code' => $laterCode,
    ])->post(route('checkout.confirm'), [
        'name' => $later->name, 'phone_number' => '0912345678', 'address' => 'BookVerse',
    ])->assertRedirect(route('checkout'))->assertSessionHasErrors('inventory');

    $this->assertDatabaseCount('orders', 1);
    $this->assertDatabaseCount('checkout_invoices', 1);
    $this->assertDatabaseHas('orders', ['order_code' => $firstCode, 'customer_id' => $first->getKey()]);
    $this->assertDatabaseHas('checkout_requests', ['order_code' => $firstCode, 'status' => 'accepted', 'payload' => null]);
    $this->assertDatabaseHas('checkout_requests', ['order_code' => $laterCode, 'status' => 'rejected', 'payload' => null]);
    $this->assertDatabaseHas('book_variants', ['variant_id' => $variant->variant_id, 'stock_on_hand' => 1, 'stock_reserved' => 1]);
    $this->get(route('home', ['q' => 'Nhà Giả Kim']))->assertOk()->assertSee('Hết hàng');

    $this->get(route('checkout.queue.show', $firstCode))->assertNotFound();
    $this->post(route('checkout.queue.process', $firstCode))->assertNotFound();
    $this->actingAs($first)->get(route('checkout.queue.show', $firstCode))->assertRedirect(route('checkout.invoice', $firstCode));
});

it('shows a waiting page for a backlog and processes the same request only once', function () {
    $this->seed(BookCatalogSeeder::class);
    $earlier = User::factory()->create();
    $customer = User::factory()->create();
    $book = DB::table('book_variants')->where('sku', 'BV-DEMO-NHA-GIA-KIM');
    $book->update(['stock_on_hand' => 6]);
    $variant = $book->first();
    $variant->label = $variant->cover_type;
    for ($i = 0; $i < 5; $i++) {
        queueTestBook((string) Str::ulid(), $earlier, $variant);
    }
    $code = (string) Str::ulid();
    $waitUrl = route('checkout.queue.show', $code);
    $processUrl = route('checkout.queue.process', $code);

    $this->actingAs($customer)->withSession([
        'bookverse_cart' => ['nha-gia-kim' => 1],
        'bookverse_checkout' => ['nha-gia-kim' => 1],
        'bookverse_invoice_code' => $code,
    ])->post(route('checkout.confirm'), [
        'name' => $customer->name, 'phone_number' => '0912345678', 'address' => 'BookVerse',
    ])->assertRedirect($waitUrl);
    $this->get(route('checkout'))->assertRedirect($waitUrl);
    $this->get($waitUrl)->assertOk()->assertSee('Đang xử lý đơn hàng')
        ->assertSee($processUrl, false)->assertHeader('Cache-Control', 'no-store, private');
    $this->assertDatabaseHas('checkout_requests', ['order_code' => $code, 'status' => 'pending']);
    $this->assertDatabaseCount('orders', 5);

    $this->post($processUrl)->assertRedirect(route('checkout.invoice', $code));
    $this->post($processUrl)->assertRedirect(route('checkout.invoice', $code));
    $this->assertDatabaseCount('orders', 6);
    $this->assertDatabaseHas('book_variants', ['variant_id' => $variant->variant_id, 'stock_reserved' => 6]);
});

it('resumes pending checkout requests through the scheduled command', function () {
    $this->seed(BookCatalogSeeder::class);
    $customer = User::factory()->create();
    $book = DB::table('book_variants')->where('sku', 'BV-DEMO-NHA-GIA-KIM');
    $book->update(['stock_on_hand' => 1]);
    $variant = $book->first();
    $variant->label = $variant->cover_type;
    $code = (string) Str::ulid();
    $queueId = queueTestBook($code, $customer, $variant);
    expect(queueTestBook($code, $customer, $variant))->toBe($queueId);

    $this->artisan('checkout:process-queue')->assertSuccessful();
    $this->assertDatabaseHas('orders', ['order_code' => $code, 'customer_id' => $customer->getKey()]);
    $this->assertDatabaseCount('checkout_requests', 1);
});
