<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Support\DashboardOrderMetrics;
use App\Support\RolePermissions;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Js;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $statusCounts = DB::table('orders')
            ->selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status');

        $orders = DB::table('orders')
            ->join('users', 'users.user_id', '=', 'orders.customer_id')
            ->select('orders.order_code', 'orders.ordered_at', 'orders.total', 'orders.status', 'users.name')
            ->orderByDesc('orders.ordered_at')
            ->orderByDesc('orders.order_code');

        return view('staff.dashboard', [
            'bookCreateUrl' => RolePermissions::allows((int) $request->user()->role, 'catalog')
                ? route('staff.books.create') : null,
            'overviewData' => Js::encode([
                'bookCount' => DB::table('books')->where('status', 1)->count(),
                'variantCount' => DB::table('book_variants')
                    ->join('books', 'books.book_id', '=', 'book_variants.book_id')
                    ->where('books.status', 1)
                    ->where('book_variants.status', 1)
                    ->count(),
                'pendingCount' => (int) $statusCounts->get('pending', 0),
                'shippingCount' => (int) $statusCounts->get('shipping', 0),
                'statusLabels' => DashboardOrderMetrics::STATUS_LABELS,
                'workOrders' => (clone $orders)->whereIn('orders.status', ['pending', 'confirmed', 'packed'])->limit(5)->get(),
                'recentOrders' => $orders->limit(5)->get(),
            ]),
        ]);
    }
}
