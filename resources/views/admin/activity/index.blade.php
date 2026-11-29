@extends('admin.layout')
@section('title', 'Nhật ký hoạt động | BookVerse')
@section('breadcrumb', 'Nhật ký hoạt động')

@section('content')
    <div class="header-row">
        <h1 class="page-title">Nhật ký hoạt động</h1>
        @if ($activities->total() > 0)
            <a class="btn" href="{{ route('admin.activity.export') }}"><svg aria-hidden="true"><use href="#i-download"/></svg>Xuất nhật ký CSV</a>
        @endif
    </div>

    <section class="card pad" aria-labelledby="activity-title">
        <div class="panel-head">
            <div>
                <h2 id="activity-title" class="panel-title">Lịch sử thao tác của tôi</h2>
                <p class="panel-desc">Thời gian hiển thị theo giờ Việt Nam.</p>
            </div>
        </div>
        <div class="activity">
            @forelse ($activities as $activity)
                @php $occurredAt = \Illuminate\Support\Carbon::parse($activity->created_at)->timezone('Asia/Ho_Chi_Minh'); @endphp
                <div class="activity-row">
                    <div class="activity-dot"><svg aria-hidden="true"><use href="#i-activity"/></svg></div>
                    <div>
                        <div class="activity-main"><strong>{{ $activity->action }}</strong></div>
                        <time class="activity-date" datetime="{{ $occurredAt->toIso8601String() }}">{{ $occurredAt->format('d/m/Y H:i:s') }}</time>
                    </div>
                </div>
            @empty
                <p class="empty">Chưa có hoạt động nào được ghi lại.</p>
            @endforelse
        </div>
        @if ($activities->hasPages())
            <nav class="header-actions" aria-label="Phân trang nhật ký">
                @if ($activities->previousPageUrl())
                    <a class="btn" rel="prev" href="{{ $activities->previousPageUrl() }}">Trang trước</a>
                @endif
                <span>Trang {{ $activities->currentPage() }} / {{ $activities->lastPage() }}</span>
                @if ($activities->nextPageUrl())
                    <a class="btn" rel="next" href="{{ $activities->nextPageUrl() }}">Trang sau</a>
                @endif
            </nav>
        @endif
    </section>
@endsection
