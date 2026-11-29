<?php

namespace App\Support;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class VoucherCatalog
{
    public static function today(): string
    {
        return today('Asia/Ho_Chi_Minh')->toDateString();
    }

    public static function deactivateUnavailable(): int
    {
        return DB::table('vouchers')->where('status', 1)
            ->where(fn (Builder $query) => $query->where('quantity', 0)->orWhere('end_date', '<', self::today()))
            ->update(['status' => 0]);
    }

    public static function available(): Builder
    {
        $today = self::today();

        return DB::table('vouchers')->where('status', 1)
            ->where(fn (Builder $query) => $query->whereNull('quantity')->orWhere('quantity', '>', 0))
            ->where(fn (Builder $query) => $query->whereNull('start_date')->orWhere('start_date', '<=', $today))
            ->where(fn (Builder $query) => $query->whereNull('end_date')->orWhere('end_date', '>=', $today));
    }
}
