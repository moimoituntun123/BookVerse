<?php

namespace App\Http\Controllers;

use App\Support\DashboardOrderMetrics;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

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
            ]);

        return response()->view('storefront.orders', [
            'orders' => $orders,
            'statusLabels' => DashboardOrderMetrics::STATUS_LABELS,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function cancel(Request $request, string $code): RedirectResponse
    {
        $order = DB::table('orders')->where('customer_id', $request->user()->getKey())->where('order_code', $code);

        if ((clone $order)->where('status', 'pending')->update(['status' => 'canceled']) === 1) {
            return redirect()->route('orders.index')->with('success', 'Đã hủy đơn hàng.');
        }

        abort_unless($order->exists(), 404);

        return redirect()->route('orders.index')->with('notice', 'Chỉ có thể hủy đơn hàng đang chờ xác nhận.');
    }
}
