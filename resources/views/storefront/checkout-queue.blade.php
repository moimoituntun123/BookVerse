@extends('layouts.bookverse')
@section('title', 'Đang xử lý đơn hàng - BookVerse')

@section('content')
    <section class="container-site py-8 sm:py-12">
        <div class="rounded-xl bg-white p-6 sm:p-8">
            <h1 class="text-xl font-extrabold">Đang xử lý đơn hàng</h1>
            <p class="mt-3 text-sm text-[#777482]" role="status">Yêu cầu đã vào hàng đợi. Kết quả sẽ được cập nhật tự động khi đến lượt.</p>
            <form method="POST" action="{{ route('checkout.queue.process', $code) }}" class="mt-5" data-checkout-queue>
                @csrf
                <button type="submit" class="button-outline">Kiểm tra kết quả</button>
            </form>
        </div>
    </section>
@endsection
