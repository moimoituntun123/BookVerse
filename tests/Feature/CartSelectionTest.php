<?php

use App\Models\User;
use Database\Seeders\BookCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(BookCatalogSeeder::class);
    DB::table('vouchers')->where('voucher_code', 'BOOK10')->update(['requires_claim' => false]);
});

it('requires confirmation of the new price and removes only quantities purchased', function () {
    $this->actingAs(User::factory()->create());
    $book = DB::table('book_variants')->where('sku', 'BV-DEMO-NHA-GIA-KIM');
    $book->update(['stock_on_hand' => 3]);
    $variantId = $book->value('variant_id');
    $otherVariantId = DB::table('book_variants')->where('sku', 'BV-DEMO-BAN-DO-BAU-TROI')->value('variant_id');

    $this->post(route('cart.add', 'nha-gia-kim'), ['quantity' => 2])->assertRedirect(route('cart'));
    $this->post(route('cart.add', 'ban-do-bau-troi'), ['quantity' => 1])->assertRedirect(route('cart'));
    $this->post(route('checkout.start'), ['selected' => ['nha-gia-kim~'.$variantId => 1]])
        ->assertRedirect(route('checkout'));
    $quote = $this->get(route('checkout'))->assertOk()->assertSee('99.000đ')->viewData('priceQuote');

    $details = ['name' => 'Nguyễn Văn An', 'phone_number' => '0912345678', 'address' => '12 Nguyễn Huệ'];
    $book->update(['sale_price' => 110000]);
    $this->post(route('checkout.confirm'), $details + ['price_quote' => $quote])
        ->assertRedirect(route('checkout'))->assertSessionHasErrors([
            'price' => 'Giá sách hoặc sản phẩm đã chọn đã thay đổi. Vui lòng xem lại và xác nhận lại đơn hàng.',
        ]);
    $this->assertDatabaseCount('orders', 0);
    $this->assertDatabaseHas('cart_items', ['variant_id' => $variantId, 'quantity' => 2, 'unit_price' => 99000]);

    $newQuote = $this->get(route('checkout'))->assertOk()
        ->assertSee('Đơn giá đã đổi từ 99.000đ thành 110.000đ.')->viewData('priceQuote');
    $response = $this->post(route('checkout.confirm'), $details + ['price_quote' => $newQuote]);
    $code = DB::table('orders')->sole()->order_code;
    $response->assertRedirect(route('checkout.invoice', $code))->assertSessionMissing('bookverse_checkout');
    $this->assertDatabaseHas('checkout_invoices', ['invoice_code' => $code, 'subtotal' => 110000, 'total' => 140000]);
    $this->assertDatabaseHas('cart_items', ['variant_id' => $variantId, 'quantity' => 1]);
    $this->assertDatabaseHas('cart_items', ['variant_id' => $otherVariantId, 'quantity' => 1]);

    $this->post(route('checkout.confirm'), $details + ['price_quote' => $newQuote])
        ->assertRedirect(route('checkout.invoice', $code));
    $this->assertDatabaseCount('orders', 1);
    $this->assertDatabaseHas('cart_items', ['variant_id' => $variantId, 'quantity' => 1]);
});

it('requires a claim and allows the owner to order when all claim slots have been allocated', function () {
    DB::table('vouchers')->where('voucher_code', 'BOOK10')->update(['requires_claim' => true, 'quantity' => 1]);
    DB::table('book_variants')->where('sku', 'BV-DEMO-NHA-GIA-KIM')->update(['stock_on_hand' => 1]);
    $this->actingAs(User::factory()->create())->withSession([
        'bookverse_cart' => ['nha-gia-kim' => 1],
        'bookverse_checkout' => ['nha-gia-kim' => 1],
    ]);

    $this->get(route('checkout'))->assertOk()->assertDontSee('value="BOOK10"', false);
    $this->from(route('checkout'))->post(route('checkout.coupon'), ['coupon' => 'BOOK10'])
        ->assertRedirect(route('checkout'))->assertSessionHasErrors('coupon');
    $this->post(route('vouchers.claim', 'BOOK10'))->assertRedirect(route('vouchers.index'));
    $this->post(route('checkout.coupon'), ['coupon' => 'BOOK10'])
        ->assertSessionHas('bookverse_coupon', 'BOOK10');
    $this->post(route('checkout.confirm'), [
        'name' => 'Nguyễn Văn An',
        'phone_number' => '0912345678',
        'address' => '12 Nguyễn Huệ',
    ])->assertRedirect(route('checkout.invoice', DB::table('checkout_invoices')->sole()->invoice_code));
    $this->assertDatabaseHas('checkout_invoices', ['voucher_code' => 'BOOK10', 'discount' => 9900]);
    $this->assertDatabaseCount('cart_items', 0);
    $this->assertDatabaseHas('vouchers', ['voucher_code' => 'BOOK10', 'quantity' => 0, 'status' => 1]);
    $this->get(route('vouchers.index'))->assertOk()->assertSee('Hiện không thể sử dụng mã này.');
});

it('saves an automatic quantity update for guests and signed-in customers', function (bool $signedIn) {
    if ($signedIn) {
        $this->actingAs(User::factory()->create());
    }

    $slug = 'nha-gia-kim';
    $variantId = DB::table('book_variants')->where('sku', 'BV-DEMO-NHA-GIA-KIM')->value('variant_id');
    $url = route('cart.update', $slug.'~'.$variantId);

    $this->post(route('cart.add', $slug), ['quantity' => 1])->assertRedirect(route('cart'));
    $this->patchJson($url, ['quantity' => 3])->assertNoContent();
    $this->patchJson($url, ['quantity' => 21])->assertUnprocessable()->assertJsonValidationErrors('quantity');
    $this->get(route('cart'))->assertOk()->assertSee('297.000đ');
})->with([false, true]);

it('shows active variants and carries each selected variant into checkout at its own price', function () {
    $this->actingAs(User::factory()->create());
    $slug = 'nha-gia-kim';
    $bookId = DB::table('books')->where('book_code', $slug)->value('book_id');
    $softcover = DB::table('book_variants')->where('book_id', $bookId)->value('variant_id');
    $hardcover = DB::table('book_variants')->insertGetId([
        'book_id' => $bookId,
        'sku' => 'TEST-HARDCOVER',
        'cover_type' => 'Bìa cứng',
        'volume_number' => 2,
        'publication_year' => 2026,
        'original_price' => 170000,
        'sale_price' => 149000,
    ], 'variant_id');
    $inactive = DB::table('book_variants')->insertGetId([
        'book_id' => $bookId,
        'sku' => 'TEST-INACTIVE',
        'cover_type' => 'Bìa đã tắt',
        'publication_year' => 2026,
        'original_price' => 160000,
        'sale_price' => 120000,
        'status' => 0,
    ], 'variant_id');

    $this->get(route('books.show', $slug))->assertOk()
        ->assertSee('name="variant_id"', false)
        ->assertSee('Bìa cứng · Tập 2 · 2026')
        ->assertSee('data-price="149.000đ"', false)
        ->assertDontSee('TEST-INACTIVE');

    $this->post(route('cart.add', $slug), ['quantity' => 1, 'variant_id' => $inactive])
        ->assertSessionHasErrors('variant_id');

    $this->post(route('cart.add', $slug), ['quantity' => 1, 'variant_id' => $softcover])->assertRedirect(route('cart'));
    $this->post(route('cart.add', $slug), ['quantity' => 2, 'variant_id' => $hardcover])->assertRedirect(route('cart'));

    $this->get(route('cart'))->assertOk()->assertSee('Bìa cứng · Tập 2 · 2026')->assertSee('298.000đ');

    $this->post(route('checkout.start'), ['selected' => [$slug.'~'.$hardcover => 2]])
        ->assertRedirect(route('checkout'));

    $this->get(route('checkout'))->assertOk()
        ->assertSee('Bìa cứng · Tập 2 · 2026')
        ->assertSee('298.000đ')
        ->assertDontSee('Bìa mềm · 2024');
});

it('persists a customer cart across logins and isolates cart changes by account', function () {
    $owner = User::factory()->create(['role' => 1, 'account_status' => true, 'password' => 'Password123']);
    $other = User::factory()->create(['role' => 1, 'account_status' => true]);
    $slug = 'nha-gia-kim';
    $variantId = DB::table('book_variants')->where('sku', 'BV-DEMO-NHA-GIA-KIM')->value('variant_id');
    $lineKey = $slug.'~'.$variantId;

    $this->actingAs($owner)->post(route('cart.add', $slug), ['quantity' => 2])
        ->assertRedirect(route('cart'))->assertSessionMissing('bookverse_cart');
    $this->post(route('cart.add', $slug), ['quantity' => 1])->assertRedirect(route('cart'));

    $cartId = DB::table('carts')->where('customer_id', $owner->getKey())->value('cart_id');
    $this->assertDatabaseCount('carts', 1);
    $this->assertDatabaseCount('cart_items', 1);
    $this->assertDatabaseHas('cart_items', [
        'cart_id' => $cartId,
        'variant_id' => $variantId,
        'quantity' => 3,
        'unit_price' => 99000,
        'line_total' => 297000,
    ]);

    $this->post(route('logout'))->assertRedirect(route('login'));
    $this->actingAs($other)->get(route('cart'))->assertOk()->assertDontSee('Nhà Giả Kim');
    $this->delete(route('cart.remove', $lineKey))->assertRedirect(route('cart'));
    $this->assertDatabaseHas('cart_items', ['cart_id' => $cartId, 'quantity' => 3]);

    $this->post(route('logout'));
    $this->post(route('login.submit'), ['email' => $owner->email, 'password' => 'Password123'])
        ->assertRedirect(route('home'));
    $this->get(route('cart'))->assertOk()->assertSee('Nhà Giả Kim')->assertSee('297.000đ');
    $this->patch(route('cart.update', $lineKey), ['quantity' => 4])->assertRedirect(route('cart'));
    $this->assertDatabaseHas('cart_items', ['cart_id' => $cartId, 'quantity' => 4, 'line_total' => 396000]);
    $this->delete(route('cart.remove', $lineKey))->assertRedirect(route('cart'));
    $this->assertDatabaseMissing('cart_items', ['cart_id' => $cartId]);
});

it('imports a guest cart on login and keeps the larger quantity for an existing line', function () {
    $customer = User::factory()->create(['role' => 1, 'account_status' => true, 'password' => 'Password123']);
    $slug = 'ban-do-bau-troi';
    $variantId = DB::table('book_variants')->where('sku', 'BV-DEMO-BAN-DO-BAU-TROI')->value('variant_id');

    $this->actingAs($customer)->post(route('cart.add', $slug), ['quantity' => 2])->assertRedirect(route('cart'));
    $this->post(route('logout'))->assertRedirect(route('login'));
    $this->post(route('cart.add', $slug), ['quantity' => 3])
        ->assertRedirect(route('cart'))->assertSessionHas('bookverse_cart.'.$slug.'~'.$variantId, 3);
    $this->assertDatabaseHas('cart_items', ['variant_id' => $variantId, 'quantity' => 2]);

    $this->post(route('login.submit'), ['email' => $customer->email, 'password' => 'Password123'])
        ->assertRedirect(route('home'))->assertSessionMissing('bookverse_cart');
    $this->assertDatabaseCount('cart_items', 1);
    $this->assertDatabaseHas('cart_items', ['variant_id' => $variantId, 'quantity' => 3]);
});

it('renders cart product selection controls', function () {
    $book = collect(config('bookverse.books'))->first();

    $response = $this->withSession([
        'bookverse_cart' => [$book['slug'] => 2],
    ])->get(route('cart'));

    $response->assertOk()
        ->assertSee('data-cart-select-all', false)
        ->assertSee('data-cart-select', false)
        ->assertSee('data-cart-subtotal', false)
        ->assertSee('data-cart-shipping', false)
        ->assertSee('data-cart-total', false)
        ->assertSee('Chọn sản phẩm để tính tổng đơn hàng.', false);
});

it('links directly to login from a guest cart and shows checkout to signed-in customers', function () {
    $this->post(route('cart.add', 'nha-gia-kim'), ['quantity' => 1])->assertRedirect(route('cart'));
    $response = $this->get(route('cart'))->assertOk()->assertDontSee('data-cart-checkout', false);
    $loginUrl = route('login');
    expect($response->getContent())->toMatch('~<a href="'.preg_quote($loginUrl, '~').'"[^>]*>Đăng nhập để thanh toán</a>~u');
    $this->get($loginUrl)->assertOk()->assertSee('id="login-email"', false);

    $this->actingAs(User::factory()->create())->get(route('cart'))->assertOk()
        ->assertSee('data-cart-checkout', false)->assertDontSeeText('Đăng nhập để thanh toán');
});

it('allows a logged in customer to start checkout with selected products', function () {
    $book = collect(config('bookverse.books'))->first();
    $variantId = DB::table('book_variants')->where('sku', 'BV-DEMO-'.strtoupper($book['slug']))->value('variant_id');
    $this->actingAs(User::factory()->create())->post(route('cart.add', $book['slug']), [
        'variant_id' => $variantId,
        'quantity' => 2,
    ])->assertRedirect(route('cart'));

    $response = $this->post(route('checkout.start'), [
        'selected' => [$book['slug'].'~'.$variantId => 2],
    ]);

    $response->assertRedirect(route('checkout'));
});

it('redirects unauthenticated customers to login before checkout', function () {
    $book = collect(config('bookverse.books'))->first();

    $response = $this->withSession([
        'bookverse_cart' => [$book['slug'] => 1],
    ])->post(route('checkout.start'), [
        'selected' => [$book['slug'] => 1],
    ]);

    $response->assertRedirect(route('login'));
});

it('applies a valid coupon on the checkout page', function () {
    $book = collect(config('bookverse.books'))->first();

    $response = $this->actingAs(User::factory()->create())->withSession([
        'bookverse_cart' => [$book['slug'] => 1],
        'bookverse_checkout' => [$book['slug'] => 1],
    ])->post(route('checkout.coupon'), [
        'coupon' => 'BOOK10',
    ]);

    $response->assertRedirect()
        ->assertSessionHas('bookverse_coupon', 'BOOK10');
});

it('applies a selected coupon through the shared checkout form', function () {
    $this->actingAs(User::factory()->create())->withSession([
        'bookverse_cart' => ['nha-gia-kim' => 1],
        'bookverse_checkout' => ['nha-gia-kim' => 1],
    ])->from(route('checkout'))->post(route('checkout.coupon'), [
        'coupon' => '',
        'selected_coupon' => 'BOOK10',
    ])->assertRedirect(route('checkout'))->assertSessionHas('bookverse_coupon', 'BOOK10');

    $this->get(route('checkout'))->assertOk()
        ->assertSeeInOrder(['Chọn mã giảm giá', 'Nhập mã giảm giá', 'Mã có thể áp dụng', 'Áp dụng', '-9.900đ'])
        ->assertDontSee('details open', false);
});

it('keeps the entered shipping address when applying a voucher', function (array $coupon, bool $valid) {
    $customer = User::factory()->create(['address' => 'Địa chỉ trong tài khoản']);
    $address = "42 Nguyễn Huệ\nPhường Sài Gòn";
    $url = route('checkout');
    $this->actingAs($customer)->withSession([
        'bookverse_cart' => ['nha-gia-kim' => 1],
        'bookverse_checkout' => ['nha-gia-kim' => 1],
    ])->get($url)->assertOk()->assertSee('formaction="'.route('checkout.coupon').'"', false);

    $response = $this->from($url)->post(route('checkout.coupon'), $coupon + ['address' => $address]);
    $response->assertRedirect($url);
    if ($valid) {
        $response->assertSessionHas('bookverse_coupon', 'BOOK10');
    } else {
        $response->assertSessionHasErrors('coupon');
    }
    $this->get($url)->assertOk()->assertSee('>'.$address.'</textarea>', false);
    expect($customer->fresh()->address)->toBe('Địa chỉ trong tài khoản');
    $this->assertDatabaseCount('orders', 0);
})->with([
    'selected voucher' => [['selected_coupon' => 'BOOK10'], true],
    'invalid typed code' => [['coupon' => 'INVALID'], false],
    'empty code' => [['coupon' => ''], false],
]);

it('renders the selected items and discounted total on checkout', function () {
    $book = collect(config('bookverse.books'))->first();

    $response = $this->actingAs(User::factory()->create())->withSession([
        'bookverse_cart' => [$book['slug'] => 1],
        'bookverse_checkout' => [$book['slug'] => 1],
        'bookverse_coupon' => 'BOOK10',
    ])->get(route('checkout'));

    $response->assertOk()
        ->assertSee($book['title'], false)
        ->assertSee('-9.900đ', false)
        ->assertSee('119.100đ', false);
});

it('prefills checkout contact details and offers only eligible voucher choices', function () {
    $customer = User::factory()->create([
        'phone_number' => '0912345678',
        'address' => '12 Nguyễn Huệ',
    ]);
    DB::table('vouchers')->where('voucher_code', 'FREESHIP')->update(['minimum_order_amount' => 200000]);

    $this->actingAs($customer)->withSession([
        'bookverse_cart' => ['nha-gia-kim' => 1],
        'bookverse_checkout' => ['nha-gia-kim' => 1],
    ])->get(route('checkout'))->assertOk()
        ->assertSee('value="0912345678"', false)
        ->assertSee('>12 Nguyễn Huệ</textarea>', false)
        ->assertDontSee('Tài khoản của bạn chưa có')
        ->assertSee('Chọn mã giảm giá')
        ->assertSee('aria-label="Nhập mã giảm giá"', false)
        ->assertSee('value="BOOK10"', false)
        ->assertDontSee('value="FREESHIP"', false);
});

it('prompts customers to update missing shipping information', function () {
    $customer = User::factory()->create(['phone_number' => '0912345678', 'address' => null]);

    $this->actingAs($customer)->withSession([
        'bookverse_cart' => ['nha-gia-kim' => 1],
        'bookverse_checkout' => ['nha-gia-kim' => 1],
    ])->get(route('checkout'))->assertOk()
        ->assertSee('value="0912345678"', false)
        ->assertSee('Tài khoản của bạn chưa có địa chỉ nhận hàng.')
        ->assertSee('href="'.route('profile.edit').'"', false);
});

it('shows field errors when checkout contact details are incomplete', function () {
    $this->actingAs(User::factory()->create())->withSession([
        'bookverse_cart' => ['nha-gia-kim' => 1],
        'bookverse_checkout' => ['nha-gia-kim' => 1],
    ])->from(route('checkout'))->post(route('checkout.confirm'), [
        'name' => ' ',
        'address' => '',
    ])->assertRedirect(route('checkout'));

    $this->get(route('checkout'))->assertOk()
        ->assertSee('type="submit" form="checkout-confirm"', false)
        ->assertSee('Vui lòng nhập họ và tên người nhận.')
        ->assertSee('Vui lòng nhập số điện thoại người nhận.')
        ->assertSee('Vui lòng nhập địa chỉ nhận hàng.')
        ->assertSee('name="note"', false)
        ->assertSee('Thông tin nhận hàng');
    $this->assertDatabaseCount('checkout_invoices', 0);
});

it('validates the shipping phone number before queuing the order', function (string $phone, bool $valid) {
    DB::table('book_variants')->where('sku', 'BV-DEMO-NHA-GIA-KIM')->update(['stock_on_hand' => 1]);
    $this->actingAs(User::factory()->create())->withSession([
        'bookverse_cart' => ['nha-gia-kim' => 1],
        'bookverse_checkout' => ['nha-gia-kim' => 1],
    ]);

    $response = $this->from(route('checkout'))->post(route('checkout.confirm'), [
        'name' => 'Nguyễn Văn An',
        'phone_number' => $phone,
        'address' => '12 Nguyễn Huệ',
    ]);

    if ($valid) {
        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('checkout_invoices', ['phone_number' => $phone]);
    } else {
        $response->assertRedirect(route('checkout'))->assertSessionHasErrors('phone_number');
        $this->assertDatabaseCount('checkout_requests', 0);
        $this->assertDatabaseCount('orders', 0);
    }
})->with([
    'letters' => ['invalid-phone', false],
    'too short' => ['09123', false],
    'misplaced plus' => ['09+12345678', false],
    'international format' => ['+84 912 345 678', true],
]);

it('creates an invoice with the chosen payment method and shows VietQR only for bank transfer', function (string $method) {
    DB::table('book_variants')->where('sku', 'BV-DEMO-NHA-GIA-KIM')->update(['stock_on_hand' => 1]);
    $details = [
        'name' => 'Nguyễn Văn An',
        'phone_number' => '0912345678',
        'address' => '12 Nguyễn Huệ',
        'note' => "Vui lòng bọc chống sốc.\nSách dùng làm quà.",
        'payment_method' => $method,
    ];
    $customer = User::factory()->create();
    config([
        'payment.bank_bin' => '970422',
        'payment.bank_name' => 'MBBank',
        'payment.account_number' => '0123456789',
        'payment.account_name' => null,
    ]);

    $this->actingAs($customer)->withSession([
        'bookverse_cart' => ['nha-gia-kim' => 1],
        'bookverse_checkout' => ['nha-gia-kim' => 1],
        'bookverse_coupon' => 'BOOK10',
    ])->get(route('checkout'))->assertOk()
        ->assertSee('name="payment_method" value="bank_transfer"', false)
        ->assertSee('name="payment_method" value="cod"', false);

    $this->from(route('checkout'))->post(route('checkout.confirm'), array_replace($details, ['payment_method' => 'unknown']))
        ->assertSessionHasErrors(['payment_method']);
    $this->assertDatabaseCount('orders', 0);
    $response = $this->post(route('checkout.confirm'), $details);

    $invoice = DB::table('checkout_invoices')->sole();
    $url = route('checkout.invoice', $invoice->invoice_code);
    $response->assertRedirect($url);
    $this->assertDatabaseHas('checkout_invoices', [
        'customer_id' => $customer->getKey(),
        'recipient_name' => $details['name'],
        'voucher_code' => 'BOOK10',
        'total' => 119100,
    ]);
    $this->assertDatabaseHas('orders', [
        'order_code' => $invoice->invoice_code,
        'customer_id' => $customer->getKey(),
        'staff_id' => null,
        'shipping_address' => $details['address'],
        'ordered_at' => $invoice->created_at,
        'subtotal' => 99000,
        'shipping' => 30000,
        'discount' => 9900,
        'total' => 119100,
        'status' => 'pending',
        'payment_method' => $method,
        'note' => $details['note'],
    ]);

    $invoicePage = $this->get($url)->assertOk()
        ->assertSee('Hóa đơn thanh toán')
        ->assertSee('Nhà Giả Kim')
        ->assertSee('0912345678')
        ->assertSee('12 Nguyễn Huệ')
        ->assertSee('119.100đ');

    $reportUrl = route('checkout.payment.report', $invoice->invoice_code);
    if ($method === 'bank_transfer') {
        $invoicePage->assertSee('https://img.vietqr.io/image/970422-0123456789-compact2.svg?amount=119100&amp;addInfo='.$invoice->invoice_code, false)
            ->assertSee('Xác nhận đã thanh toán');
        $this->post($reportUrl)->assertRedirect(route('home'))
            ->assertSessionHas('notice', 'Đang chờ xác nhận thanh toán.');
        $order = DB::table('orders')->where('order_code', $invoice->invoice_code);
        $reportedAt = $order->value('payment_reported_at');
        expect($reportedAt)->not->toBeNull();
        $this->travel(1)->minute();
        $this->post($reportUrl)->assertRedirect(route('home'));
        $this->assertDatabaseHas('orders', [
            'order_code' => $invoice->invoice_code, 'status' => 'pending', 'payment_reported_at' => $reportedAt,
        ]);
        $this->get($url)->assertOk()->assertSee('Giao dịch đang chờ đối chiếu.')
            ->assertDontSee('Xác nhận đã thanh toán');
        $this->actingAs(User::factory()->create(['role' => 2, 'account_status' => true]))->get(route('staff.orders.index'))
            ->assertOk()->assertSee('Giao dịch ngân hàng');
        $this->get(route('staff.orders.show', $invoice->invoice_code))->assertOk()
            ->assertSee('Khách đã báo chuyển khoản, chờ đối chiếu.');
        $this->actingAs($customer);
    } else {
        $invoicePage->assertSee('Bạn thanh toán trực tiếp khi nhận hàng.')
            ->assertDontSee('img.vietqr.io')
            ->assertDontSee('0123456789')->assertDontSee('Xác nhận đã thanh toán');
        $this->post($reportUrl)->assertNotFound();
    }

    $this->post(route('checkout.confirm'), $details)->assertRedirect($url);
    $this->assertDatabaseCount('checkout_invoices', 1);
    $this->assertDatabaseCount('orders', 1);
    $this->actingAs(User::factory()->create())->get($url)->assertNotFound();
    $this->post($reportUrl)->assertNotFound();
})->with(['bank_transfer', 'cod']);

it('ignores a previously applied voucher after it is disabled', function () {
    DB::table('vouchers')->where('voucher_code', 'BOOK10')->update(['status' => 0]);
    $book = collect(config('bookverse.books'))->first();

    $this->actingAs(User::factory()->create())->withSession([
        'bookverse_cart' => [$book['slug'] => 1],
        'bookverse_checkout' => [$book['slug'] => 1],
        'bookverse_coupon' => 'BOOK10',
    ])->get(route('checkout'))->assertOk()
        ->assertViewHas('coupon', null)
        ->assertViewHas('discount', 0);
});
