@extends('layouts.bookverse')
@section('title', 'Đơn hàng của tôi - BookVerse')

@section('content')
    <div class="container-site py-8 sm:py-12">
        <header class="mb-6">
            <h1 class="text-3xl font-extrabold tracking-tight">Đơn hàng của tôi</h1>
            <p class="mt-2 text-sm text-[#777482]">Theo dõi đơn đã đặt và xem lại hóa đơn.</p>
        </header>

        <div class="space-y-4">
            @forelse ($orders as $order)
                @php
                    $orderedAt = \Illuminate\Support\Carbon::parse($order->ordered_at)->timezone('Asia/Ho_Chi_Minh');
                    $statusStyle = match ($order->status) {
                        'pending' => 'bg-amber-50 text-amber-800',
                        'completed' => 'bg-green-50 text-green-800',
                        'canceled', 'returned' => 'bg-rose-50 text-rose-800',
                        default => 'bg-slate-100 text-slate-700',
                    };
                @endphp
                <article class="rounded-xl border border-[#f0edf0] bg-white p-4 sm:p-5" aria-labelledby="order-{{ $order->order_code }}">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            <h2 id="order-{{ $order->order_code }}" class="break-all text-sm font-bold">{{ $order->order_code }}</h2>
                            <time datetime="{{ $orderedAt->toIso8601String() }}" class="mt-1 block text-sm text-[#777482]">{{ $orderedAt->format('H:i · d/m/Y') }}</time>
                        </div>
                        <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $statusStyle }}">{{ $statusLabels[$order->status] ?? $order->status }}</span>
                    </div>

                    <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-[#f0edf0] pt-4">
                        <p class="text-sm text-[#777482]">Tổng tiền <strong class="ml-1 text-base text-[#d92768]">{{ number_format($order->total, 0, ',', '.') }}đ</strong></p>
                        <div class="flex flex-wrap items-center gap-2">
                            @if ($order->invoice_code)
                                <a class="button-outline" href="{{ route('checkout.invoice', $order->invoice_code) }}">Xem hóa đơn</a>
                            @endif
                            @if ($order->status === 'pending')
                                <form method="POST" action="{{ route('orders.cancel', $order->order_code) }}" onsubmit="return confirm('Bạn có chắc muốn hủy đơn hàng này?')">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="button-outline border-rose-200 text-rose-700">Hủy đơn hàng</button>
                                </form>
                            @endif
                        </div>
                    </div>
                </article>
            @empty
                <div class="rounded-xl bg-white p-8 text-center">
                    <p class="mb-4 font-semibold">Bạn chưa có đơn hàng nào.</p>
                    <a href="{{ route('home') }}" class="button-outline">Tiếp tục mua sách</a>
                </div>
            @endforelse
        </div>

        @if ($orders->hasPages())
            <div class="mt-6">{{ $orders->links() }}</div>
        @endif
    </div>
@endsection
