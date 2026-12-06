@extends('layouts.bookverse')
@section('title', 'Hóa đơn thanh toán - BookVerse')

@section('content')
    @php $money = fn ($amount) => number_format($amount, 0, ',', '.') . 'đ'; @endphp
    <div class="container-site space-y-5 py-8 sm:py-12">
        <header>
            <h1 class="text-3xl font-extrabold tracking-tight">Hóa đơn thanh toán</h1>
            <p class="mt-2 break-all text-sm text-[#777482]">Mã hóa đơn <strong class="text-[#292935]">{{ $invoice->invoice_code }}</strong></p>
            @if ($statusLabel)
                <p class="mt-2 text-sm text-[#777482]">Trạng thái <strong class="text-[#292935]">{{ $statusLabel }}</strong></p>
            @endif
            <p class="mt-2 text-sm text-[#777482]">Phương thức thanh toán <strong class="text-[#292935]">{{ $isCashOnDelivery ? 'Thanh toán khi nhận hàng' : 'Chuyển khoản online' }}</strong></p>
        </header>

        <div class="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_380px]">
            <section class="space-y-5 rounded-xl bg-white p-5 sm:p-6" aria-labelledby="invoice-items">
                <div>
                    <h2 id="invoice-items" class="text-lg font-bold">Sản phẩm</h2>
                    <ul class="mt-3 divide-y divide-[#f0edf0]">
                        @foreach ($items as $item)
                            <li class="flex items-start justify-between gap-3 py-3">
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold">{{ $item['title'] }}</p>
                                    <p class="mt-1 text-xs text-[#777482]">{{ $item['variant'] }}</p>
                                    <p class="mt-1 text-xs text-[#777482]">{{ $item['quantity'] }} × {{ $money($item['unit_price']) }}</p>
                                </div>
                                <strong class="shrink-0 text-sm">{{ $money($item['line_total']) }}</strong>
                            </li>
                        @endforeach
                    </ul>
                </div>
                <div class="border-t border-[#f0edf0] pt-4">
                    <h2 class="text-lg font-bold">Thông tin nhận hàng</h2>
                    <p class="mt-2 text-sm font-semibold">{{ $invoice->recipient_name }}</p>
                    <p class="mt-1 text-sm text-[#777482]">{{ $invoice->phone_number }}</p>
                    <p class="mt-1 break-words text-sm text-[#777482]">{{ $invoice->shipping_address }}</p>
                </div>
            </section>

            <section class="rounded-xl bg-white p-5 sm:p-6" aria-labelledby="invoice-payment">
                <h2 id="invoice-payment" class="text-lg font-bold">{{ $isCanceled || $isCashOnDelivery ? 'Tổng kết đơn hàng' : 'Chuyển khoản ngân hàng' }}</h2>
                <dl class="mt-4 space-y-2 text-sm">
                    <div class="flex justify-between gap-3"><dt>Tạm tính</dt><dd>{{ $money($invoice->subtotal) }}</dd></div>
                    @if ($invoice->discount > 0)
                        <div class="flex justify-between gap-3"><dt>Giảm giá @if ($invoice->voucher_code) ({{ $invoice->voucher_code }}) @endif</dt><dd>−{{ $money($invoice->discount) }}</dd></div>
                    @endif
                    <div class="flex justify-between gap-3"><dt>Phí giao hàng</dt><dd>{{ $money($invoice->shipping) }}</dd></div>
                    <div class="flex items-center justify-between gap-3 border-t border-[#f0edf0] pt-3">
                        <dt class="font-semibold">Tổng thanh toán</dt>
                        <dd class="text-2xl font-extrabold text-[#e23560]">{{ $money($invoice->total) }}</dd>
                    </div>
                </dl>

                @if ($isCanceled)
                    <p class="mt-4 rounded-lg bg-[#fff3f6] p-3 text-sm text-[#aa2b5a]">Đơn hàng đã hủy.</p>
                @elseif ($isCashOnDelivery)
                    <p class="mt-4 text-sm text-[#777482]">{{ (int) $invoice->total === 0 ? 'Đơn hàng này không cần thanh toán.' : 'Bạn thanh toán trực tiếp khi nhận hàng.' }}</p>
                @elseif ($qrUrl)
                    <img src="{{ $qrUrl }}" width="540" height="640" referrerpolicy="no-referrer" alt="Mã VietQR chuyển khoản {{ $money($invoice->total) }}" class="mx-auto mt-4 h-auto w-full max-w-xs rounded-lg border border-[#f0edf0]">
                    <p class="mt-3 text-sm text-[#777482]">Quét mã bằng ứng dụng ngân hàng hoặc nhập thông tin chuyển khoản bên dưới.</p>
                    <dl class="mt-3 space-y-2 rounded-lg bg-[#fff3f6] p-3 text-sm">
                        <div class="flex justify-between gap-3"><dt>Ngân hàng</dt><dd class="font-semibold">{{ $bankName }}</dd></div>
                        <div class="flex justify-between gap-3"><dt>Số tài khoản</dt><dd class="font-semibold">{{ $accountNumber }}</dd></div>
                        @if ($accountName !== '')
                            <div class="flex justify-between gap-3"><dt>Chủ tài khoản</dt><dd class="text-right font-semibold">{{ $accountName }}</dd></div>
                        @endif
                        <div class="flex justify-between gap-3"><dt>Nội dung</dt><dd class="break-all text-right font-semibold">{{ $invoice->invoice_code }}</dd></div>
                    </dl>
                    @if ($invoice->payment_reported_at)
                        <p class="mt-3 rounded-lg bg-amber-50 p-3 text-sm text-amber-900" role="status">Đã gửi thông báo chuyển khoản. Giao dịch đang chờ đối chiếu.</p>
                    @elseif ($canReportBankTransfer)
                        <form action="{{ route('checkout.payment.report', $invoice->invoice_code) }}" method="POST" class="mt-4">
                            @csrf
                            <button type="submit" class="button-pink w-full">Xác nhận đã thanh toán</button>
                        </form>
                    @endif
                @elseif ((int) $invoice->total === 0)
                    <p class="mt-4 text-sm text-[#777482]">Hóa đơn này không cần chuyển khoản.</p>
                @else
                    <p class="mt-4 text-sm text-[#777482]" role="status">Hiện chưa thể hiển thị mã chuyển khoản cho hóa đơn này.</p>
                @endif
            </section>
        </div>
        <div class="flex flex-wrap gap-3">
            <a href="{{ route('cart') }}" class="button-outline">Quay lại giỏ hàng</a>
            <a href="{{ route('orders.index') }}" class="button-outline">Xem lịch sử đơn hàng</a>
        </div>
    </div>
@endsection
