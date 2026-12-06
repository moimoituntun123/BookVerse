@extends('layouts.bookverse')
@section('title', 'Voucher - BookVerse')

@section('content')
    <div class="container-site space-y-8 py-8 sm:py-12">
        <h1 class="text-3xl font-extrabold tracking-tight">Voucher</h1>
        @error('voucher')
            <p class="rounded-xl bg-red-50 px-5 py-4 text-sm text-red-700" role="alert">{{ $message }}</p>
        @enderror

        @foreach ([
            ['title' => 'Voucher của tôi', 'vouchers' => $ownedVouchers, 'owned' => true],
            ['title' => 'Voucher ưu đãi', 'vouchers' => $availableVouchers, 'owned' => false],
        ] as $section)
            <section aria-labelledby="vouchers-heading-{{ $loop->index }}">
                <h2 id="vouchers-heading-{{ $loop->index }}" class="mb-4 text-xl font-bold">{{ $section['title'] }}</h2>

                @if ($section['owned'] && auth()->guest())
                    <p class="rounded-xl border border-[#ececf0] bg-white px-5 py-4 text-sm text-[#666574]">
                        <a href="{{ route('login') }}" class="font-semibold text-[#d92768] underline">Đăng nhập</a> để xem voucher bạn đã nhận.
                    </p>
                @elseif ($section['vouchers']->isEmpty())
                    <p class="rounded-xl border border-[#ececf0] bg-white px-5 py-4 text-sm text-[#666574]">
                        {{ $section['owned'] ? 'Bạn chưa nhận voucher nào.' : 'Hiện chưa có voucher trong mục này.' }}
                    </p>
                @else
                    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($section['vouchers'] as $code => $voucher)
                            <article class="flex flex-col items-start rounded-xl border border-[#f0e7eb] bg-white p-5">
                                <x-icon name="tag" class="mb-3 h-6 w-6 text-[#d92768]" />
                                <h3 class="mb-3 font-bold">{{ $voucher->voucher_name }}</h3>
                                @if (filled($voucher->description))
                                    <p class="mb-3 whitespace-pre-line wrap-anywhere text-sm text-[#666574]">{{ $voucher->description }}</p>
                                @endif
                                @if ($voucher->minimum_order_amount > 0)
                                    <p class="mb-3 text-sm text-[#666574]">Đơn từ {{ number_format($voucher->minimum_order_amount, 0, ',', '.') }}đ</p>
                                @endif
                                <code class="mt-auto rounded-md bg-[#fff0f5] px-2 py-1 text-sm font-bold text-[#aa2251]">{{ $code }}</code>
                                <p class="mt-2 text-sm text-[#666574]">Mỗi tài khoản chỉ được dùng mã một lần.</p>

                                @if ($section['owned'])
                                    <p class="mt-4 text-sm text-[#666574]">{{ $usableCodes->contains($code) ? 'Nhập mã này khi thanh toán.' : 'Hiện không thể sử dụng mã này.' }}</p>
                                @elseif (! $voucher->requires_claim)
                                    <p class="mt-4 text-sm text-[#666574]">Nhập mã trực tiếp khi thanh toán.</p>
                                @else
                                    @if ($voucher->quantity !== null)
                                        <p class="mt-2 text-sm text-[#666574]">Còn {{ $voucher->quantity }} lượt nhận.</p>
                                    @endif
                                    @auth
                                        <form action="{{ route('vouchers.claim', $code) }}" method="POST" class="mt-4">
                                            @csrf
                                            <button type="submit" class="button-pink px-4 py-2 text-sm" aria-label="Nhận voucher {{ $code }}">Nhận voucher</button>
                                        </form>
                                    @else
                                        <a href="{{ route('login') }}" class="button-pink mt-4 px-4 py-2 text-sm">Đăng nhập để nhận</a>
                                    @endauth
                                @endif
                            </article>
                        @endforeach
                    </div>
                @endif
            </section>
        @endforeach
    </div>
@endsection
