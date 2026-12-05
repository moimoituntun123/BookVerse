<?php

use App\Models\User;
use Database\Seeders\BookCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(BookCatalogSeeder::class);
    $this->buyer = User::factory()->create();
    $this->bookId = DB::table('books')->where('book_code', 'nha-gia-kim')->value('book_id');
    DB::table('book_variants')->where('book_id', $this->bookId)->update(['stock_on_hand' => 10]);
    $this->variantId = DB::table('book_variants')->where('book_id', $this->bookId)->value('variant_id');
    $this->code = (string) Str::ulid();
    $this->actingAs($this->buyer)->withSession([
        'bookverse_invoice_code' => $this->code,
        'bookverse_cart' => ['nha-gia-kim' => 2],
        'bookverse_checkout' => ['nha-gia-kim' => 2],
    ])->post(route('checkout.confirm'), [
        'name' => 'An', 'phone_number' => '0912345678', 'address' => '12 Nguyễn Huệ',
    ])->assertRedirect(route('checkout.invoice', $this->code));
    $this->reviewUrl = route('orders.review', [$this->code, $this->bookId]);
});

it('requires the buyer to confirm receipt before rating a purchased title', function () {
    $receive = route('orders.receive', $this->code);
    $this->get(route('books.show', 'nha-gia-kim'))->assertOk()->assertSee('0.0 sao');
    $this->patch($receive)->assertSessionHas('notice');
    $this->post($this->reviewUrl, ['stars' => 5])->assertSessionHasErrors('order');
    $this->patch(route('staff.fulfillment.update', $this->code), ['status' => 'pending'])->assertForbidden();

    $staff = User::factory()->create(['role' => 2, 'account_status' => 1]);
    $this->actingAs($staff)->get(route('staff.fulfillment.index'))->assertOk()->assertSee($this->code);
    $this->patch(route('staff.fulfillment.update', $this->code), [
        'status' => 'pending', 'codes' => [$this->variantId => 'BV-DEMO-NHA-GIA-KIM'],
    ])->assertSessionHasNoErrors();
    $this->patch(route('staff.fulfillment.update', $this->code), ['status' => 'packed'])->assertRedirect();
    $this->patch($receive)->assertNotFound();
    $this->actingAs($this->buyer)->post($this->reviewUrl, ['stars' => 5])->assertSessionHasErrors('order');
    $this->patch($receive)->assertSessionHas('success');
    $this->get(route('orders.index'))->assertOk()->assertSee($this->reviewUrl);
    $otherBook = DB::table('books')->where('book_id', '!=', $this->bookId)->value('book_id');
    $this->post(route('orders.review', [$this->code, $otherBook]), ['stars' => 5])->assertNotFound();
    $this->actingAs($staff)->post($this->reviewUrl, ['stars' => 4])->assertNotFound();
    $this->actingAs($this->buyer)->post($this->reviewUrl, ['stars' => 6])->assertSessionHasErrors('stars');
    $this->post($this->reviewUrl, ['stars' => 5])->assertSessionHas('success');
    $this->post($this->reviewUrl, ['stars' => 1])->assertSessionHasErrors('review');
    $this->post(route('orders.return', $this->code))->assertSessionHasErrors('order');
    $this->get(route('orders.index'))->assertSee('Bạn đã đánh giá 5 sao')->assertDontSee($this->reviewUrl);
    $this->assertDatabaseCount('book_reviews', 1);
});

it('averages one vote per buyer across orders and quantities', function () {
    DB::table('orders')->where('order_code', $this->code)->update(['status' => 'completed']);
    $this->post($this->reviewUrl, ['stars' => 2])->assertSessionHasErrors('order');
    $this->patch(route('orders.receive', $this->code))->assertSessionHas('success');
    $this->post($this->reviewUrl, ['stars' => 4])->assertSessionHas('success');
    foreach ([$this->buyer, User::factory()->create()] as $buyer) {
        $code = (string) Str::ulid();
        $this->actingAs($buyer)->withSession([
            'bookverse_invoice_code' => $code,
            'bookverse_cart' => ['nha-gia-kim' => 1], 'bookverse_checkout' => ['nha-gia-kim' => 1],
        ])->post(route('checkout.confirm'), [
            'name' => 'An', 'phone_number' => '0912345678', 'address' => '12 Nguyễn Huệ',
        ])->assertRedirect(route('checkout.invoice', $code));
        DB::table('orders')->where('order_code', $code)->update(['status' => 'shipping']);
        $this->patch(route('orders.receive', $code))->assertSessionHas('success');
        $result = $this->post(route('orders.review', [$code, $this->bookId]), ['stars' => 3]);
        if ($buyer->is($this->buyer)) {
            $result->assertSessionHasErrors('review');
        } else {
            $result->assertSessionHas('success');
        }
    }
    $this->get(route('home'))->assertOk()->assertSee('3.5 sao');
    $this->get(route('books.show', 'nha-gia-kim'))->assertOk()->assertSee('3.5 sao')->assertSee('(2 đánh giá)');
});

it('locks reviews as soon as a return is requested and after it is processed', function () {
    $return = route('orders.return', $this->code);
    $this->post($return)->assertSessionHasErrors('order');
    $staff = User::factory()->create(['role' => 2, 'account_status' => 1]);
    $this->actingAs($staff);
    $this->patch(route('staff.fulfillment.update', $this->code), [
        'status' => 'pending', 'codes' => [$this->variantId => 'BV-DEMO-NHA-GIA-KIM'],
    ])->assertSessionHasNoErrors();
    $this->patch(route('staff.fulfillment.update', $this->code), ['status' => 'packed'])->assertRedirect();
    $this->actingAs($this->buyer)->patch(route('orders.receive', $this->code))->assertSessionHas('success');
    $this->actingAs($staff)->post($return)->assertNotFound();
    $this->actingAs($this->buyer)->post($return)->assertSessionHas('success');
    $this->post($this->reviewUrl, ['stars' => 4])->assertSessionHasErrors('order');
    $this->get(route('orders.index'))->assertOk()->assertSee('Đã yêu cầu trả hàng')->assertDontSee($this->reviewUrl);
    $this->actingAs($staff)->patch(route('staff.fulfillment.update', $this->code), ['status' => 'return_requested']);
    $this->assertDatabaseHas('orders', ['order_code' => $this->code, 'status' => 'returned']);
    $this->actingAs($this->buyer)->post($this->reviewUrl, ['stars' => 5])->assertSessionHasErrors('order');
    $this->assertDatabaseCount('book_reviews', 0);
});

it('links only unambiguous titles from old invoices and requires a new receipt confirmation', function () {
    $migration = require database_path('migrations/2026_12_03_000000_add_verified_book_reviews.php');
    $migration->down();
    $book = DB::table('books')->where('book_id', $this->bookId)->first();
    DB::table('books')->where('book_id', '!=', $this->bookId)->update(['book_name' => 'Trùng tên']);
    DB::table('checkout_invoices')->where('invoice_code', $this->code)->update([
        'items' => json_encode([
            ['title' => $book->book_name], ['title' => $book->book_name],
            ['title' => 'Trùng tên'], ['title' => 'Sách đã xóa'],
        ], JSON_THROW_ON_ERROR),
    ]);
    DB::table('orders')->where('order_code', $this->code)->update(['status' => 'completed']);
    $migration->up();
    $this->assertDatabaseCount('order_books', 1);
    $this->assertDatabaseHas('order_books', ['order_code' => $this->code, 'book_id' => $this->bookId]);
    $this->post($this->reviewUrl, ['stars' => 5])->assertSessionHasErrors('order');
    $this->patch(route('orders.receive', $this->code))->assertSessionHas('success');
    $this->post($this->reviewUrl, ['stars' => 5])->assertSessionHas('success');
});
