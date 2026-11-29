<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\AdminActivity;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ActivityLogController extends Controller
{
    public function index(Request $request): View
    {
        return view('admin.activity.index', [
            'activities' => AdminActivity::forAdmin($request->user()->getKey())
                ->orderByDesc('activity_id')->paginate(25),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $adminId = $request->user()->getKey();

        return response()->streamDownload(function () use ($adminId): void {
            $output = fopen('php://output', 'w');
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, ['Thời gian (giờ Việt Nam)', 'Hành động', 'Mã quản trị viên'], escape: '');

            foreach (AdminActivity::forAdmin($adminId)->lazyByIdDesc(250, 'activity_id') as $activity) {
                fputcsv($output, [
                    Carbon::parse($activity->created_at)->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i:s'),
                    $activity->action,
                    $adminId,
                ], escape: '');
            }

            fclose($output);
        }, 'bookverse-nhat-ky.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }
}
