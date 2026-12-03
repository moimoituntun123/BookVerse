@extends('staff.layout')
@section('breadcrumb', 'Giao và nhận lại hàng')
@section('content')
    <section class="surface surface-pad">
        <h1 class="section-title">Giao và nhận lại hàng</h1>
        @if(session('notice'))
            <p role="status" class="info-banner">{{ session('notice') }}</p>
        @endif
        <div class="table-scroll">
            <table class="data-table">
                <thead><tr><th>Mã đơn</th><th>Khách hàng</th><th>Địa chỉ giao</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
                <tbody>
                    @forelse ($orders as $order)
                        <tr>
                            <td>{{ $order->order_code }}</td><td>{{ $order->name }}</td><td>{{ $order->shipping_address }}</td><td>{{ $labels[$order->status] }}</td>
                            <td>
                                <form method="POST" action="{{ route('staff.fulfillment.update', $order->order_code) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="{{ $order->status }}">
                                    <button type="submit" class="btn sm">{{ $transitions[$order->status][1] }}</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5">Không có đơn cần xử lý.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $orders->links() }}
    </section>
@endsection
