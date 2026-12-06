<?php

namespace App\Support;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use stdClass;

class VoucherCatalog
{
    public static function today(): string
    {
        return today('Asia/Ho_Chi_Minh')->toDateString();
    }

    public static function deactivateUnavailable(): int
    {
        return DB::table('vouchers')->where('status', 1)
            ->where(fn (Builder $query) => $query->where('end_date', '<', self::today())
                ->orWhere(fn (Builder $public) => $public->where('requires_claim', false)->where('quantity', 0)))
            ->update(['status' => 0]);
    }

    public static function available(): Builder
    {
        return self::active()
            ->where(fn (Builder $query) => $query->whereNull('quantity')->orWhere('quantity', '>', 0));
    }

    public static function active(): Builder
    {
        $today = self::today();
        return DB::table('vouchers')->where('status', 1)
            ->where(fn (Builder $query) => $query->whereNull('start_date')->orWhere('start_date', '<=', $today))
            ->where(fn (Builder $query) => $query->whereNull('end_date')->orWhere('end_date', '>=', $today));
    }

    private static function redeemable(): Builder
    {
        return self::active()->where(fn (Builder $query) => $query
            ->where('requires_claim', true)->orWhereNull('quantity')->orWhere('quantity', '>', 0));
    }

    public static function usableBy(int $customerId): Builder
    {
        return self::redeemable()
            ->where(fn (Builder $query) => $query->where('requires_claim', false)
                ->orWhereExists(fn (Builder $claims) => $claims->selectRaw('1')->from('user_vouchers')
                    ->where('user_id', $customerId)->whereColumn('voucher_code', 'vouchers.voucher_code')))
            ->whereNotExists(fn (Builder $invoices) => $invoices->selectRaw('1')->from('checkout_invoices')
                ->where('customer_id', $customerId)->whereColumn('voucher_code', 'vouchers.voucher_code'));
    }

    public static function totals(int $subtotal, ?stdClass $voucher): array
    {
        $discount = 0;
        $shipping = $subtotal <= 0 || $subtotal >= 250000 ? 0 : 30000;

        if ($voucher) {
            $eligibleAmount = $voucher->voucher_type === 'shipping' ? $shipping : $subtotal;
            $rawDiscount = $voucher->voucher_type === 'fixed'
                ? $voucher->discount_value
                : $eligibleAmount * $voucher->discount_value / 100;
            $value = (int) min($eligibleAmount, round($rawDiscount), $voucher->maximum_discount ?? $eligibleAmount);

            if ($voucher->voucher_type === 'shipping') {
                $shipping -= $value;
            } else {
                $discount = $value;
            }
        }

        return ['discount' => $discount, 'shipping' => $shipping, 'total' => $subtotal - $discount + $shipping];
    }

    public static function redeem(int $customerId, array $quote): void
    {
        $code = $quote['voucher_code'];
        if ($code === null) {
            return;
        }

        // Keep voucher terms stable until the order and its usage record are written.
        $voucher = self::redeemable()->where('voucher_code', $code)
            ->where('minimum_order_amount', '<=', $quote['subtotal'])->lockForUpdate()->first();
        $claimed = $voucher && (! $voucher->requires_claim || DB::table('user_vouchers')
            ->where('user_id', $customerId)->where('voucher_code', $code)->lockForUpdate()->first());
        $used = $claimed && DB::table('checkout_invoices')->where('customer_id', $customerId)
            ->where('voucher_code', $code)->lockForUpdate()->first(['invoice_code']);

        if (! $claimed || $used
            || self::totals($quote['subtotal'], $voucher) !== [
                'discount' => $quote['discount'],
                'shipping' => $quote['shipping'],
                'total' => $quote['total'],
            ]) {
            throw ValidationException::withMessages([
                'coupon' => 'Mã giảm giá đã hết lượt, tài khoản chưa đủ điều kiện hoặc ưu đãi đã thay đổi. Vui lòng kiểm tra lại.',
            ]);
        }

        if (! $voucher->requires_claim && $voucher->quantity !== null) {
            DB::table('vouchers')->where('voucher_code', $code)->update([
                'quantity' => $voucher->quantity - 1,
                'status' => (int) ($voucher->quantity > 1),
            ]);
        }
    }
}
