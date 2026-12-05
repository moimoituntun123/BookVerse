<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Support\Inventory;
use App\Support\RolePermissions;
use Illuminate\Contracts\View\View;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PosController extends Controller
{
    public function create(Request $request): View
    {
        $this->authorizeSales($request);

        return view('staff.pos.create');
    }

    public function search(Request $request): JsonResponse
    {
        $this->authorizeSales($request);
        $query = $request->query('code');
        $code = is_string($query) ? trim($query) : '';
        abort_if($code === '' || mb_strlen($code) > 64, 422, 'Mã sách không hợp lệ.');

        $variant = Inventory::variants()
            ->addSelect('books.book_code', 'book_images.image_path')
            ->leftJoin('book_images', function ($join): void {
                $join->on('book_images.book_id', '=', 'books.book_id')->where('book_images.is_primary', true);
            })
            ->where('books.status', 1)->where('book_variants.status', 1)
            ->where(function ($query) use ($code): void {
                $query->where('book_variants.sku', $code)
                    ->orWhere('book_variants.isbn', $code)
                    ->orWhere('books.book_code', $code);
            })
            ->orderByRaw('CASE WHEN book_variants.sku = ? THEN 0 ELSE 1 END', [$code])
            ->orderBy('book_variants.variant_id')->first();

        if (! $variant) {
            return response()->json(['message' => 'Không tìm thấy sách với mã vừa nhập.'], 404);
        }

        return response()->json([
            'variant_id' => $variant->variant_id,
            'code' => $variant->book_code,
            'sku' => $variant->sku,
            'name' => $variant->book_name,
            'price' => (int) round($variant->sale_price),
            'stock' => (int) $variant->stock_available,
            'image' => $variant->image_path ? asset($variant->image_path) : asset('images/books/placeholder.svg'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeSales($request);
        $data = $request->validate([
            'pos_token' => ['required', 'string', 'size:32', 'alpha_num'],
            'cash_received' => ['required', 'integer', 'min:0'],
            'discount' => ['nullable', 'integer', 'min:0'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.variant_id' => ['required', 'integer', 'distinct'],
            'lines.*.quantity' => ['required', 'integer', 'min:1', 'max:10000'],
        ], [
            'lines.required' => 'Vui lòng thêm ít nhất một cuốn sách.',
            'lines.min' => 'Vui lòng thêm ít nhất một cuốn sách.',
            'cash_received.required' => 'Vui lòng nhập số tiền khách đưa.',
        ]);

        $staffId = $request->user()->getKey();
        $sales = DB::table('orders')->where('staff_id', $staffId)->where('pos_token', $data['pos_token']);
        $existing = $sales->value('order_code');
        if ($existing) {
            return redirect()->route('staff.pos.invoice', $existing);
        }

        $code = (string) Str::ulid();
        $discount = (int) ($data['discount'] ?? 0);

        try {
            DB::transaction(function () use ($staffId, $data, $discount, $code): void {
                $ids = collect($data['lines'])->pluck('variant_id')->map(fn ($id) => (int) $id)->values();
                $variants = Inventory::variants()->addSelect('books.book_code')
                    ->whereIn('book_variants.variant_id', $ids)
                    ->where('books.status', 1)->where('book_variants.status', 1)
                    ->orderBy('book_variants.variant_id')->lockForUpdate()->get()->keyBy('variant_id');

                if ($variants->count() !== $ids->count()) {
                    throw ValidationException::withMessages(['lines' => 'Một sản phẩm không còn kinh doanh hoặc không tồn tại.']);
                }

                $items = collect($data['lines'])->map(function (array $line) use ($variants) {
                    $variant = $variants->get((int) $line['variant_id']);
                    $quantity = (int) $line['quantity'];
                    if ($quantity > (int) $variant->stock_available) {
                        throw ValidationException::withMessages(['lines' => "Sách {$variant->book_name} chỉ còn {$variant->stock_available} cuốn."]);
                    }
                    $unitPrice = (int) round($variant->sale_price);

                    return [
                        'variant_id' => $variant->variant_id,
                        'book_id' => $variant->book_id,
                        'code' => $variant->book_code,
                        'sku' => $variant->sku,
                        'title' => $variant->book_name,
                        'quantity' => $quantity,
                        'unit_price' => $unitPrice,
                        'line_total' => $unitPrice * $quantity,
                    ];
                });

                $subtotal = (int) $items->sum('line_total');
                if ($discount > $subtotal) {
                    throw ValidationException::withMessages(['discount' => 'Giảm giá không được lớn hơn tổng tiền hàng.']);
                }
                $total = $subtotal - $discount;
                $cash = (int) $data['cash_received'];
                if ($cash < $total) {
                    throw ValidationException::withMessages(['cash_received' => 'Số tiền khách đưa chưa đủ thanh toán.']);
                }
                $now = now();

                DB::table('orders')->insert([
                    'order_code' => $code, 'pos_token' => $data['pos_token'], 'customer_id' => null,
                    'staff_id' => $staffId, 'shipping_address' => 'Bán trực tiếp tại quầy',
                    'ordered_at' => $now, 'subtotal' => $subtotal, 'shipping' => 0, 'discount' => $discount,
                    'total' => $total, 'cash_received' => $cash, 'change_amount' => $cash - $total,
                    'payment_method' => 'cash', 'status' => 'completed', 'note' => 'Bán hàng tại quầy',
                ]);
                DB::table('checkout_invoices')->insert([
                    'invoice_code' => $code, 'customer_id' => null, 'recipient_name' => 'Khách mua tại quầy',
                    'phone_number' => null, 'shipping_address' => 'Bán trực tiếp tại quầy',
                    'items' => $items->toJson(JSON_THROW_ON_ERROR), 'subtotal' => $subtotal,
                    'discount' => $discount, 'shipping' => 0, 'total' => $total, 'created_at' => $now,
                ]);
                DB::table('order_books')->insert($items->pluck('book_id')->unique()->map(fn ($id) => [
                    'order_code' => $code, 'book_id' => $id,
                ])->values()->all());
                Inventory::sellAtCounter($code, $items->map(fn (array $item) => [
                    'variant' => $variants->get($item['variant_id']),
                    'quantity' => $item['quantity'],
                ]), $staffId);
            }, 3);
        } catch (UniqueConstraintViolationException) {
            $existing = $sales->value('order_code');
            if ($existing) {
                return redirect()->route('staff.pos.invoice', $existing);
            }
            throw ValidationException::withMessages(['pos_token' => 'Giao dịch đã được xử lý, vui lòng kiểm tra lại.']);
        }

        return redirect()->route('staff.pos.invoice', $code);
    }

    public function invoice(Request $request, string $code): View
    {
        $this->authorizeSales($request);
        $invoice = DB::table('checkout_invoices')->join('orders', 'orders.order_code', '=', 'checkout_invoices.invoice_code')
            ->join('users', 'users.user_id', '=', 'orders.staff_id')
            ->where('checkout_invoices.invoice_code', $code)->where('orders.staff_id', $request->user()->getKey())
            ->whereNotNull('orders.pos_token')
            ->first(['checkout_invoices.*', 'orders.ordered_at', 'orders.cash_received', 'orders.change_amount', 'users.name as staff_name']);
        abort_unless($invoice, 404);

        return view('staff.pos.invoice', ['invoice' => $invoice, 'items' => json_decode($invoice->items, true, flags: JSON_THROW_ON_ERROR)]);
    }

    private function authorizeSales(Request $request): void
    {
        abort_unless(RolePermissions::allows((int) $request->user()->role, 'orders'), 403);
    }
}
