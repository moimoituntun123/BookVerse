<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

it('deactivates depleted and expired vouchers while keeping the end date inclusive', function () {
    $this->travelTo(now('Asia/Ho_Chi_Minh')->setDate(2026, 11, 29)->setTime(23, 59));
    DB::table('vouchers')->where('voucher_code', 'BOOK10')->update(['end_date' => '2026-11-29']);
    DB::table('vouchers')->where('voucher_code', 'FREESHIP')->update(['quantity' => 0, 'requires_claim' => false]);

    $this->artisan('vouchers:deactivate-unavailable')->assertSuccessful();
    $this->assertDatabaseHas('vouchers', ['voucher_code' => 'BOOK10', 'status' => 1]);
    $this->assertDatabaseHas('vouchers', ['voucher_code' => 'FREESHIP', 'status' => 0]);

    $this->travel(1)->minutes();
    $this->get(route('vouchers.index'))->assertOk()->assertDontSee('BOOK10');
    $this->assertDatabaseHas('vouchers', ['voucher_code' => 'BOOK10', 'status' => 0]);
});

it('lets an admin save and deactivate a real voucher', function () {
    $admin = User::factory()->create(['role' => 3, 'account_status' => true]);

    $this->actingAs($admin)->postJson(route('admin.vouchers.store'), [
        'voucher_code' => 'SAVE20',
        'voucher_name' => 'Voucher giảm 20%',
        'description' => 'Áp dụng cho đơn sách từ 100.000đ.',
        'voucher_type' => 'percent',
        'discount_value' => '20.00',
        'minimum_order_amount' => '100000',
        'maximum_discount' => '40000',
        'start_date' => null,
        'end_date' => null,
        'quantity' => '50',
    ])->assertCreated()->assertJsonPath('status', 1)
        ->assertJsonPath('description', 'Áp dụng cho đơn sách từ 100.000đ.');

    $this->get(route('vouchers.index'))->assertOk()->assertSee('Áp dụng cho đơn sách từ 100.000đ.');

    $this->patchJson(route('admin.vouchers.status', 'SAVE20'), ['status' => false])
        ->assertOk()->assertJsonPath('status', 0);

    $this->assertDatabaseHas('vouchers', ['voucher_code' => 'SAVE20', 'status' => 0, 'quantity' => 50]);
    $this->assertDatabaseHas('admin_activity_logs', ['admin_id' => $admin->getKey(), 'action' => 'Tạo voucher SAVE20']);
    $this->assertDatabaseHas('admin_activity_logs', ['admin_id' => $admin->getKey(), 'action' => 'Tạm dừng voucher SAVE20']);
    $this->post(route('vouchers.claim', 'SAVE20'))->assertNotFound();
});

it('updates, preserves and clears an optional voucher description', function () {
    $admin = User::factory()->create(['role' => 3, 'account_status' => true]);
    $url = route('admin.vouchers.update', 'BOOK10');
    $fields = [
        'voucher_name' => 'Giảm 10% tiền sách', 'voucher_type' => 'percent', 'discount_value' => 10,
        'minimum_order_amount' => 0, 'maximum_discount' => null, 'start_date' => null,
        'end_date' => null, 'quantity' => null, 'status' => true,
    ];

    $this->actingAs($admin)->patchJson($url, $fields + ['description' => 'Ưu đãi mỗi ngày.'])
        ->assertOk()->assertJsonPath('description', 'Ưu đãi mỗi ngày.');
    $this->patchJson($url, $fields)->assertOk()->assertJsonPath('description', 'Ưu đãi mỗi ngày.');
    $this->patchJson($url, $fields + ['description' => str_repeat('a', 1001)])
        ->assertUnprocessable()->assertJsonValidationErrors('description');
    $this->patchJson($url, $fields + ['description' => null])->assertOk()->assertJsonPath('description', null);
    $this->assertDatabaseHas('vouchers', ['voucher_code' => 'BOOK10', 'description' => null]);
});

it('rejects a status change by a customer', function () {
    $customer = User::factory()->create(['role' => 1, 'account_status' => true]);

    $this->actingAs($customer)->patchJson(route('admin.vouchers.status', 'BOOK10'), ['status' => false])
        ->assertForbidden();
    $this->assertDatabaseHas('vouchers', ['voucher_code' => 'BOOK10', 'status' => 1]);
});

it('restores an ended voucher only after its unavailable conditions are corrected', function (
    ?string $endDate,
    int $quantity,
    array $invalid,
    array $errors,
    array $valid,
) {
    $this->travelTo(now('Asia/Ho_Chi_Minh')->setDate(2026, 12, 5));
    $admin = User::factory()->create(['role' => 3, 'account_status' => true]);
    DB::table('vouchers')->where('voucher_code', 'BOOK10')->update([
        'start_date' => null, 'end_date' => $endDate, 'quantity' => $quantity, 'status' => 0, 'requires_claim' => false,
    ]);
    $url = route('admin.vouchers.restore', 'BOOK10');

    $this->actingAs($admin)->patchJson($url, $invalid)->assertUnprocessable()->assertJsonValidationErrors($errors);
    $this->assertDatabaseHas('vouchers', ['voucher_code' => 'BOOK10', 'status' => 0, 'quantity' => $quantity, 'end_date' => $endDate]);

    $this->patchJson($url, $valid)->assertOk()
        ->assertJsonPath('status', 1)
        ->assertJsonPath('quantity', $valid['quantity'] ?? $quantity)
        ->assertJsonPath('end_date', $valid['end_date'] ?? $endDate);
    $this->assertDatabaseHas('admin_activity_logs', ['admin_id' => $admin->getKey(), 'action' => 'Khôi phục voucher BOOK10']);
    $this->patchJson($url, $valid)->assertConflict();
})->with([
    'expired' => ['2026-12-04', 7, ['end_date' => '2026-12-04'], ['end_date'], ['end_date' => '2026-12-05']],
    'depleted' => [null, 0, ['quantity' => 0], ['quantity'], ['quantity' => 10]],
    'expired and depleted' => ['2026-12-04', 0, [], ['end_date', 'quantity'], ['end_date' => '2026-12-31', 'quantity' => 10]],
]);

it('lets visitors open the voucher page and requires login to claim', function () {
    DB::table('vouchers')->where('voucher_code', 'FREESHIP')->update(['requires_claim' => false]);
    $this->get(route('home'))->assertOk()->assertSee('href="'.route('vouchers.index').'"', false);

    $this->get(route('vouchers.index'))->assertOk()
        ->assertSee('Voucher ưu đãi')
        ->assertSee('Voucher của tôi')
        ->assertDontSee('Voucher có thể nhận')
        ->assertDontSee('Voucher công khai')
        ->assertSee('BOOK10')
        ->assertSee('FREESHIP')
        ->assertSee('Nhập mã trực tiếp khi thanh toán.')
        ->assertSee('Đăng nhập để nhận');

    $this->post(route('vouchers.claim', 'BOOK10'))->assertRedirect(route('login'));
    $this->assertDatabaseCount('user_vouchers', 0);
});

it('keeps claimed vouchers per account and ignores repeated claims', function () {
    $owner = User::factory()->create();
    $otherUser = User::factory()->create();

    $this->actingAs($owner)->post(route('vouchers.claim', 'BOOK10'))
        ->assertRedirect(route('vouchers.index'))
        ->assertSessionHas('success', 'Đã nhận voucher BOOK10.');

    $this->post(route('vouchers.claim', 'BOOK10'))->assertRedirect(route('vouchers.index'));

    $this->assertDatabaseCount('user_vouchers', 1);
    $this->assertDatabaseHas('user_vouchers', [
        'user_id' => $owner->getKey(),
        'voucher_code' => 'BOOK10',
    ]);

    $this->get(route('vouchers.index'))->assertOk()
        ->assertDontSee(route('vouchers.claim', 'BOOK10'))
        ->assertSee(route('vouchers.claim', 'FREESHIP'));

    $this->actingAs($otherUser)->get(route('vouchers.index'))->assertOk()
        ->assertSee(route('vouchers.claim', 'BOOK10'));
});

it('rejects a voucher code outside the current catalog', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('vouchers.claim', 'INVALID'))
        ->assertNotFound();

    $this->assertDatabaseCount('user_vouchers', 0);
});

it('allocates each voucher claim slot to one account and keeps it active for the owners', function () {
    DB::table('vouchers')->where('voucher_code', 'BOOK10')->update(['quantity' => 2]);
    $first = User::factory()->create();
    $second = User::factory()->create();
    $third = User::factory()->create();
    $claimUrl = route('vouchers.claim', 'BOOK10');

    $this->actingAs($first)->post($claimUrl)->assertRedirect(route('vouchers.index'));
    $this->post($claimUrl)->assertSessionHas('success', 'Bạn đã sở hữu voucher BOOK10.');
    $this->assertDatabaseHas('vouchers', ['voucher_code' => 'BOOK10', 'quantity' => 1, 'status' => 1]);

    $this->actingAs($second)->post($claimUrl)->assertRedirect(route('vouchers.index'));
    $this->post($claimUrl)->assertSessionHas('success', 'Bạn đã sở hữu voucher BOOK10.');
    $this->actingAs($third)->post($claimUrl)->assertRedirect(route('vouchers.index'))->assertSessionHasErrors('voucher');
    $this->get(route('vouchers.index'))->assertOk()->assertDontSee($claimUrl);
    $this->assertDatabaseCount('user_vouchers', 2);
    $this->artisan('vouchers:deactivate-unavailable')->assertSuccessful();
    $this->assertDatabaseHas('vouchers', ['voucher_code' => 'BOOK10', 'quantity' => 0, 'status' => 1]);
});
