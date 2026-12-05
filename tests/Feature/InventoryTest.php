<?php

use App\Models\User;
use Database\Seeders\BookCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

it('shows the available copies above the selling price and labels a fully reserved book as out of stock', function () {
    $this->seed(BookCatalogSeeder::class);
    $variant = DB::table('book_variants')->where('sku', 'BV-DEMO-NHA-GIA-KIM')->first();
    $variants = DB::table('book_variants')->where('book_id', $variant->book_id);
    $variants->update(['stock_on_hand' => 8, 'stock_reserved' => 3]);
    DB::table('book_variants')->insert([
        ['book_id' => $variant->book_id, 'sku' => 'BV-CUNG', 'cover_type' => 'Bìa cứng', 'publication_year' => 2025,
            'original_price' => 120000, 'sale_price' => 110000, 'stock_on_hand' => 5, 'stock_reserved' => 1, 'status' => 1],
        ['book_id' => $variant->book_id, 'sku' => 'BV-OLD', 'cover_type' => 'Bìa mềm', 'publication_year' => 2022,
            'original_price' => 120000, 'sale_price' => 110000, 'stock_on_hand' => 50, 'stock_reserved' => 0, 'status' => 0],
    ]);

    $home = route('home', ['q' => 'Nhà Giả Kim']);
    $this->get($home)->assertOk()->assertSeeInOrder(['Còn 9 cuốn', '99.000đ'])
        ->assertDontSee('Hết hàng');

    $variants->where('status', 1)->update(['stock_reserved' => DB::raw('stock_on_hand')]);

    $this->get($home)->assertOk()->assertSeeInOrder(['Hết hàng', '99.000đ'])
        ->assertDontSee('Còn 9 cuốn');
});

it('stores manual receipts and issues per sku and retains them in the warehouse history', function () {
    $this->seed(BookCatalogSeeder::class);
    $staff = User::factory()->create(['role' => 2, 'account_status' => true]);
    $sku = 'BV-DEMO-NHA-GIA-KIM';
    $payload = [
        'sku' => $sku, 'direction' => 'in', 'quantity' => 8,
        'note' => 'Nhập từ nhà cung cấp', 'request_token' => (string) Str::uuid(),
    ];

    $this->actingAs($staff)->get(route('staff.dashboard', ['view' => 'warehouse']))
        ->assertRedirect(route('staff.inventory.index'));
    $this->post(route('staff.inventory.store'), $payload)->assertRedirect(route('staff.inventory.index'))
        ->assertSessionHasNoErrors();
    $this->post(route('staff.inventory.store'), $payload)->assertRedirect(route('staff.inventory.index'));
    $this->assertDatabaseCount('inventory_movements', 1);

    $this->post(route('staff.inventory.store'), array_replace($payload, [
        'direction' => 'out', 'quantity' => 3, 'note' => 'Xuất điều chỉnh', 'request_token' => (string) Str::uuid(),
    ]))->assertRedirect(route('staff.inventory.index'))->assertSessionHasNoErrors();
    $this->post(route('staff.inventory.store'), array_replace($payload, [
        'direction' => 'out', 'quantity' => 6, 'request_token' => (string) Str::uuid(),
    ]))->assertSessionHasErrors('quantity');

    $this->assertDatabaseHas('book_variants', ['sku' => $sku, 'stock_on_hand' => 5, 'stock_reserved' => 0]);
    $this->assertDatabaseHas('book_variants', ['sku' => 'BV-DEMO-BAN-DO-BAU-TROI', 'stock_on_hand' => 0]);
    $this->assertDatabaseHas('inventory_movements', ['sku' => $sku, 'direction' => 'in', 'quantity' => 8, 'staff_id' => $staff->getKey()]);
    $this->assertDatabaseHas('inventory_movements', ['sku' => $sku, 'direction' => 'out', 'quantity' => 3, 'staff_id' => $staff->getKey()]);
    $this->assertDatabaseCount('inventory_movements', 2);
    $this->get(route('staff.inventory.index', ['q' => $sku]))->assertOk()
        ->assertSee($sku)->assertSee('Lịch sử nhập/xuất')
        ->assertSeeInOrder(['Xuất điều chỉnh', 'Nhập từ nhà cung cấp']);
});

it('restricts warehouse reads and writes to staff with catalog permission', function () {
    $staff = User::factory()->create(['role' => 2, 'account_status' => true]);
    DB::table('role_permissions')->where(['role' => 2, 'permission' => 'catalog'])->update(['allowed' => false]);

    $this->actingAs($staff)->get(route('staff.inventory.index'))->assertForbidden();
    $this->post(route('staff.inventory.store'))->assertForbidden();
    $this->post(route('staff.inventory.skus.store'))->assertForbidden();

    $customer = User::factory()->create();
    $this->actingAs($customer)->get(route('staff.inventory.index'))->assertForbidden();
    $this->post(route('staff.inventory.store'))->assertForbidden();
    $this->post(route('staff.inventory.skus.store'))->assertForbidden();
});

it('creates a new warehouse sku from isbn and edition details and detects existing variants', function () {
    $this->seed(BookCatalogSeeder::class);
    $staff = User::factory()->create(['role' => 2, 'account_status' => true]);
    $source = DB::table('book_variants')->where('sku', 'BV-DEMO-NHA-GIA-KIM');
    $source->update(['isbn' => '0-306-40615-2']);
    $variant = $source->first();
    $stock = route('staff.inventory.index');
    $store = route('staff.inventory.skus.store');
    $fields = ['isbn' => '9780306406157', 'cover_type' => 'Bìa mềm', 'publication_year' => 2024];

    $this->actingAs($staff)->get($stock)->assertOk()
        ->assertSee('aria-controls="create-sku-dialog"', false)
        ->assertSee('aria-controls="sku-isbn" data-scan-book', false)
        ->assertSee('name="volume_number"', false)
        ->assertDontSee('<a class="btn" href="'.route('staff.fulfillment.index').'"', false);

    $this->from($stock)->post($store, $fields)->assertSessionHasErrorsIn('skuCreation', ['isbn' => 'Mã SKU đã tồn tại.']);

    $fields['cover_type'] = 'Bìa cứng';
    $fields['volume_number'] = 2;
    $sku = 'BV-9780306406157-BC-T2-2024';
    $this->post($store, $fields)->assertRedirect(route('staff.inventory.index', ['sku' => $sku]))
        ->assertSessionHas('notice', 'Đã tạo mã SKU '.$sku.'.');
    $this->assertDatabaseHas('book_variants', [
        'book_id' => $variant->book_id, 'sku' => $sku, 'isbn' => '9780306406157',
        'cover_type' => 'Bìa cứng', 'volume_number' => 2, 'publication_year' => 2024,
        'original_price' => $variant->original_price, 'sale_price' => $variant->sale_price, 'stock_on_hand' => 0,
    ]);

    $fields['isbn'] = '0-306-40615-2';
    $this->post($store, $fields)->assertSessionHasErrorsIn('skuCreation', ['isbn' => 'Mã SKU đã tồn tại.']);
    expect(DB::table('book_variants')->where('sku', $sku)->count())->toBe(1);
    $this->assertDatabaseCount('inventory_movements', 0);
});

it('requires an existing title before creating a sku for an unassigned isbn', function () {
    $this->seed(BookCatalogSeeder::class);
    $staff = User::factory()->create(['role' => 2, 'account_status' => true]);
    $book = DB::table('books')->where('book_code', 'nha-gia-kim')->value('book_id');
    $store = route('staff.inventory.skus.store');
    $fields = ['isbn' => '0-306-40615-2', 'cover_type' => 'Bìa mềm', 'publication_year' => 2025];

    $this->actingAs($staff)->from(route('staff.inventory.index'))->post($store, $fields)
        ->assertSessionHasErrorsIn('skuCreation', ['book_id']);
    $this->post($store, array_replace($fields, ['isbn' => '9780306406150', 'book_id' => $book]))
        ->assertSessionHasErrorsIn('skuCreation', ['isbn']);
    $sku = 'BV-9780306406157-BM-2025';
    $this->assertDatabaseMissing('book_variants', ['sku' => $sku]);

    $this->post($store, $fields + ['book_id' => $book])->assertRedirect(route('staff.inventory.index', ['sku' => $sku]));
    $this->assertDatabaseHas('book_variants', ['book_id' => $book, 'sku' => $sku, 'volume_number' => null]);
});

it('records stock movements from a book code or scanned isbn and asks for a sku when the code is ambiguous', function () {
    $this->seed(BookCatalogSeeder::class);
    $staff = User::factory()->create(['role' => 2, 'account_status' => true]);
    $sku = 'BV-DEMO-NHA-GIA-KIM';
    $variant = DB::table('book_variants')->where('sku', $sku)->first();
    DB::table('book_variants')->where('sku', $sku)->update(['isbn' => '0-306-40615-2']);
    $stock = route('staff.inventory.index');
    $store = route('staff.inventory.store');
    $fields = fn (string $code, string $direction = 'in'): array => [
        'sku' => $code, 'direction' => $direction, 'quantity' => 2,
        'note' => 'Kiểm kê kho', 'request_token' => (string) Str::uuid(),
    ];

    $this->actingAs($staff)->get(route('staff.inventory.index', ['sku' => $sku]))->assertOk()
        ->assertSee('id="inventory-sku" name="sku" type="text"', false)
        ->assertSee('aria-controls="inventory-sku" data-scan-book', false)
        ->assertSee('value="'.$sku.'"', false);
    $this->post($store, $fields('nha-gia-kim'))->assertRedirect($stock)->assertSessionHasNoErrors();
    $this->post($store, $fields('9780306406157', 'out'))->assertRedirect($stock)->assertSessionHasNoErrors();

    DB::table('book_variants')->insert([
        'book_id' => $variant->book_id, 'sku' => 'BV-NGK-BIA-CUNG', 'isbn' => '9780306406157',
        'cover_type' => 'Bìa cứng', 'publication_year' => 2025, 'original_price' => 150000, 'sale_price' => 140000,
    ]);

    $this->from($stock)->post($store, $fields('nha-gia-kim'))->assertSessionHasErrors([
        'sku' => 'Mã này khớp nhiều phiên bản sách. Vui lòng nhập hoặc quét đúng SKU.',
    ]);
    $this->post($store, $fields('9780306406157'))->assertSessionHasErrors('sku');
    $this->post($store, $fields('MA-KHONG-CO'))->assertSessionHasErrors('sku');
    $this->assertDatabaseCount('inventory_movements', 2);
    $this->assertDatabaseHas('inventory_movements', ['sku' => $sku, 'direction' => 'out', 'quantity' => 2]);
    $this->assertDatabaseHas('book_variants', ['sku' => $sku, 'stock_on_hand' => 0]);

    $this->post($store, $fields('BV-NGK-BIA-CUNG'))->assertRedirect($stock)->assertSessionHasNoErrors();
    $this->assertDatabaseHas('book_variants', ['sku' => 'BV-NGK-BIA-CUNG', 'stock_on_hand' => 2]);
});

it('rejects a whole order when one sku is unavailable, then reserves and releases all selected skus once', function () {
    $this->seed(BookCatalogSeeder::class);
    $customer = User::factory()->create();
    $first = DB::table('book_variants')->where('sku', 'BV-DEMO-NHA-GIA-KIM');
    $second = DB::table('book_variants')->where('sku', 'BV-DEMO-BAN-DO-BAU-TROI');
    $first->update(['stock_on_hand' => 2]);
    $order = (string) Str::ulid();
    $details = ['name' => 'An', 'phone_number' => '0912345678', 'address' => '12 Nguyễn Huệ', 'payment_method' => 'cod'];

    $this->actingAs($customer)->withSession([
        'bookverse_cart' => ['nha-gia-kim' => 2, 'ban-do-bau-troi' => 1],
        'bookverse_checkout' => ['nha-gia-kim' => 2, 'ban-do-bau-troi' => 1],
        'bookverse_invoice_code' => $order,
    ])->get(route('checkout'))->assertOk()->assertSee('Phiên bản này đã hết hàng.');
    $this->from(route('checkout'))->post(route('checkout.confirm'), $details)
        ->assertRedirect(route('checkout'))->assertSessionHasErrors('inventory');

    $this->assertDatabaseCount('orders', 0);
    $this->assertDatabaseCount('checkout_invoices', 0);
    $this->assertDatabaseCount('order_inventory_items', 0);
    $this->assertDatabaseHas('checkout_requests', ['order_code' => $order, 'status' => 'rejected', 'payload' => null]);
    expect((int) $first->value('stock_reserved'))->toBe(0);

    $second->update(['stock_on_hand' => 1]);
    $retry = $this->post(route('checkout.confirm'), $details);
    $newOrder = DB::table('orders')->sole()->order_code;
    expect($newOrder)->not->toBe($order);
    $order = $newOrder;
    $invoiceUrl = route('checkout.invoice', $order);
    $retry->assertRedirect($invoiceUrl);
    $this->post(route('checkout.confirm'), $details)->assertRedirect($invoiceUrl);
    $this->assertDatabaseCount('orders', 1);
    $this->assertDatabaseCount('order_inventory_items', 2);
    $this->assertDatabaseHas('book_variants', ['sku' => 'BV-DEMO-NHA-GIA-KIM', 'stock_on_hand' => 2, 'stock_reserved' => 2]);
    $this->assertDatabaseHas('book_variants', ['sku' => 'BV-DEMO-BAN-DO-BAU-TROI', 'stock_on_hand' => 1, 'stock_reserved' => 1]);

    $otherCustomer = User::factory()->create();
    $this->actingAs($otherCustomer)->withSession([
        'bookverse_cart' => ['nha-gia-kim' => 1],
        'bookverse_checkout' => ['nha-gia-kim' => 1],
        'bookverse_invoice_code' => (string) Str::ulid(),
    ])->post(route('checkout.confirm'), $details)->assertSessionHasErrors('inventory');
    $this->assertDatabaseCount('orders', 1);

    $this->actingAs($customer)->patch(route('orders.cancel', $order))->assertSessionHas('success');
    $this->patch(route('orders.cancel', $order))->assertSessionHas('notice');
    $this->assertDatabaseHas('orders', ['order_code' => $order, 'status' => 'canceled']);
    expect((int) $first->value('stock_reserved'))->toBe(0)
        ->and((int) $second->value('stock_reserved'))->toBe(0);
    $this->assertDatabaseCount('inventory_movements', 0);
});

it('protects reserved stock and records one movement each for shipment and return', function () {
    $this->seed(BookCatalogSeeder::class);
    $customer = User::factory()->create();
    $staff = User::factory()->create(['role' => 2, 'account_status' => true]);
    $sku = 'BV-DEMO-NHA-GIA-KIM';
    DB::table('book_variants')->where('sku', $sku)->update(['stock_on_hand' => 5]);
    $order = (string) Str::ulid();

    $this->actingAs($customer)->withSession([
        'bookverse_cart' => ['nha-gia-kim' => 2],
        'bookverse_checkout' => ['nha-gia-kim' => 2],
        'bookverse_invoice_code' => $order,
    ])->post(route('checkout.confirm'), ['name' => 'An', 'phone_number' => '0912345678', 'address' => '12 Nguyễn Huệ'])
        ->assertRedirect(route('checkout.invoice', $order));

    $this->actingAs($staff)->post(route('staff.inventory.store'), [
        'sku' => $sku, 'direction' => 'out', 'quantity' => 4,
        'note' => 'Xuất điều chỉnh', 'request_token' => (string) Str::uuid(),
    ])->assertSessionHasErrors('quantity');
    $this->assertDatabaseCount('inventory_movements', 0);

    $fulfillment = route('staff.fulfillment.update', $order);
    $this->get(route('staff.fulfillment.index'))->assertOk()->assertDontSee($sku)->assertSee('Nhà Giả Kim × 2');
    $variantId = DB::table('book_variants')->where('sku', $sku)->value('variant_id');
    $this->patch($fulfillment, ['status' => 'pending', 'codes' => [$variantId => $sku]])
        ->assertRedirect(route('staff.fulfillment.index'))->assertSessionHasNoErrors();
    foreach (['packed', 'packed'] as $status) {
        $this->patch($fulfillment, ['status' => $status])->assertRedirect(route('staff.fulfillment.index'));
    }
    $this->assertDatabaseHas('orders', ['order_code' => $order, 'status' => 'shipping']);
    $this->assertDatabaseHas('book_variants', ['sku' => $sku, 'stock_on_hand' => 3, 'stock_reserved' => 0]);
    $this->assertDatabaseHas('inventory_movements', ['sku' => $sku, 'direction' => 'out', 'quantity' => 2, 'order_code' => $order]);
    $this->assertDatabaseCount('inventory_movements', 1);

    $this->actingAs($customer)->patch(route('orders.receive', $order))->assertSessionHas('success');
    $this->post(route('orders.return', $order))->assertSessionHas('success');
    $this->actingAs($staff)->patch($fulfillment, ['status' => 'return_requested'])->assertRedirect(route('staff.fulfillment.index'));
    $this->patch($fulfillment, ['status' => 'return_requested'])->assertRedirect(route('staff.fulfillment.index'));

    $this->assertDatabaseHas('orders', ['order_code' => $order, 'status' => 'returned']);
    $this->assertDatabaseHas('book_variants', ['sku' => $sku, 'stock_on_hand' => 5, 'stock_reserved' => 0]);
    $this->assertDatabaseHas('inventory_movements', ['sku' => $sku, 'direction' => 'in', 'quantity' => 2, 'order_code' => $order]);
    $this->assertDatabaseCount('inventory_movements', 2);
});

it('keeps a stocked sku when an admin takes its book off sale', function () {
    $this->seed(BookCatalogSeeder::class);
    $admin = User::factory()->create(['role' => 3, 'account_status' => true]);
    $sku = 'BV-DEMO-NHA-GIA-KIM';
    $variants = DB::table('book_variants')->where('sku', $sku);
    $book = $variants->value('book_id');
    $variants->update(['stock_on_hand' => 3]);

    $this->actingAs($admin)->delete(route('admin.books.destroy', $book))
        ->assertRedirect(route('admin.books.index'))->assertSessionHas('success', 'Đã ngừng kinh doanh đầu sách. Các SKU còn tồn kho được giữ lại.');

    $this->assertDatabaseHas('books', ['book_id' => $book, 'status' => 0]);
    $this->assertDatabaseHas('book_variants', ['sku' => $sku, 'stock_on_hand' => 3]);
});
