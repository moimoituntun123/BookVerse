<?php

use App\Models\User;
use App\Support\CheckoutQueue;
use Database\Seeders\BookCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

function queueTestBook(string $code, User $customer, stdClass $variant): int
{
    return CheckoutQueue::enqueue($code, $customer->getKey(), [
        'name' => $customer->name, 'phone_number' => '0912345678', 'address' => 'BookVerse', 'payment_method' => 'cod',
    ], [
        'items' => collect([[
            'book' => ['title' => 'Nhà Giả Kim', 'price' => 99000],
            'variant' => $variant,
            'quantity' => 1,
            'lineTotal' => 99000,
        ]]),
        'coupon' => null,
        'subtotal' => 99000,
        'discount' => 0,
        'shipping' => 30000,
        'total' => 129000,
    ]);
}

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
