<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Support\DashboardOrderMetrics;
use App\Support\RolePermissions;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class FulfillmentController extends Controller
{
    private const TRANSITIONS = [
        'pending' => ['confirmed', 'Xác nhận đơn'],
        'confirmed' => ['packed', 'Xác nhận đã đóng gói'],
        'packed' => ['shipping', 'Bàn giao vận chuyển'],
        'return_requested' => ['returned', 'Xác nhận đã nhận hàng trả'],
    ];

    public function index(Request $request): View
    {
        abort_unless(RolePermissions::allows((int) $request->user()->role, 'orders'), 403);
        $orders = DB::table('orders')->join('users', 'users.user_id', '=', 'orders.customer_id')
            ->whereIn('status', array_keys(self::TRANSITIONS))->orderBy('ordered_at')->orderBy('order_code')
            ->paginate(20, ['order_code', 'name', 'status', 'shipping_address']);

        return view('staff.fulfillment', ['orders' => $orders, 'transitions' => self::TRANSITIONS, 'labels' => DashboardOrderMetrics::STATUS_LABELS]);
    }

    public function update(Request $request, string $code): RedirectResponse
    {
        abort_unless(RolePermissions::allows((int) $request->user()->role, 'orders'), 403);
        $status = $request->validate(['status' => ['required', Rule::in(array_keys(self::TRANSITIONS))]])['status'];
        $updated = DB::table('orders')->where('order_code', $code)->where('status', $status)
            ->update(['status' => self::TRANSITIONS[$status][0], 'staff_id' => $request->user()->getKey()]);

        return redirect()->route('staff.fulfillment.index')->with('notice', $updated ? 'Đã cập nhật đơn hàng.' : 'Đơn hàng đã thay đổi. Vui lòng kiểm tra lại.');
    }
}
