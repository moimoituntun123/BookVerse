<?php

namespace App\Http\Controllers;

use App\Support\DashboardOrderMetrics;
use App\Support\Inventory;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function index(Request $request): Response
    {
        $orders = DB::table('orders')
            ->leftJoin('checkout_invoices', function (JoinClause $join): void {
                $join->on('checkout_invoices.invoice_code', '=', 'orders.order_code')
                    ->on('checkout_invoices.customer_id', '=', 'orders.customer_id');
            })
            ->where('orders.customer_id', $request->user()->getKey())
            ->orderByDesc('orders.ordered_at')
            ->orderByDesc('orders.order_code')
            ->paginate(10, [
                'orders.order_code', 'orders.ordered_at', 'orders.total', 'orders.status', 'checkout_invoices.invoice_code',
                'orders.received_at',
            ]);

        $booksByOrder = DB::table('order_books as purchased')
            ->join('books', 'books.book_id', '=', 'purchased.book_id')
            ->leftJoin('book_reviews as review', function (JoinClause $join) use ($request) {
                $join->on('review.book_id', '=', 'purchased.book_id')->where('review.customer_id', $request->user()->getKey());
            })
            ->whereIn('purchased.order_code', $orders->pluck('order_code'))
            ->orderBy('books.book_name')
            ->get(['purchased.order_code', 'books.book_id', 'books.book_name', 'review.stars', 'review.order_code as reviewed_order'])
            ->groupBy('order_code');

        return response()->view('storefront.orders', [
            'orders' => $orders,
            'booksByOrder' => $booksByOrder,
            'statusLabels' => DashboardOrderMetrics::STATUS_LABELS,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function cancel(Request $request, string $code): RedirectResponse
    {
        $order = DB::table('orders')->where('customer_id', $request->user()->getKey())->where('order_code', $code);

        $canceled = DB::transaction(function () use ($order, $code): bool {
            if ((clone $order)->where('status', 'pending')->update(['status' => 'canceled']) !== 1) {
                return false;
            }

            Inventory::applyOrderStatus($code, 'canceled');

            return true;
        }, 3);

        if ($canceled) {
            return redirect()->route('orders.index')->with('success', 'Đã hủy đơn hàng.');
        }

        abort_unless($order->exists(), 404);

        return redirect()->route('orders.index')->with('notice', 'Chỉ có thể hủy đơn hàng đang chờ xác nhận.');
    }

    public function receive(Request $request, string $code): RedirectResponse
    {
        $order = DB::table('orders')->where('customer_id', $request->user()->getKey())->where('order_code', $code);
        $updated = (clone $order)->whereIn('status', ['shipping', 'completed'])->whereNull('received_at')
            ->update(['received_at' => now(), 'status' => 'completed']);
        abort_unless($updated || $order->exists(), 404);

        return $updated
            ? redirect()->route('orders.index')->with('success', 'Đã xác nhận nhận hàng.')
            : redirect()->route('orders.index')->with('notice', 'Đơn này không cần xác nhận nhận hàng.');
    }

    public function review(Request $request, string $code, int $book): RedirectResponse
    {
        $data = $request->validate(['stars' => ['required', 'integer', 'between:1,5']], [
            'stars.*' => 'Vui lòng chọn từ 1 đến 5 sao.',
        ]);

        DB::transaction(function () use ($request, $code, $book, $data) {
            $this->lockReceivedOrder($request, $code);
            abort_unless(DB::table('order_books')->where('order_code', $code)->where('book_id', $book)->exists(), 404);

            $inserted = DB::table('book_reviews')->insertOrIgnore([
                'order_code' => $code, 'customer_id' => $request->user()->getKey(),
                'book_id' => $book, 'stars' => $data['stars'],
            ]);
            if (! $inserted) {
                throw ValidationException::withMessages(['review' => 'Bạn đã đánh giá đầu sách này.']);
            }
        }, 3);

        return redirect()->route('orders.index')->with('success', 'Đã ghi nhận đánh giá của bạn.');
    }

    public function requestReturn(Request $request, string $code): RedirectResponse
    {
        DB::transaction(function () use ($request, $code) {
            $this->lockReceivedOrder($request, $code);
            if (DB::table('book_reviews')->where('order_code', $code)->exists()) {
                throw ValidationException::withMessages(['order' => 'Đơn đã có đánh giá nên không thể trả hàng.']);
            }
            DB::table('orders')->where('order_code', $code)->update(['status' => 'return_requested']);
        }, 3);

        return redirect()->route('orders.index')->with('success', 'Đã gửi yêu cầu trả hàng.');
    }

    private function lockReceivedOrder(Request $request, string $code): void
    {
        $order = DB::table('orders')->where('customer_id', $request->user()->getKey())
            ->where('order_code', $code)->lockForUpdate()->first();
        abort_unless($order, 404);
        if ($order->status !== 'completed' || ! $order->received_at) {
            throw ValidationException::withMessages(['order' => 'Đơn cần được xác nhận đã nhận hàng và chưa yêu cầu trả hàng.']);
        }
    }
}
