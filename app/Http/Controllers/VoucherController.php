<?php

namespace App\Http\Controllers;

use App\Support\VoucherCatalog;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class VoucherController extends Controller
{
    public function index(Request $request): View
    {
        VoucherCatalog::deactivateUnavailable();
        $available = VoucherCatalog::available()->orderBy('voucher_code')->get()->keyBy('voucher_code');
        $user = $request->user();
        $claimed = $user ? DB::table('user_vouchers')
            ->where('user_id', $user->getKey())
            ->pluck('voucher_code')->all() : [];

        return view('storefront.vouchers', [
            'ownedVouchers' => DB::table('vouchers')->whereIn('voucher_code', $claimed)->get()->keyBy('voucher_code'),
            'availableVouchers' => $available->except($claimed),
            'usableCodes' => $available->keys(),
        ]);
    }

    public function claim(Request $request, string $code): RedirectResponse
    {
        VoucherCatalog::deactivateUnavailable();
        $claimed = DB::transaction(function () use ($request, $code) {
            $voucher = VoucherCatalog::available()->where('voucher_code', $code)->lockForUpdate()->first();
            abort_unless($voucher, 404);

            return DB::table('user_vouchers')->insertOrIgnore([
                'user_id' => $request->user()->getKey(),
                'voucher_code' => $voucher->voucher_code,
            ]);
        });

        return redirect()->route('vouchers.index')->with(
            'success',
            $claimed ? "Đã nhận voucher {$code}." : "Bạn đã sở hữu voucher {$code}.",
        );
    }
}
