<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

it('deactivates depleted and expired vouchers while keeping the end date inclusive', function () {
    $this->travelTo(now('Asia/Ho_Chi_Minh')->setDate(2026, 11, 29)->setTime(23, 59));
    DB::table('vouchers')->where('voucher_code', 'BOOK10')->update(['end_date' => '2026-11-29']);
    DB::table('vouchers')->where('voucher_code', 'FREESHIP')->update(['quantity' => 0]);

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
        'voucher_type' => 'percent',
        'discount_value' => '20.00',
        'minimum_order_amount' => '100000',
        'maximum_discount' => '40000',
        'start_date' => null,
        'end_date' => null,
        'quantity' => '50',
    ])->assertCreated()->assertJsonPath('status', 1);

    $this->patchJson(route('admin.vouchers.status', 'SAVE20'), ['status' => false])
        ->assertOk()->assertJsonPath('status', 0);

    $this->assertDatabaseHas('vouchers', ['voucher_code' => 'SAVE20', 'status' => 0, 'quantity' => 50]);
    $this->assertDatabaseHas('admin_activity_logs', ['admin_id' => $admin->getKey(), 'action' => 'Tạo voucher SAVE20']);
    $this->assertDatabaseHas('admin_activity_logs', ['admin_id' => $admin->getKey(), 'action' => 'Tạm dừng voucher SAVE20']);
    $this->post(route('vouchers.claim', 'SAVE20'))->assertNotFound();
});

it('rejects a status change by a customer', function () {
    $customer = User::factory()->create(['role' => 1, 'account_status' => true]);

    $this->actingAs($customer)->patchJson(route('admin.vouchers.status', 'BOOK10'), ['status' => false])
        ->assertForbidden();
    $this->assertDatabaseHas('vouchers', ['voucher_code' => 'BOOK10', 'status' => 1]);
});

it('lets visitors open the voucher page and requires login to claim', function () {
    $this->get(route('home'))->assertOk()->assertSee('href="'.route('vouchers.index').'"', false);

    $this->get(route('vouchers.index'))->assertOk()
        ->assertSee('Voucher có thể nhận')
        ->assertSee('BOOK10')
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
