<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

it('shows only the customer’s orders and cancels only their pending orders', function () {
    $customer = User::factory()->create();
    $other = User::factory()->create();
    $pending = (string) Str::ulid();
    $confirmed = (string) Str::ulid();
    $foreign = (string) Str::ulid();
    $amounts = ['shipping_address' => 'BookVerse', 'subtotal' => 120000, 'shipping' => 30000, 'discount' => 0, 'total' => 150000];

    foreach ([
        [$pending, $customer, 'pending'],
        [$confirmed, $customer, 'confirmed'],
        [$foreign, $other, 'pending'],
    ] as [$code, $owner, $status]) {
        DB::table('orders')->insert($amounts + [
            'order_code' => $code,
            'customer_id' => $owner->getKey(),
            'status' => $status,
        ]);
    }

    DB::table('checkout_invoices')->insert($amounts + [
        'invoice_code' => $pending,
        'customer_id' => $customer->getKey(),
        'recipient_name' => $customer->name,
        'phone_number' => '0912345678',
        'items' => '[]',
    ]);
    config(['payment.bank_bin' => '970422', 'payment.account_number' => '0123456789']);

    $this->get(route('orders.index'))->assertRedirect(route('login'));
    $this->actingAs($customer)->get(route('orders.index'))->assertOk()
        ->assertSee($pending)->assertSee($confirmed)->assertDontSee($foreign)
        ->assertSee(route('orders.cancel', $pending))->assertDontSee(route('orders.cancel', $confirmed))
        ->assertSee(route('checkout.invoice', $pending));
    $this->get(route('checkout.invoice', $pending))->assertOk()->assertSee('img.vietqr.io');

    $this->patch(route('orders.cancel', $foreign))->assertNotFound();
    $this->patch(route('orders.cancel', $confirmed))->assertRedirect(route('orders.index'))->assertSessionHas('notice');
    $this->patch(route('orders.cancel', $pending))->assertRedirect(route('orders.index'))->assertSessionHas('success');
    $this->patch(route('orders.cancel', $pending))->assertRedirect(route('orders.index'))->assertSessionHas('notice');

    $this->assertDatabaseHas('orders', ['order_code' => $pending, 'status' => 'canceled']);
    $this->assertDatabaseHas('orders', ['order_code' => $foreign, 'status' => 'pending']);
    $this->assertDatabaseHas('orders', ['order_code' => $confirmed, 'status' => 'confirmed']);
    $this->get(route('orders.index'))->assertOk()->assertSee('Đã hủy')->assertDontSee('Hủy đơn hàng');
    $this->get(route('checkout.invoice', $pending))->assertOk()->assertSee('Đơn hàng đã hủy')->assertDontSee('img.vietqr.io');
});
