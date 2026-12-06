@extends('staff.layout')
@section('title', 'Tổng quan đơn hàng | BookVerse')
@section('breadcrumb', 'Tổng quan đơn hàng')
@section('content')
    <section class="surface surface-pad">
        <div class="section-header">
            <h1 class="section-title">Tổng quan đơn hàng</h1>
        </div>
        @php $isQuickFilter = $scope === 'all' && $search === ''; @endphp
        <nav class="metrics-line" aria-label="Lọc nhanh đơn hàng">
            <a class="btn {{ $isQuickFilter && $statusFilter === '' ? 'primary' : '' }}" href="{{ route('staff.orders.index') }}"
                @if ($isQuickFilter && $statusFilter === '') aria-current="page" @endif>Tất cả đơn</a>
            @foreach ($quickFilters as $value => $label)
                @php $active = $isQuickFilter && $statusFilter === $value; @endphp
                <a class="btn {{ $active ? 'primary' : 'soft' }}" href="{{ route('staff.orders.index', ['status' => $value]) }}"
                    @if ($active) aria-current="page" @endif>{{ $label }} <strong>{{ $quickCounts->get($value, 0) }}</strong></a>
            @endforeach
        </nav>
        <form class="toolbar" method="GET" action="{{ route('staff.orders.index') }}">
            <div class="toolbar-left">
                <input class="field search" type="search" name="q" value="{{ $search }}" maxlength="100" placeholder="Mã đơn, tên khách hoặc SKU" aria-label="Tìm mã đơn, khách hàng hoặc SKU">
                <select class="field select" name="scope" aria-label="Lọc nhóm đơn hàng">
                    @foreach ($scopeOptions as $value => $label)
                        <option value="{{ $value }}" @selected($scope === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <select class="field select" name="status" aria-label="Lọc trạng thái đơn hàng">
                    <option value="">Tất cả trạng thái</option>
                    @foreach ($statusOptions as $value => $label)
                        <option value="{{ $value }}" @selected($statusFilter === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <button class="btn" type="submit">Lọc</button>
                @if ($scope !== 'all' || $statusFilter !== '' || $search !== '')
                    <a class="btn" href="{{ route('staff.orders.index') }}">Xóa bộ lọc</a>
                @endif
            </div>
        </form>
        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th scope="col">Mã đơn</th>
                        <th scope="col">Khách hàng</th>
                        <th scope="col">Kênh bán / Địa chỉ giao</th>
                        <th scope="col">Sách trong đơn</th>
                        <th scope="col">Phương thức thanh toán</th>
                        <th scope="col">Tổng tiền</th>
                        <th scope="col">Trạng thái</th>
                        <th scope="col">Nhân viên xác nhận</th>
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
                            <td>{{ $order->recipient_name ?? $order->name ?? 'Khách mua tại quầy' }}</td>
                            <td>
                                @if ($order->pos_token === null)
                                    <div>Trực tuyến</div>
                                    <div class="secondary-text">{{ $order->shipping_address }}</div>
                                @else
                                    Tại quầy
                                @endif
                            </td>
                            <td>
                                @forelse ($itemsByOrder->get($order->order_code, []) as $item)
                                    <div>{{ $item->book_name }} × {{ $item->quantity }}</div>
                                @empty
                                    —
                                @endforelse
                            </td>
                            <td>{{ $paymentLabels[$order->payment_method] ?? '—' }}</td>
                            <td>{{ number_format($order->total, 0, ',', '.') }}đ</td>
                            <td>
                                {{ $labels[$order->status] ?? $order->status }}
                                @if ($order->payment_reported_at)
                                    <div class="secondary-text"><span class="badge orange">Giao dịch ngân hàng</span></div>
                                @endif
                            </td>
                            <td>{{ $order->confirmed_by_staff_name ?? '—' }}</td>
                            <td>
                                <a class="btn sm" href="{{ $detailsUrl }}">{{ $order->pos_token === null ? 'Xem chi tiết đơn hàng' : 'Xem hóa đơn' }}</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9">Không tìm thấy đơn hàng phù hợp.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @include('staff.pagination', ['page' => $orders, 'paginationLabel' => 'Phân trang đơn hàng'])
    </section>
@endsection
