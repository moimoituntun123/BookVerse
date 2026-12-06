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
            'usableCodes' => $user ? VoucherCatalog::usableBy($user->getKey())->pluck('voucher_code') : collect(),
        ]);
    }

    public function claim(Request $request, string $code): RedirectResponse
    {
        $claimed = DB::transaction(function () use ($request, $code): ?bool {
            $voucher = VoucherCatalog::active()->where('voucher_code', $code)
                ->where('requires_claim', true)->lockForUpdate()->first();
            abort_unless($voucher, 404);

            $claim = [
                'user_id' => $request->user()->getKey(),
                'voucher_code' => $voucher->voucher_code,
            ];
            if (DB::table('user_vouchers')->where($claim)->lockForUpdate()->first()) {
                return false;
            }
            if ($voucher->quantity !== null && (int) $voucher->quantity === 0) {
                return null;
            }

            DB::table('user_vouchers')->insert($claim);
            if ($voucher->quantity !== null) {
                DB::table('vouchers')->where('voucher_code', $voucher->voucher_code)->decrement('quantity');
            }

            return true;
        }, 3);

        if ($claimed === null) {
            return redirect()->route('vouchers.index')->withErrors(['voucher' => "Voucher {$code} đã hết lượt nhận."]);
        }

        return redirect()->route('vouchers.index')->with(
            'success',
            $claimed ? "Đã nhận voucher {$code}." : "Bạn đã sở hữu voucher {$code}.",
        );
    }
}
