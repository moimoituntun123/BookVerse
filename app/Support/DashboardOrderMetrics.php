<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class DashboardOrderMetrics
{
    public const STATUS_LABELS = [
        'pending' => 'Chờ xác nhận',
        'confirmed' => 'Đã xác nhận',
        'packed' => 'Đã đóng gói',
        'shipping' => 'Đang giao',
        'completed' => 'Hoàn thành',
        'return_requested' => 'Đã yêu cầu trả hàng',
        'canceled' => 'Đã hủy',
        'returned' => 'Đã hoàn',
    ];

    public static function get(): array
    {
        $today = CarbonImmutable::today();
        $yearStart = $today->startOfMonth()->subMonths(11);
        $orders = DB::table('orders');
        $dailyRevenue = (clone $orders)
            ->where('status', 'completed')
            ->where('ordered_at', '>=', $yearStart)
            ->where('ordered_at', '<', $today->addDay())
            ->selectRaw('DATE(ordered_at) as order_date, SUM(total) as total, SUM(subtotal) as books')
            ->groupByRaw('DATE(ordered_at)')
            ->get()
            ->keyBy('order_date');

        $periods = [
            'week' => [$today->subDays(6), 7, 1],
            'month' => [$today->subDays(29), 6, 5],
            'year' => [$yearStart, 12, null],
        ];

        $revenue = [];
        foreach ($periods as $period => [$start, $count, $days]) {
            $buckets = [];
            for ($i = 0; $i < $count; $i++) {
                $end = $days === null ? $start->addMonth() : $start->addDays($days);
                $label = $days === null ? $start->format('m/Y') : $start->format('d/m');
                if ($days > 1) {
                    $label .= '–'.$end->subDay()->format('d/m');
                }

                $bucket = ['label' => $label, 'total' => 0, 'books' => 0];
                for ($date = $start; $date < $end && $date <= $today; $date = $date->addDay()) {
                    $day = $dailyRevenue->get($date->toDateString());
                    $bucket['total'] += (int) ($day->total ?? 0);
                    $bucket['books'] += (int) ($day->books ?? 0);
                }

                $buckets[] = $bucket;
                $start = $end;
            }

            $revenue[$period] = $buckets;
        }

        return [
            'revenue' => $revenue,
            'monthRevenue' => $dailyRevenue
                ->filter(fn ($day) => str_starts_with($day->order_date, $today->format('Y-m')))
                ->sum(fn ($day) => (int) $day->total),
            'statusCounts' => $orders->selectRaw('status, COUNT(*) as count')
                ->groupBy('status')
                ->pluck('count', 'status')
                ->all(),
            'statusLabels' => self::STATUS_LABELS,
        ];
    }
}
