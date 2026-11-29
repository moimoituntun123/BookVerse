<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\UserResource;
use App\Models\User;
use App\Support\RolePermissions;
use App\Support\VoucherCatalog;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request): View|RedirectResponse
    {
        if ($request->query('view') === 'audit') {
            return redirect()->route('admin.activity.index');
        }

        VoucherCatalog::deactivateUnavailable();
        $users = User::query()
            ->select(['user_id', 'name', 'email', 'phone_number', 'role', 'account_status'])
            ->orderByDesc('user_id')
            ->get();

        return view('admin.dashboard', [
            'dashboardData' => [
                'users' => UserResource::collection($users)->resolve($request),
                'currentAdmin' => (string) $request->user()->getKey(),
                'storeUrl' => route('admin.users.store'),
                'vouchers' => DB::table('vouchers')->orderBy('voucher_code')->get(),
                'voucherStoreUrl' => route('admin.vouchers.store'),
                'voucherDate' => VoucherCatalog::today(),
                'permissions' => RolePermissions::matrix(),
                'permissionsUrl' => route('admin.permissions.update'),
            ],
        ]);
    }
}
