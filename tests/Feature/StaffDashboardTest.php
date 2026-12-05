<?php

use App\Models\User;
use Database\Seeders\BookCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

it('loads real catalog counts and recent orders for staff', function () {
    $this->seed(BookCatalogSeeder::class);
    $staff = User::factory()->create(['role' => 2, 'account_status' => true]);
    $customer = User::factory()->create(['name' => 'Khách mua sách']);
    $inactiveBook = DB::table('books')->where('book_code', 'nha-gia-kim');
    $inactiveBook->update(['status' => 0]);
    $inactiveVariant = DB::table('book_variants')->where('book_id', '!=', $inactiveBook->value('book_id'))->first();
    DB::table('book_variants')->where('variant_id', $inactiveVariant->variant_id)->update(['status' => 0]);

    $codes = [];
    foreach (['pending', 'packed', 'shipping', 'completed'] as $index => $status) {
        $codes[$status] = (string) Str::ulid();
        DB::table('orders')->insert([
            'order_code' => $codes[$status],
            'customer_id' => $customer->getKey(),
            'shipping_address' => 'BookVerse',
            'ordered_at' => now()->addMinutes($index),
            'subtotal' => 120000,
            'shipping' => 15000,
            'discount' => 0,
            'total' => 135000,
            'status' => $status,
        ]);
    }

    $response = $this->actingAs($staff)->get(route('staff.dashboard'))->assertOk()
        ->assertSee('Tổng quan công việc')
        ->assertSee(route('staff.orders.show', $codes['packed']), false);
    $overview = $response->viewData('overviewData');

    expect($overview['bookCount'])->toBe(DB::table('books')->count() - 1)
        ->and($overview['variantCount'])->toBe(DB::table('book_variants')->count() - 2)
        ->and($overview['pendingCount'])->toBe(1)
        ->and($overview['shippingCount'])->toBe(1)
        ->and($overview['workOrders']->pluck('order_code')->all())->toBe([$codes['packed'], $codes['pending']])
        ->and($overview['workOrders']->first()->name)->toBe($customer->name)
        ->and((int) $overview['workOrders']->first()->total)->toBe(135000)
        ->and($overview['recentOrders']->first()->order_code)->toBe($codes['completed']);
});

it('opens the database catalog from the old staff catalog link', function () {
    $this->seed(BookCatalogSeeder::class);
    $staff = User::factory()->create(['role' => 2, 'account_status' => true]);

    $this->actingAs($staff)->get(route('staff.dashboard', ['view' => 'catalog']))->assertRedirect(route('staff.catalog.index'));
    $this->get(route('staff.catalog.index', ['q' => 'BV-DEMO-NHA-GIA-KIM']))
        ->assertOk()->assertSee('Nhà Giả Kim')->assertSee('BV-DEMO-NHA-GIA-KIM')
        ->assertDontSee('BV-DEMO-BAN-DO-BAU-TROI');
});
