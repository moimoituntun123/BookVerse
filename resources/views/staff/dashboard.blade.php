@extends('staff.layout')

@section('content')
    <div class="section-header">
        <h1 class="section-title">Tổng quan công việc</h1>
        @if ($bookCreateUrl)
            <a class="btn primary" href="{{ $bookCreateUrl }}">Thêm đầu sách</a>
        @endif
    </div>

    <div class="stat-grid">
        @foreach ([
            ['Đầu sách', $overviewData['bookCount'], 'pink', 'books'],
            ['Biến thể sách', $overviewData['variantCount'], 'blue', 'layers'],
            ['Đơn chờ xác nhận', $overviewData['pendingCount'], 'amber', 'orders'],
            ['Đơn đang giao', $overviewData['shippingCount'], 'green', 'truck'],
        ] as [$label, $value, $color, $icon])
            <section class="surface stat">
                <div class="stat-top"><span class="stat-label">{{ $label }}</span><span class="stat-icon {{ $color }}"><svg aria-hidden="true"><use href="#i-{{ $icon }}"/></svg></span></div>
                <div class="stat-num">{{ number_format($value, 0, ',', '.') }}</div>
            </section>
        @endforeach
    </div>

    @if ($canHandleOrders)
        <div class="dashboard-grid">
            <section class="surface surface-pad">
                <div class="section-header">
                    <h2 class="section-title">Đơn hàng cần xử lý</h2>
                    <a class="subtle-link" href="{{ route('staff.orders.index') }}">Tổng quan đơn hàng</a>
                </div>
                <div class="table-scroll">
                    <table class="data-table">
                        <thead><tr><th scope="col">Mã đơn</th><th scope="col">Khách hàng</th><th scope="col">Tổng tiền</th><th scope="col">Trạng thái</th></tr></thead>
                        <tbody>
                            @forelse ($overviewData['workOrders'] as $order)
                                <tr>
                                    <td><a class="subtle-link text-mono" href="{{ route('staff.orders.show', $order->order_code) }}">{{ $order->order_code }}</a></td>
                                    <td>{{ $order->name }}</td>
                                    <td>{{ number_format($order->total, 0, ',', '.') }}đ</td>
                                    <td>{{ $overviewData['statusLabels'][$order->status] ?? $order->status }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4">Không có đơn cần xử lý.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
            <section class="surface surface-pad">
                <h2 class="section-title">Đơn hàng mới nhất</h2>
                <div class="activity-list">
                    @forelse ($overviewData['recentOrders'] as $order)
                        <div class="activity">
                            <span class="activity-dot"><svg aria-hidden="true"><use href="#i-orders"/></svg></span>
                            <div>
                                <a class="subtle-link text-mono" href="{{ route($order->pos_token === null ? 'staff.orders.show' : 'staff.pos.invoice', $order->order_code) }}">{{ $order->order_code }}</a>
                                <p>{{ $overviewData['statusLabels'][$order->status] ?? $order->status }}</p>
                                <time>{{ \Illuminate\Support\Carbon::parse($order->ordered_at)->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') }}</time>
                            </div>
                        </div>
                    @empty
                        <p>Chưa có đơn hàng.</p>
                    @endforelse
                </div>
            </section>
        </div>
    @endif
@endsection
