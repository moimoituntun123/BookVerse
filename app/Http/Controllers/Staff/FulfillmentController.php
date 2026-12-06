<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Support\BookIsbn;
use App\Support\DashboardOrderMetrics;
use App\Support\Inventory;
use App\Support\RolePermissions;
use App\Support\StaffOrderHistory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class FulfillmentController extends Controller
{
    private const TRANSITIONS = [
        'pending' => ['packed', 'Xác nhận đơn'],
        'confirmed' => ['packed', 'Xác nhận đã đóng gói'],
        'packed' => ['shipping', 'Bàn giao đơn vị vận chuyển'],
        'return_requested' => ['returned', 'Xác nhận đã nhận hàng trả'],
    ];

    private const PAYMENT_LABELS = [
        'bank_transfer' => 'Chuyển khoản bằng mã QR',
        'cod' => 'Thanh toán khi nhận hàng (COD)',
        'cash' => 'Tiền mặt tại quầy',
    ];

    private const ORDER_SCOPES = [
        'all' => ['Tất cả nhóm đơn', null],
        'counter' => ['Bán tại quầy', null],
        'online' => ['Đặt trực tuyến', null],
        'delivery' => ['Đơn giao hàng', ['packed', 'shipping', 'completed']],
        'returns' => ['Hủy / hoàn hàng', ['canceled', 'return_requested', 'returned']],
    ];

    private const QUICK_ORDER_FILTERS = [
        'packed' => 'Cần giao',
        'canceled' => 'Đã hủy',
    ];

    public function index(Request $request): View|RedirectResponse
    {
        abort_unless(RolePermissions::allows((int) $request->user()->role, 'orders'), 403);
        if ($request->routeIs('staff.fulfillment.index')) {
            return redirect()->route('staff.orders.index', $request->only(['scope', 'status', 'q', 'page']));
        }

        $scope = $request->query('scope', 'all');
        $scope = is_string($scope) && isset(self::ORDER_SCOPES[$scope]) ? $scope : 'all';
        [, $statuses] = self::ORDER_SCOPES[$scope];
        $labels = DashboardOrderMetrics::STATUS_LABELS;
        $statusOptions = $statuses === null ? $labels : array_intersect_key($labels, array_flip($statuses));
        $status = $request->query('status');
        $status = is_string($status) && isset($statusOptions[$status]) ? $status : '';
        $search = $request->query('q');
        $search = is_string($search) ? mb_substr(trim($search), 0, 100) : '';

        $query = StaffOrderHistory::query($request->user()->getKey());
        $quickCounts = (clone $query)->select('orders.status')->selectRaw('COUNT(*) as total')
            ->whereIn('orders.status', array_keys(self::QUICK_ORDER_FILTERS))
            ->groupBy('orders.status')->pluck('total', 'status');

        if (in_array($scope, ['online', 'delivery', 'returns'], true)) {
            $query->whereNull('orders.pos_token');
        } elseif ($scope === 'counter') {
            $query->whereNotNull('orders.pos_token');
        }
        if ($statuses !== null) {
            $query->whereIn('orders.status', $statuses);
        }
        if ($status !== '') {
            $query->where('orders.status', $status);
        }
        if ($search !== '') {
            $term = '%'.$search.'%';
            $query->where(function (Builder $query) use ($term): void {
                $query->where('orders.order_code', 'like', $term)
                    ->orWhere('users.name', 'like', $term)
                    ->orWhere('checkout_invoices.recipient_name', 'like', $term)
                    ->orWhereExists(function (Builder $query) use ($term): void {
                        $query->from('order_inventory_items')
                            ->join('book_variants', 'book_variants.variant_id', '=', 'order_inventory_items.variant_id')
                            ->whereColumn('order_inventory_items.order_code', 'orders.order_code')
                            ->where('book_variants.sku', 'like', $term);
                    });
            });
        }
        $orders = $query->selectRaw('CASE WHEN orders.pos_token IS NOT NULL THEN checkout_invoices.items END AS sale_items')
            ->orderByDesc('orders.ordered_at')
            ->orderByDesc('orders.order_code')->simplePaginate(20)->withQueryString();
        $itemsByOrder = $this->inventoryItems()
            ->whereIn('order_code', $orders->pluck('order_code'))
            ->orderBy('book_name')->get(['order_code', 'book_name', 'quantity'])->groupBy('order_code');
        foreach ($orders as $order) {
            if ($order->sale_items !== null) {
                $items = collect(json_decode($order->sale_items, true))->map(fn (array $item) => (object) [
                    'book_name' => $item['title'], 'quantity' => $item['quantity'],
                ]);
                $itemsByOrder->put($order->order_code, $items);
            }
        }

        return view('staff.fulfillment', [
            'orders' => $orders,
            'itemsByOrder' => $itemsByOrder,
            'labels' => $labels,
            'paymentLabels' => self::PAYMENT_LABELS,
            'scope' => $scope,
            'scopeOptions' => array_map(fn (array $definition): string => $definition[0], self::ORDER_SCOPES),
            'search' => $search,
            'statusFilter' => $status,
            'statusOptions' => $statusOptions,
            'quickFilters' => self::QUICK_ORDER_FILTERS,
            'quickCounts' => $quickCounts,
        ]);
    }

    public function show(Request $request, string $code): View|RedirectResponse
    {
        abort_unless(RolePermissions::allows((int) $request->user()->role, 'orders'), 403);
        $order = StaffOrderHistory::query($request->user()->getKey())->where('orders.order_code', $code)
            ->addSelect('checkout_invoices.phone_number', 'checkout_invoices.items')->firstOrFail();
        if ($order->pos_token !== null) {
            return redirect()->route('staff.pos.invoice', $order->order_code);
        }
        $items = (array) json_decode($order->items ?? '[]', true);
        $requiresProductCheck = in_array($order->status, ['pending', 'confirmed'], true)
            || ($order->status === 'packed' && $order->products_verified_at === null);
        $verificationItems = collect();
        if ($requiresProductCheck) {
            $verificationItems = $this->inventoryItems()->where('order_code', $code)->orderBy('book_name')->orderBy('book_variants.variant_id')
                ->get(['book_variants.variant_id', 'book_name', 'cover_type', 'volume_number', 'publication_year', 'quantity']);
            if ($verificationItems->isEmpty()) {
                $verificationItems = $this->legacyVerificationItems($code, $items);
            }
        }

        return view('staff.order', [
            'order' => $order,
            'items' => $items,
            'requiresProductCheck' => $requiresProductCheck,
            'verificationItems' => $verificationItems,
            'labels' => DashboardOrderMetrics::STATUS_LABELS,
            'paymentLabels' => self::PAYMENT_LABELS,
            'transitions' => self::TRANSITIONS,
        ]);
    }

    public function update(Request $request, string $code): RedirectResponse
    {
        abort_unless(RolePermissions::allows((int) $request->user()->role, 'orders'), 403);
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(self::TRANSITIONS))],
            'return_to' => ['sometimes', Rule::in(['orders', 'detail'])],
            'scope' => ['sometimes', Rule::in(array_keys(self::ORDER_SCOPES))],
            'verify_products' => ['sometimes', 'accepted'],
        ]);
        $status = $data['status'];
        $nextStatus = $status === 'packed' && isset($data['verify_products']) ? 'packed' : self::TRANSITIONS[$status][0];
        $staffId = $request->user()->getKey();
        $updated = DB::transaction(function () use ($request, $code, $status, $nextStatus, $staffId): int {
            $order = DB::table('orders')->where('order_code', $code)->where('status', $status)->whereNull('pos_token');
            $changes = ['status' => $nextStatus, 'staff_id' => $staffId];
            if (in_array($nextStatus, ['packed', 'shipping'], true)) {
                $current = (clone $order)->lockForUpdate()->first(['products_verified_at']);
                if ($current === null) {
                    return 0;
                }

                if ($nextStatus === 'shipping' && $current->products_verified_at === null) {
                    throw ValidationException::withMessages(['inventory' => 'Vui lòng đối chiếu sản phẩm trước khi bàn giao đơn.']);
                }
                if ($nextStatus === 'packed' && $status === 'packed' && $current->products_verified_at !== null) {
                    return 0;
                }
            }
            if ($nextStatus === 'packed') {
                $this->verifyBookCodes($request, $code);
                $changes['products_verified_at'] = now();
                $changes['confirmed_by_staff_id'] = $staffId;
            }

            $updated = $order->update($changes);

            if ($updated && in_array($nextStatus, ['shipping', 'returned'], true)) {
                Inventory::applyOrderStatus($code, $nextStatus, $staffId);
            }

            return $updated;
        }, 3);

        $redirect = match ($data['return_to'] ?? null) {
            'orders' => redirect()->route('staff.orders.index', ['scope' => $data['scope'] ?? 'all']),
            'detail' => redirect()->route('staff.orders.show', $code),
            default => redirect()->route('staff.orders.index'),
        };

        $notice = $updated
            ? ($nextStatus === 'packed' ? 'Sản phẩm trùng khớp với đơn hàng. Có thể bàn giao cho đơn vị vận chuyển.' : 'Đã cập nhật đơn hàng.')
            : 'Đơn hàng đã thay đổi. Vui lòng kiểm tra lại.';

        return $redirect->with('notice', $notice);
    }

    private function verifyBookCodes(Request $request, string $code): void
    {
        $items = $this->inventoryItems()->where('order_code', $code)->orderBy('book_variants.variant_id')
            ->lockForUpdate()->get(['book_variants.variant_id', 'sku', 'isbn']);
        $needsReservation = $items->isEmpty();
        if ($needsReservation) {
            $invoice = StaffOrderHistory::query($request->user()->getKey())->where('orders.order_code', $code)
                ->select('checkout_invoices.items')->value('checkout_invoices.items');
            $items = $this->legacyVerificationItems($code, (array) json_decode($invoice ?? '[]', true), lock: true);
            if ($items->isEmpty()) {
                throw ValidationException::withMessages(['inventory' => 'Đơn hàng thiếu dữ liệu phiên bản sách để đối chiếu.']);
            }
        }

        $rules = ['codes' => ['required', 'array:'.$items->pluck('variant_id')->implode(',')]];
        foreach ($items as $item) {
            $rules['codes.'.$item->variant_id] = ['required', 'string', 'max:64'];
        }
        $data = $request->validate($rules, [
            'codes.required' => 'Vui lòng nhập hoặc quét mã cho từng phiên bản sách.',
            'codes.array' => 'Danh sách mã xác nhận không khớp với đơn hàng.',
            'codes.*.required' => 'Vui lòng nhập hoặc quét mã của phiên bản này.',
        ]);

        $errors = [];
        foreach ($items as $item) {
            $identifier = trim($data['codes'][$item->variant_id]);
            if (strcasecmp($identifier, $item->sku) === 0) {
                continue;
            }

            $isbn = BookIsbn::canonical($item->isbn);
            $field = 'codes.'.$item->variant_id;
            if ($isbn === null || BookIsbn::canonical($identifier) !== $isbn) {
                $errors[$field] = 'Sản phẩm không trùng khớp với đơn hàng. Vui lòng kiểm tra lại mã đã nhập hoặc quét.';

                continue;
            }

            if (BookIsbn::whereMatches(DB::table('book_variants'), $isbn)->where('variant_id', '<>', $item->variant_id)->exists()) {
                $errors[$field] = 'ISBN này dùng cho nhiều phiên bản. Vui lòng nhập hoặc quét SKU để đối chiếu.';
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        if ($needsReservation) {
            try {
                Inventory::reserve($code, $items->map(fn ($item) => ['variant' => $item, 'quantity' => $item->quantity]));
            } catch (ValidationException) {
                throw ValidationException::withMessages(['inventory' => 'Không thể giữ đủ sách trong kho cho đơn hàng này.']);
            }
        }
    }

    private function legacyVerificationItems(string $code, array $invoiceItems, bool $lock = false): Collection
    {
        if ($invoiceItems === []) {
            return collect();
        }

        $query = DB::table('order_books')
            ->join('books', 'books.book_id', '=', 'order_books.book_id')
            ->join('book_variants', 'book_variants.book_id', '=', 'order_books.book_id')
            ->where('order_code', $code)->orderBy('book_variants.variant_id')
            ->select('book_variants.variant_id', 'book_variants.book_id', 'book_name', 'cover_type', 'volume_number', 'publication_year');
        if ($lock) {
            $query->addSelect('sku', 'isbn')->lockForUpdate();
        }

        $variants = $query->get();
        $matched = collect();
        foreach ($invoiceItems as $line) {
            $quantity = filter_var($line['quantity'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $candidates = $variants->filter(fn ($variant) => $variant->book_name === ($line['title'] ?? null)
                && Inventory::variantLabel($variant) === ($line['variant'] ?? null));
            if ($quantity === false || $candidates->count() !== 1) {
                return collect();
            }

            $variant = clone $candidates->first();
            $variant->quantity = $quantity + ($matched->get($variant->variant_id)?->quantity ?? 0);
            $matched->put($variant->variant_id, $variant);
        }

        return $matched->values();
    }

    private function inventoryItems(): Builder
    {
        return DB::table('order_inventory_items')
            ->join('book_variants', 'book_variants.variant_id', '=', 'order_inventory_items.variant_id')
            ->join('books', 'books.book_id', '=', 'book_variants.book_id');
    }
}
