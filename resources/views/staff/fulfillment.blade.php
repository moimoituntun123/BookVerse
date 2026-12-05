@extends('staff.layout')
@section('breadcrumb', $title)
@section('content')
    <section class="surface surface-pad">
        <div class="section-header">
            <h1 class="section-title">{{ $title }}</h1>
            @if ($listRoute === 'staff.fulfillment.index')
                <a class="btn" href="{{ route('staff.orders.index') }}">Xem tất cả đơn</a>
            @endif
        </div>
        <form class="toolbar" method="GET" action="{{ route($listRoute) }}">
            @if ($scope !== 'all')
                <input type="hidden" name="scope" value="{{ $scope }}">
            @endif
            <div class="toolbar-left">
                <input class="field search" type="search" name="q" value="{{ $search }}" maxlength="100" placeholder="Mã đơn, tên khách hoặc SKU" aria-label="Tìm mã đơn, khách hàng hoặc SKU">
                <select class="field select" name="status" aria-label="Lọc trạng thái đơn hàng">
                    <option value="">Tất cả trạng thái</option>
                    @foreach ($statusOptions as $value => $label)
                        <option value="{{ $value }}" @selected($statusFilter === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <button class="btn" type="submit">Lọc</button>
            </div>
        </form>
        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th scope="col">Mã đơn</th>
                        <th scope="col">Khách hàng</th>
                        <th scope="col">{{ $scope === 'counter' ? 'Hình thức bán' : 'Địa chỉ giao' }}</th>
                        <th scope="col">Sách trong đơn</th>
                        <th scope="col">Phương thức thanh toán</th>
                        <th scope="col">Tổng tiền</th>
                        <th scope="col">Trạng thái</th>
                        @if ($scope !== 'counter')
                            <th scope="col">Nhân viên xác nhận</th>
                        @endif
                        <th scope="col">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($orders as $order)
                        @php $detailsUrl = route($order->pos_token === null ? 'staff.orders.show' : 'staff.pos.invoice', $order->order_code); @endphp
                        <tr>
                            <td>
                                <a class="subtle-link text-mono" href="{{ $detailsUrl }}">{{ $order->order_code }}</a>
                                <div class="secondary-text">{{ \Illuminate\Support\Carbon::parse($order->ordered_at)->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') }}</div>
                            </td>
                            <td>{{ $order->recipient_name ?? $order->name ?? 'Khách mua tại quầy' }}</td><td>{{ $order->shipping_address }}</td>
                            <td>
                                @forelse ($itemsByOrder->get($order->order_code, []) as $item)
                                    <div>{{ $item->book_name }} × {{ $item->quantity }}</div>
                                @empty
                                    —
                                @endforelse
                            </td>
                            <td>{{ $paymentLabels[$order->payment_method] ?? '—' }}</td>
                            <td>{{ number_format($order->total, 0, ',', '.') }}đ</td>
                            <td>{{ $labels[$order->status] ?? $order->status }}</td>
                            @if ($scope !== 'counter')
                                <td>{{ $order->confirmed_by_staff_name ?? '—' }}</td>
                            @endif
                            <td>
                                <a class="btn sm" href="{{ $detailsUrl }}">{{ $order->pos_token === null ? 'Xem chi tiết đơn hàng' : 'Xem hóa đơn' }}</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ $scope === 'counter' ? 8 : 9 }}">Không tìm thấy đơn hàng phù hợp.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @include('staff.pagination', ['page' => $orders, 'paginationLabel' => 'Phân trang đơn hàng'])
    </section>
@endsection
