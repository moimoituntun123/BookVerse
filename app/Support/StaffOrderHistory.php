<?php

namespace App\Support;

use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\DB;

class StaffOrderHistory
{
    public static function query(?int $staffId): Builder
    {
        return DB::table('orders')
            ->leftJoin('users', 'users.user_id', '=', 'orders.customer_id')
            ->leftJoin('users as confirming_staff', 'confirming_staff.user_id', '=', 'orders.confirmed_by_staff_id')
            ->leftJoin('checkout_invoices', function (JoinClause $join): void {
                $join->on('checkout_invoices.invoice_code', '=', 'orders.order_code')
                    ->where(function (JoinClause $match): void {
                        $match->on('checkout_invoices.customer_id', '=', 'orders.customer_id')
                            ->orWhere(fn (JoinClause $sale) => $sale->whereNull('checkout_invoices.customer_id')->whereNotNull('orders.pos_token'));
                    });
            })
            ->where(function (Builder $orders) use ($staffId): void {
                $orders->whereNull('orders.pos_token')->whereNotNull('users.user_id');

                if ($staffId !== null) {
                    $orders->orWhere(fn (Builder $sales) => $sales->whereNotNull('orders.pos_token')->where('orders.staff_id', $staffId));
                }
            })
            ->select('orders.*', 'users.name', 'checkout_invoices.recipient_name', 'confirming_staff.name as confirmed_by_staff_name');
    }
}
