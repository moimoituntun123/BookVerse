@extends('staff.layout')
@section('breadcrumb', 'Chi tiết đơn hàng')

@section('content')
    <section class="surface surface-pad">
        <div class="section-header">
            <div>
                <h1 class="section-title">Đơn hàng {{ $order->order_code }}</h1>
                <p class="section-desc">{{ $labels[$order->status] ?? $order->status }}</p>
            </div>
            <div class="inline-actions">
                <a class="btn" href="{{ route('staff.orders.index') }}">Tổng quan đơn hàng</a>
                @if (! $requiresProductCheck && isset($transitions[$order->status]))
                    <form method="POST" action="{{ route('staff.fulfillment.update', $order->order_code) }}">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="status" value="{{ $order->status }}">
                        <input type="hidden" name="return_to" value="detail">
                        <button type="submit" class="btn primary">{{ $transitions[$order->status][1] }}</button>
                    </form>
                @endif
            </div>
        </div>
        <dl class="detail-grid">
            <div class="detail-cell"><dt>Người nhận</dt><dd>{{ $order->recipient_name ?? $order->name }}</dd></div>
            <div class="detail-cell"><dt>Số điện thoại</dt><dd>{{ $order->phone_number ?? '—' }}</dd></div>
            <div class="detail-cell"><dt>Địa chỉ giao</dt><dd>{{ $order->shipping_address }}</dd></div>
            <div class="detail-cell"><dt>Phương thức thanh toán</dt><dd>{{ $paymentLabels[$order->payment_method] ?? '—' }}</dd></div>
            @if ($order->payment_reported_at)
                <div class="detail-cell">
                    <dt>Giao dịch ngân hàng</dt>
                    <dd>Khách đã báo chuyển khoản, chờ đối chiếu.</dd>
                </div>
            @endif
            <div class="detail-cell"><dt>Nhân viên xác nhận</dt><dd>{{ $order->confirmed_by_staff_name ?? '—' }}</dd></div>
            @if (filled($order->note))
                <div class="detail-cell"><dt>Ghi chú đặt hàng</dt><dd>{{ $order->note }}</dd></div>
            @endif
        </dl>
        <div class="detail-section">
            <h2 class="section-title">Sản phẩm đã đặt</h2>
            <div class="table-scroll">
                <table class="data-table">
                    <thead><tr><th scope="col">Sách</th><th scope="col">Phiên bản</th><th scope="col">Số lượng</th><th scope="col">Thành tiền</th></tr></thead>
                    <tbody>
                        @forelse ($items as $item)
                            <tr>
                                <td>{{ $item['title'] ?? '—' }}</td>
                                <td>{{ $item['variant'] ?? '—' }}</td>
                                <td>{{ $item['quantity'] ?? '—' }}</td>
                                <td>{{ isset($item['line_total']) ? number_format($item['line_total'], 0, ',', '.').'đ' : '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4">Đơn hàng chưa có dữ liệu chi tiết hóa đơn.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if ($requiresProductCheck)
            @if ($verificationItems->isNotEmpty())
                @include('staff.order-verification')
            @else
                <p class="warning-box" role="alert">Đơn hàng thiếu dữ liệu phiên bản sách để đối chiếu.</p>
            @endif
        @endif
        <dl class="detail-grid staff-pagination">
            <div class="detail-cell"><dt>Tiền sách</dt><dd>{{ number_format($order->subtotal, 0, ',', '.') }}đ</dd></div>
            <div class="detail-cell"><dt>Phí giao hàng</dt><dd>{{ number_format($order->shipping, 0, ',', '.') }}đ</dd></div>
            <div class="detail-cell"><dt>Giảm giá</dt><dd>{{ number_format($order->discount, 0, ',', '.') }}đ</dd></div>
            <div class="detail-cell"><dt>Tổng tiền</dt><dd><strong>{{ number_format($order->total, 0, ',', '.') }}đ</strong></dd></div>
        </dl>
    </section>
@endsection

@section('staff-scripts')
    <script type="module" src="{{ asset('staff-assets/order-confirmation.js') }}"></script>
@endsection
