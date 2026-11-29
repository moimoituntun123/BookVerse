<?php

namespace App\Support;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class AdminActivity
{
    public static function record(int $adminId, string $action): void
    {
        DB::table('admin_activity_logs')->insert([
            'admin_id' => $adminId,
            'action' => $action,
            'created_at' => now(),
        ]);
    }

    public static function forAdmin(int $adminId): Builder
    {
        return DB::table('admin_activity_logs')->where('admin_id', $adminId);
    }
}
