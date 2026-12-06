<?php

use App\Models\User;
use App\Support\Inventory;
use Database\Seeders\BookCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

it('shows database orders and their checkout payment methods in the staff order overview', function () {
    $this->seed(BookCatalogSeeder::class);
    $staff = User::factory()->create(['role' => 2, 'account_status' => true, 'name' => 'Mai Đối Chiếu']);
    $handoverStaff = User::factory()->create(['role' => 2, 'account_status' => true, 'name' => 'Lan Bàn Giao']);
    $customer = User::factory()->create();
    DB::table('book_variants')->where('sku', 'BV-DEMO-NHA-GIA-KIM')->update(['stock_on_hand' => 2]);
    $codes = [];
    foreach (['bank_transfer' => 'Người nhận QR', 'cod' => 'Người nhận COD'] as $method => $recipient) {
        $codes[$method] = (string) Str::ulid();
        $this->actingAs($customer)->withSession([
            'bookverse_cart' => ['nha-gia-kim' => 1],
            'bookverse_checkout' => ['nha-gia-kim' => 1],
            'bookverse_invoice_code' => $codes[$method],
        ])->post(route('checkout.confirm'), [
            'name' => $recipient, 'phone_number' => '0912345678', 'address' => '12 Nguyễn Huệ',
            'payment_method' => $method, 'note' => 'Giao trong giờ hành chính.',
        ])->assertRedirect(route('checkout.invoice', $codes[$method]));
    }
    $completed = (string) Str::ulid();
    DB::table('orders')->insert([
        'order_code' => $completed, 'customer_id' => $customer->getKey(), 'shipping_address' => 'BookVerse',
        'subtotal' => 99000, 'shipping' => 0, 'discount' => 0, 'total' => 99000, 'status' => 'completed',
    ]);

    $this->actingAs($staff)->get(route('staff.dashboard', ['view' => 'orders']))->assertRedirect(route('staff.orders.index'));
    $this->get(route('staff.orders.index'))->assertOk()
        ->assertSee('Tổng quan đơn hàng')->assertSee($completed)
        ->assertSee('Lọc nhóm đơn hàng')->assertSee('Đã yêu cầu trả hàng')->assertSee('Đã hoàn')
        ->assertDontSee('Lịch sử bán hàng')->assertDontSee('Giao và nhận lại hàng')
        ->assertSee('Nhân viên xác nhận')
        ->assertSee('Xem chi tiết đơn hàng')
        ->assertSee(route('staff.orders.show', $codes['cod']), false)
        ->assertSee($codes['bank_transfer'])->assertSee('Chuyển khoản bằng mã QR')
        ->assertSee($codes['cod'])->assertSee('Thanh toán khi nhận hàng (COD)')->assertSee('Nhà Giả Kim')
        ->assertDontSee('VNPAY')->assertDontSee('MoMo');
    $this->get(route('staff.fulfillment.index', ['status' => 'pending']))
        ->assertRedirect(route('staff.orders.index', ['status' => 'pending']));
    $this->get(route('staff.orders.index', ['q' => 'Người nhận QR', 'status' => 'pending']))->assertOk()
        ->assertSee($codes['bank_transfer'])->assertDontSee($codes['cod']);
    $this->get(route('staff.orders.index', ['scope' => 'delivery']))->assertOk()
        ->assertSee($completed)->assertDontSee($codes['bank_transfer']);

    $detail = route('staff.orders.show', $codes['cod']);
    $this->get($detail)->assertOk()->assertSee('Người nhận COD')->assertSee('0912345678')
        ->assertSee('Nhà Giả Kim')->assertSee('Giao trong giờ hành chính.')
        ->assertSee('Thanh toán khi nhận hàng (COD)')
        ->assertSee('Đối chiếu sách trước khi bàn giao')
        ->assertDontSee('BV-DEMO-NHA-GIA-KIM')
        ->assertDontSee('Bàn giao đơn vị vận chuyển');
    $variantId = DB::table('book_variants')->where('sku', 'BV-DEMO-NHA-GIA-KIM')->value('variant_id');
    $this->patch(route('staff.fulfillment.update', $codes['cod']), [
        'status' => 'pending', 'return_to' => 'detail', 'codes' => [$variantId => 'BV-DEMO-NHA-GIA-KIM'],
    ])->assertRedirect($detail)->assertSessionHas('notice', 'Sản phẩm trùng khớp với đơn hàng. Có thể bàn giao cho đơn vị vận chuyển.');
    $this->assertDatabaseHas('orders', [
        'order_code' => $codes['cod'], 'status' => 'packed', 'payment_method' => 'cod', 'confirmed_by_staff_id' => $staff->getKey(),
    ]);
    $this->actingAs($handoverStaff)->get($detail)->assertOk()->assertSee('Bàn giao đơn vị vận chuyển')->assertSee($staff->name)
        ->assertDontSee('BV-DEMO-NHA-GIA-KIM')->assertDontSee('data-order-verification', false);
    $this->patch(route('staff.fulfillment.update', $codes['cod']), ['status' => 'packed', 'return_to' => 'detail'])
        ->assertRedirect($detail)->assertSessionHasNoErrors();
    $this->assertDatabaseHas('orders', [
        'order_code' => $codes['cod'], 'status' => 'shipping', 'staff_id' => $handoverStaff->getKey(), 'confirmed_by_staff_id' => $staff->getKey(),
    ]);
    $this->get(route('staff.orders.index', ['q' => $codes['cod']]))->assertOk()->assertSee($staff->name);
});

it('offers quick counts and filters for orders ready to ship and canceled orders', function () {
    $staff = User::factory()->create(['role' => 2, 'account_status' => true]);
    $customer = User::factory()->create();
    $codes = [];
    foreach (['packed', 'canceled', 'shipping'] as $status) {
        $codes[$status] = (string) Str::ulid();
        DB::table('orders')->insert([
            'order_code' => $codes[$status],
            'customer_id' => $customer->getKey(),
            'shipping_address' => 'BookVerse',
            'subtotal' => 99000,
            'shipping' => 0,
            'discount' => 0,
            'total' => 99000,
            'status' => $status,
        ]);
    }

    $ready = route('staff.orders.index', ['status' => 'packed']);
    $canceled = route('staff.orders.index', ['status' => 'canceled']);
    $overview = $this->actingAs($staff)->get(route('staff.orders.index'))->assertOk()
        ->assertSee($ready, false)->assertSee($canceled, false);
    expect($overview->viewData('quickCounts')->all())->toMatchArray(['packed' => 1, 'canceled' => 1]);
    $this->get($ready)->assertOk()->assertSee($codes['packed'])
        ->assertDontSee($codes['canceled'])->assertDontSee($codes['shipping']);
    $this->get($canceled)->assertOk()->assertSee($codes['canceled'])
        ->assertDontSee($codes['packed'])->assertDontSee($codes['shipping']);
});

it('requires a correct sku or an unambiguous isbn for each variant before marking an order packed', function (string $initialStatus) {
    $this->seed(BookCatalogSeeder::class);
    $staff = User::factory()->create(['role' => 2, 'account_status' => true]);
    $customer = User::factory()->create();
    $firstSku = 'BV-DEMO-NHA-GIA-KIM';
    $secondSku = 'BV-DEMO-BAN-DO-BAU-TROI';
    $first = DB::table('book_variants')->where('sku', $firstSku)->value('variant_id');
    $second = DB::table('book_variants')->where('sku', $secondSku)->value('variant_id');
    DB::table('book_variants')->whereIn('variant_id', [$first, $second])->update(['stock_on_hand' => 2]);
    DB::table('book_variants')->where('variant_id', $first)->update(['isbn' => '0-306-40615-2']);
    DB::table('book_variants')->where('variant_id', $second)->update(['isbn' => '9780306406157']);
    $code = (string) Str::ulid();
    $detail = route('staff.orders.show', $code);
    $update = route('staff.fulfillment.update', $code);

    $this->actingAs($customer)->withSession([
        'bookverse_cart' => ['nha-gia-kim' => 2, 'ban-do-bau-troi' => 1],
        'bookverse_checkout' => ['nha-gia-kim' => 2, 'ban-do-bau-troi' => 1],
        'bookverse_invoice_code' => $code,
    ])->post(route('checkout.confirm'), ['name' => 'An', 'phone_number' => '0912345678', 'address' => '12 Nguyễn Huệ'])
        ->assertRedirect(route('checkout.invoice', $code));

    if ($initialStatus !== 'pending') {
        DB::table('orders')->where('order_code', $code)->update(['status' => $initialStatus]);
    }

    $this->actingAs($staff)->get($detail)->assertOk()
        ->assertSee('name="codes['.$first.']"', false)
        ->assertSee('name="codes['.$second.']"', false)
        ->assertSee('staff-assets/order-confirmation.js', false)
        ->assertDontSee($firstSku)->assertDontSee($secondSku)->assertDontSee('9780306406157')
        ->assertDontSee('Bàn giao đơn vị vận chuyển');
    if ($initialStatus === 'packed') {
        $this->from($detail)->patch($update, ['status' => 'packed', 'return_to' => 'detail'])->assertSessionHasErrors('inventory');
    }
    $payload = ['status' => $initialStatus, 'return_to' => 'detail', 'verify_products' => '1', 'confirmation_order' => $code];

    $this->from($detail)->patch($update, $payload + ['legacy_checked' => '1'])->assertSessionHasErrors('codes');
    $this->patch($update, $payload + ['codes' => [$first => $firstSku]])->assertSessionHasErrors('codes.'.$second);
    $this->patch($update, $payload + ['codes' => [$first => $secondSku, $second => $firstSku]])
        ->assertSessionHasErrors([
            'codes.'.$first => 'Sản phẩm không trùng khớp với đơn hàng. Vui lòng kiểm tra lại mã đã nhập hoặc quét.',
            'codes.'.$second,
        ]);
    $response = $this->from($detail)->patch($update, $payload + ['codes' => [$first => '9780306406157', $second => $secondSku]])
        ->assertRedirect($detail)
        ->assertSessionHasErrors(['codes.'.$first => 'ISBN này dùng cho nhiều phiên bản. Vui lòng nhập hoặc quét SKU để đối chiếu.'])
        ->assertSessionHasInput('confirmation_order', $code);
    $cookie = $response->getCookie(config('session.cookie'), decrypt: false);
    $this->withUnencryptedCookie($cookie->getName(), $cookie->getValue())->get($detail)
        ->assertOk()->assertSee('aria-invalid="true"', false)->assertSee('ISBN này dùng cho nhiều phiên bản.')
        ->assertDontSee('Bàn giao đơn vị vận chuyển');
    $this->assertDatabaseHas('orders', ['order_code' => $code, 'status' => $initialStatus, 'staff_id' => null, 'products_verified_at' => null, 'confirmed_by_staff_id' => null]);

    DB::table('book_variants')->where('variant_id', $second)->update(['isbn' => null]);
    $this->patch($update, $payload + ['codes' => [$first => '978-0-306-40615-7', $second => strtolower($secondSku)]])
        ->assertRedirect($detail)->assertSessionHasNoErrors();
    $this->assertDatabaseHas('orders', ['order_code' => $code, 'status' => 'packed', 'staff_id' => $staff->getKey()]);
    expect(DB::table('orders')->where('order_code', $code)->value('products_verified_at'))->not->toBeNull();
    $this->assertDatabaseHas('book_variants', ['variant_id' => $first, 'stock_on_hand' => 2, 'stock_reserved' => 2]);
})->with(['pending order' => 'pending', 'previously confirmed order' => 'confirmed', 'previously packed order' => 'packed']);

it('matches a legacy invoice with a unique variant and only reserves stock after code verification', function () {
    $this->seed(BookCatalogSeeder::class);
    $staff = User::factory()->create(['role' => 2, 'account_status' => true]);
    $customer = User::factory()->create();
    $variant = Inventory::variants()->where('sku', 'BV-DEMO-NHA-GIA-KIM')->first();
    DB::table('book_variants')->where('variant_id', $variant->variant_id)->update(['stock_on_hand' => 2]);
    $code = (string) Str::ulid();
    $order = [
        'customer_id' => $customer->getKey(), 'shipping_address' => 'BookVerse',
        'subtotal' => 99000, 'shipping' => 0, 'discount' => 0, 'total' => 99000,
    ];
    DB::table('orders')->insert($order + ['order_code' => $code, 'status' => 'confirmed']);
    DB::table('order_books')->insert(['order_code' => $code, 'book_id' => $variant->book_id]);
    DB::table('checkout_invoices')->insert($order + [
        'invoice_code' => $code, 'recipient_name' => 'An', 'phone_number' => '0912345678',
        'items' => json_encode([['title' => $variant->book_name, 'variant' => Inventory::variantLabel($variant), 'quantity' => 1]], JSON_THROW_ON_ERROR),
    ]);
    $detail = route('staff.orders.show', $code);
    $update = route('staff.fulfillment.update', $code);
    $payload = ['status' => 'confirmed', 'return_to' => 'detail'];

    $this->actingAs($staff)->get($detail)->assertOk()
        ->assertSee('name="codes['.$variant->variant_id.']"', false)->assertDontSee($variant->sku);
    $this->from($detail)->patch($update, $payload + ['codes' => [$variant->variant_id => 'WRONG-SKU']])
        ->assertSessionHasErrors('codes.'.$variant->variant_id);
    $this->assertDatabaseMissing('order_inventory_items', ['order_code' => $code]);

    $this->patch($update, $payload + ['codes' => [$variant->variant_id => $variant->sku]])
        ->assertRedirect($detail)->assertSessionHasNoErrors();
    $this->assertDatabaseHas('order_inventory_items', ['order_code' => $code, 'variant_id' => $variant->variant_id, 'quantity' => 1]);
    $this->assertDatabaseHas('book_variants', ['variant_id' => $variant->variant_id, 'stock_on_hand' => 2, 'stock_reserved' => 1]);
    $this->get($detail)->assertOk()->assertSee('Bàn giao đơn vị vận chuyển');
    $this->patch($update, ['status' => 'packed', 'return_to' => 'detail'])->assertRedirect($detail)->assertSessionHasNoErrors();
    $this->assertDatabaseHas('book_variants', ['variant_id' => $variant->variant_id, 'stock_on_hand' => 1, 'stock_reserved' => 0]);
});

it('prevents verifying a legacy order without matching variant data', function () {
    $staff = User::factory()->create(['role' => 2, 'account_status' => true]);
    $customer = User::factory()->create();
    $code = (string) Str::ulid();
    DB::table('orders')->insert([
        'order_code' => $code, 'customer_id' => $customer->getKey(), 'shipping_address' => 'BookVerse',
        'subtotal' => 99000, 'shipping' => 0, 'discount' => 0, 'total' => 99000,
    ]);
    $detail = route('staff.orders.show', $code);
    $update = route('staff.fulfillment.update', $code);

    $this->actingAs($staff)->get($detail)->assertOk()->assertSee('Đơn hàng thiếu dữ liệu phiên bản sách để đối chiếu.')
        ->assertDontSee('Bàn giao đơn vị vận chuyển');
    $this->from($detail)->patch($update, ['status' => 'pending', 'legacy_checked' => '1', 'return_to' => 'detail'])
        ->assertRedirect($detail)->assertSessionHasErrors('inventory');
    $this->assertDatabaseHas('orders', ['order_code' => $code, 'status' => 'pending', 'products_verified_at' => null]);
});

it('preserves access restrictions for staff order lists and details', function () {
    $staff = User::factory()->create(['role' => 2, 'account_status' => true]);
    DB::table('role_permissions')->where(['role' => 2, 'permission' => 'orders'])->update(['allowed' => false]);

    $this->actingAs($staff)->get(route('staff.orders.index'))->assertForbidden();
    $this->get(route('staff.fulfillment.index'))->assertForbidden();
    $this->get(route('staff.orders.show', (string) Str::ulid()))->assertForbidden();
    $this->get(route('staff.dashboard'))->assertOk()->assertDontSee(route('staff.orders.index'), false);
});
