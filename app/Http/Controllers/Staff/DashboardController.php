<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Support\DashboardOrderMetrics;
use App\Support\Inventory;
use App\Support\RolePermissions;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View|RedirectResponse
    {
        if ($request->query('view') === 'warehouse') {
            return redirect()->route('staff.inventory.index');
        }
        if ($request->query('view') === 'catalog') {
            return redirect()->route('staff.catalog.index');
        }
        $orderScope = match ($request->query('view')) {
            'orders' => 'all',
            'delivery' => 'delivery',
            'returns' => 'returns',
            default => null,
        };
        if ($orderScope !== null) {
            return redirect()->route('staff.orders.index', $orderScope === 'all' ? [] : ['scope' => $orderScope]);
        }

        $statusCounts = DB::table('orders')
            ->selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status');

        $canHandleOrders = RolePermissions::allows((int) $request->user()->role, 'orders');
        $orders = DB::table('orders')
            ->join('users', 'users.user_id', '=', 'orders.customer_id')
            ->select('orders.order_code', 'orders.ordered_at', 'orders.total', 'orders.status', 'users.name')
            ->orderByDesc('orders.ordered_at')
            ->orderByDesc('orders.order_code');

        return view('staff.dashboard', [
            'canHandleOrders' => $canHandleOrders,
            'bookCreateUrl' => RolePermissions::allows((int) $request->user()->role, 'catalog')
                ? route('staff.books.create') : null,
            'overviewData' => [
                'bookCount' => DB::table('books')->where('status', 1)->count(),
                'variantCount' => DB::table('book_variants')
                    ->join('books', 'books.book_id', '=', 'book_variants.book_id')
                    ->where('books.status', 1)
                    ->where('book_variants.status', 1)
                    ->count(),
                'pendingCount' => (int) $statusCounts->get('pending', 0),
                'shippingCount' => (int) $statusCounts->get('shipping', 0),
                'statusLabels' => DashboardOrderMetrics::STATUS_LABELS,
                'workOrders' => $canHandleOrders ? (clone $orders)->whereIn('orders.status', ['pending', 'confirmed', 'packed'])->limit(5)->get() : collect(),
                'recentOrders' => $canHandleOrders ? $orders->limit(5)->get() : collect(),
            ],
        ]);
    }

    public function catalog(Request $request): View
    {
        abort_unless(RolePermissions::allows((int) $request->user()->role, 'catalog'), 403);
        $search = $request->query('q');
        $search = is_string($search) ? mb_substr(trim($search), 0, 100) : '';
        $variants = Inventory::variants()->addSelect('books.book_code', 'books.author', 'books.status as book_status')
            ->orderBy('books.book_name')->orderBy('variant_id');

        if ($search !== '') {
            $term = '%'.$search.'%';
            $variants->where(function ($query) use ($term): void {
                $query->where('sku', 'like', $term)->orWhere('isbn', 'like', $term)
                    ->orWhere('books.book_name', 'like', $term)->orWhere('books.author', 'like', $term);
            });
        }

        return view('staff.catalog', [
            'variants' => $variants->simplePaginate(20)->withQueryString(),
            'search' => $search,
        ]);
    }
}
