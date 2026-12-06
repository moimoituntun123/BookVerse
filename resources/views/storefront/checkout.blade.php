@extends('layouts.bookverse')
@section('title', 'Thanh toán - BookVerse')
@section('content')
<section class="container-site py-7 sm:py-10">
    <nav class="mb-5 flex items-center gap-1.5 text-xs text-[#9a96a1]">
        <a href="{{ route('home') }}" class="hover:text-[#d92768]">Trang chủ</a>
        <x-icon name="chevron-right" class="h-3.5 w-3.5" />
        <a href="{{ route('cart') }}" class="hover:text-[#d92768]">Giỏ hàng</a>
        <x-icon name="chevron-right" class="h-3.5 w-3.5" />
        <span class="text-[#44404d]">Thanh toán</span>
    </nav>

    <h1 class="mb-6 text-[25px] font-extrabold tracking-tight sm:text-[29px]">Thanh toán đơn hàng</h1>
    @error('price')
        <p class="mb-5 rounded-lg bg-amber-50 px-4 py-3 text-sm text-amber-900" role="alert">{{ $message }}</p>
    @enderror
    @if ($errors->has('inventory'))
        <p class="mb-5 text-sm"><a class="font-semibold text-[#d92768] underline" href="{{ route('cart') }}">Quay lại giỏ hàng</a></p>
    @endif

    <form id="checkout-confirm" action="{{ route('checkout.confirm') }}" method="POST" novalidate class="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_380px]">
        @csrf
        <input type="hidden" name="price_quote" value="{{ $priceQuote }}">
        <div class="space-y-5">
            <div class="rounded-xl bg-white p-5 sm:p-6">
                <h2 class="text-lg font-extrabold">Sản phẩm đã chọn</h2>
                <div class="mt-4 divide-y divide-[#f0edf0]">
                    @foreach($items as $item)
                        @php $book = $item['book']; @endphp
                        <div class="flex gap-4 py-4 first:pt-0 last:pb-0">
                            <img class="h-24 w-16 rounded-md bg-[#faf8fa] object-contain p-1.5" src="{{ '/images/books/' . $book['cover'] }}" alt="{{ $book['title'] }}">
                            <div class="min-w-0 flex-1">
                                <p class="line-clamp-2 text-sm font-bold">{{ $book['title'] }}</p>
                                <p class="mt-1 text-xs text-[#93909d]">{{ $item['variant']->label }}</p>
                                <p class="mt-2 text-xs text-[#777482]">Số lượng: {{ $item['quantity'] }}</p>
                                @if ($item['cartPrice'] !== $book['price'])
                                    <p class="mt-1 text-xs text-amber-800">Đơn giá đã đổi từ {{ number_format($item['cartPrice'], 0, ',', '.') }}đ thành {{ number_format($book['price'], 0, ',', '.') }}đ.</p>
                                @endif
                                @php $available = $item['variant']->stock_on_hand - $item['variant']->stock_reserved; @endphp
                                @if ($available < $item['quantity'])
                                    <p class="mt-1 text-xs text-red-700">{{ $available ? 'Chỉ còn '.$available.' cuốn khả dụng.' : 'Phiên bản này đã hết hàng.' }}</p>
                                @endif
                            </div>
                            <strong class="shrink-0 text-sm text-[#e23560]">{{ number_format($item['lineTotal'], 0, ',', '.') }}đ</strong>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="rounded-xl bg-white p-5 sm:p-6">
                <h2 class="text-lg font-extrabold">Thông tin nhận hàng</h2>
                @if ($missingContactFields !== '')
                    <p class="mt-3 rounded-lg bg-amber-50 px-4 py-3 text-sm text-amber-900" role="alert">
                        Tài khoản của bạn chưa có {{ $missingContactFields }}.
                        <a href="{{ route('profile.edit') }}" class="font-semibold underline">Cập nhật thông tin tài khoản</a>
                    </p>
                @endif
                <div class="mt-4 grid gap-4 sm:grid-cols-2" data-checkout-contact="{{ session('bookverse_invoice_code') }}">
                    <div>
                        <label for="checkout-name" class="mb-1.5 block text-sm font-semibold">Họ và tên</label>
                        <input id="checkout-name" name="name" type="text" autocomplete="name" maxlength="100" required value="{{ old('name', $customer->name) }}" @if ($errors->has('name')) aria-invalid="true" aria-describedby="checkout-name-error" @endif class="w-full rounded-lg border border-[#e7e3e9] px-3 py-3 text-sm outline-none focus:border-[#e43b79]" placeholder="Nhập họ và tên">
                        @if ($errors->has('name'))<p id="checkout-name-error" class="mt-1 text-sm text-red-700" role="alert">{{ $errors->first('name') }}</p>@endif
                    </div>
                    <div>
                        <label for="checkout-phone" class="mb-1.5 block text-sm font-semibold">Số điện thoại</label>
                        <input id="checkout-phone" name="phone_number" type="tel" autocomplete="tel" maxlength="20" required value="{{ old('phone_number', $customer->phone_number) }}" @if ($errors->has('phone_number')) aria-invalid="true" aria-describedby="checkout-phone-error" @endif class="w-full rounded-lg border border-[#e7e3e9] px-3 py-3 text-sm outline-none focus:border-[#e43b79]" placeholder="Nhập số điện thoại">
                        @if ($errors->has('phone_number'))<p id="checkout-phone-error" class="mt-1 text-sm text-red-700" role="alert">{{ $errors->first('phone_number') }}</p>@endif
                    </div>
                    <div class="sm:col-span-2">
                        <label for="checkout-address" class="mb-1.5 block text-sm font-semibold">Địa chỉ nhận hàng</label>
                        <textarea id="checkout-address" name="address" rows="3" autocomplete="street-address" maxlength="255" required @if ($errors->has('address')) aria-invalid="true" aria-describedby="checkout-address-error" @endif class="w-full rounded-lg border border-[#e7e3e9] px-3 py-3 text-sm outline-none focus:border-[#e43b79]" placeholder="Nhập địa chỉ nhận hàng">{{ old('address', $customer->address) }}</textarea>
                        @if ($errors->has('address'))<p id="checkout-address-error" class="mt-1 text-sm text-red-700" role="alert">{{ $errors->first('address') }}</p>@endif
                    </div>
                    <div class="sm:col-span-2">
                        <label for="checkout-note" class="mb-1.5 block text-sm font-semibold">Ghi chú cho người đóng hàng <span class="font-normal text-[#777482]">(không bắt buộc)</span></label>
                        <textarea id="checkout-note" name="note" rows="3" maxlength="500" @error('note') aria-invalid="true" aria-describedby="checkout-note-error" @enderror class="w-full rounded-lg border border-[#e7e3e9] px-3 py-3 text-sm outline-none focus:border-[#e43b79]" placeholder="Ví dụ: Bọc chống sốc kỹ vì sách dùng làm quà.">{{ old('note') }}</textarea>
                        @error('note')<p id="checkout-note-error" class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p>@enderror
                    </div>
                </div>
            </div>
        </div>

        <aside class="rounded-xl bg-white p-5 sm:p-6">
            <details @if ($errors->hasAny(['coupon', 'selected_coupon'])) open @endif>
                <summary class="button-outline flex w-full cursor-pointer list-none justify-between [&::-webkit-details-marker]:hidden">
                    Chọn mã giảm giá
                    <x-icon name="chevron-down" class="h-4 w-4" />
                </summary>
                <div class="mt-4 space-y-4" data-checkout-coupon>
                    <div>
                        <label for="checkout-coupon" class="mb-1.5 block text-sm font-semibold">Nhập mã giảm giá</label>
                        <input id="checkout-coupon" type="text" name="coupon" value="{{ old('coupon') }}" maxlength="30" aria-label="Nhập mã giảm giá" placeholder="Nhập mã" class="w-full rounded-lg border border-[#e7e3e9] px-3 py-2.5 text-sm uppercase outline-none focus:border-[#e43b79]">
                    </div>
                    @if ($availableVouchers->isNotEmpty())
                        <fieldset>
                            <legend class="mb-2 text-sm font-semibold">Mã có thể áp dụng</legend>
                            <div class="max-h-56 space-y-2 overflow-y-auto">
                                @foreach ($availableVouchers as $voucher)
                                    <label class="flex cursor-pointer items-center gap-3 rounded-lg border border-[#e7e3e9] px-3 py-2 text-sm hover:bg-[#fff0f5]">
                                        <input type="radio" name="selected_coupon" value="{{ $voucher->voucher_code }}" @checked(!old('coupon') && old('selected_coupon', $coupon) === $voucher->voucher_code) class="accent-[#d92768]">
                                        <span><strong class="block">{{ $voucher->voucher_code }}</strong><span class="text-[#777482]">{{ $voucher->voucher_name }}</span></span>
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>
                    @else
                        <p class="text-sm text-[#777482]">Hiện chưa có mã phù hợp với đơn hàng.</p>
                    @endif
                    @if ($errors->hasAny(['coupon', 'selected_coupon']))
                        <p class="text-xs text-red-600" role="alert">{{ $errors->first('coupon') ?: $errors->first('selected_coupon') }}</p>
                    @endif
                    <button type="submit" formaction="{{ route('checkout.coupon') }}" class="button-pink w-full">Áp dụng</button>
                </div>
            </details>

            <div class="mt-5 space-y-4 border-t border-[#ece9ee] pt-5 text-sm">
                <div class="flex justify-between gap-3"><span class="text-[#84808c]">Tạm tính</span><strong>{{ number_format($subtotal, 0, ',', '.') }}đ</strong></div>
                @if($discount > 0)
                    <div class="flex justify-between gap-3 text-green-700"><span>Giảm giá ({{ $coupon }})</span><strong>-{{ number_format($discount, 0, ',', '.') }}đ</strong></div>
                @endif
                @if($coupon === 'FREESHIP')
                    <div class="flex justify-between gap-3 text-green-700"><span>Mã FREESHIP</span><strong>Miễn phí giao hàng</strong></div>
                @endif
                <div class="flex justify-between gap-3"><span class="text-[#84808c]">Phí giao hàng</span><strong class="{{ $shipping === 0 ? 'text-green-600' : '' }}">{{ $shipping === 0 ? 'Miễn phí' : number_format($shipping, 0, ',', '.') . 'đ' }}</strong></div>
            </div>

            <div class="my-5 border-t border-[#ece9ee]"></div>
            <div class="flex items-start justify-between gap-3">
                <span class="text-sm font-bold">Tổng thanh toán</span>
                <strong class="text-[24px] leading-none text-[#e23560]">{{ number_format($total, 0, ',', '.') }}đ</strong>
            </div>

            <fieldset class="mt-5 min-w-0 border-t border-[#ece9ee] pt-4" aria-labelledby="checkout-payment-title">
                <h2 id="checkout-payment-title" class="text-lg font-extrabold">Phương thức thanh toán</h2>
                <div class="mt-3 grid gap-2">
                    <label class="flex cursor-pointer items-start gap-3 rounded-lg border border-[#e7e3e9] p-3 text-sm has-checked:border-[#e43b79] has-checked:bg-[#fff3f6]">
                        <input type="radio" name="payment_method" value="bank_transfer" form="checkout-confirm" @checked(old('payment_method', 'bank_transfer') === 'bank_transfer') required class="mt-1 accent-[#d92768]">
                        <span><strong class="block">Chuyển khoản online</strong><span class="mt-1 block text-[#777482]">Quét mã QR trên hóa đơn sau khi đặt hàng.</span></span>
                    </label>
                    <label class="flex cursor-pointer items-start gap-3 rounded-lg border border-[#e7e3e9] p-3 text-sm has-checked:border-[#e43b79] has-checked:bg-[#fff3f6]">
                        <input type="radio" name="payment_method" value="cod" form="checkout-confirm" @checked(old('payment_method') === 'cod') required class="mt-1 accent-[#d92768]">
                        <span><strong class="block">Thanh toán khi nhận hàng</strong><span class="mt-1 block text-[#777482]">Trả tiền trực tiếp khi đơn được giao.</span></span>
                    </label>
                </div>
                @error('payment_method')<p class="mt-2 text-sm text-red-700" role="alert">{{ $message }}</p>@enderror
            </fieldset>

            <button type="submit" form="checkout-confirm" class="button-pink mt-6 w-full">Đặt hàng</button>
            <a href="{{ route('cart') }}" class="mt-4 flex items-center justify-center gap-2 text-sm font-semibold text-[#d92768] hover:underline">
                <x-icon name="chevron-left" class="h-4 w-4" /> Quay lại giỏ hàng
            </a>
        </aside>
    </form>
</section>
@endsection
