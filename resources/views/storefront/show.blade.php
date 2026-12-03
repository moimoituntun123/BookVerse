@extends('layouts.bookverse')
@section('title', $book['title'] . ' - BookVerse')
@section('content')
@php
    $galleryImages = collect([$book['cover']])
        ->concat(is_array($book['images'] ?? null) ? $book['images'] : [])
        ->filter(fn ($image) => is_string($image) && trim($image) !== '')
        ->unique()
        ->values();
    $imageCount = $galleryImages->count();
    $selectedVariant = $book['variants']->firstWhere('variant_id', old('variant_id')) ?? $book['variants']->first();
    $money = fn ($value) => number_format($value, 0, ',', '.') . 'đ';
    $discountFor = fn ($variant) => $variant->original_price > $variant->sale_price
        ? (int) round(100 * (1 - $variant->sale_price / $variant->original_price))
        : 0;
    $discount = $discountFor($selectedVariant);
@endphp
<div class="container-site pt-5" data-book-variant-picker>
    <nav class="mb-5 flex flex-wrap items-center gap-1.5 text-xs text-[#92909b]" aria-label="Breadcrumb"><a href="{{ route('home') }}" class="hover:text-[#d92768]">Trang chủ</a><x-icon name="chevron-right" class="h-3.5 w-3.5" /><a href="{{ route('home', ['category' => $book['category']]) }}" class="hover:text-[#d92768]">{{ $categoryName }}</a><x-icon name="chevron-right" class="h-3.5 w-3.5" /><span class="text-[#45414c]">{{ $book['title'] }}</span></nav>
    <section class="grid gap-6 rounded-xl bg-white p-5 sm:p-7 lg:grid-cols-[minmax(0,430px)_1fr] lg:gap-10">
        <div class="min-w-0">
            <div class="rounded-lg border border-[#f0edf0] bg-[#fcfafb] px-4 py-5 sm:px-8 sm:py-9" data-book-gallery @if($imageCount > 1) data-autoplay-interval="3000" @endif>
                <div class="relative flex min-h-[340px] items-center justify-center sm:min-h-[400px]" @if($imageCount > 1) role="group" aria-roledescription="carousel" aria-label="Thư viện ảnh {{ $book['title'] }}" @endif>
                    @foreach($galleryImages as $index => $image)
                        <img src="{{ '/images/books/' . $image }}" alt="Ảnh {{ $index + 1 }} của sách {{ $book['title'] }}" @if($imageCount > 1) data-gallery-image aria-hidden="{{ $index === 0 ? 'false' : 'true' }}" @endif class="book-gallery-slide {{ $imageCount > 1 ? 'absolute inset-0 opacity-0' : 'relative' }} {{ $index === 0 ? 'is-active opacity-100' : '' }} h-[325px] w-auto max-w-full object-contain drop-shadow-[10px_14px_9px_rgba(0,0,0,.15)] transition-opacity duration-500 sm:h-[400px]">
                    @endforeach
                    @if($imageCount > 1)
                        <button type="button" data-gallery-prev class="absolute left-2 z-10 flex h-10 w-10 items-center justify-center rounded-full bg-white/90 text-[#d92768] shadow-md transition hover:bg-white sm:left-3" aria-label="Ảnh trước"><x-icon name="chevron-left" /></button>
                        <button type="button" data-gallery-next class="absolute right-2 z-10 flex h-10 w-10 items-center justify-center rounded-full bg-white/90 text-[#d92768] shadow-md transition hover:bg-white sm:right-3" aria-label="Ảnh tiếp theo"><x-icon name="chevron-right" /></button>
                    @endif
                </div>
                @if($imageCount > 1)
                    <div class="mt-4 flex max-w-full gap-2 overflow-x-auto py-1" data-gallery-thumbnails role="group" aria-label="Chọn ảnh sách">
                        @foreach($galleryImages as $index => $image)
                            <button type="button" data-gallery-thumbnail aria-label="Xem ảnh {{ $index + 1 }}" aria-pressed="{{ $index === 0 ? 'true' : 'false' }}" class="shrink-0 rounded-md border-2 p-1 transition hover:border-[#d92768] {{ $index === 0 ? 'border-[#d92768]' : 'border-transparent' }}">
                                <img src="{{ '/images/books/' . $image }}" alt="" class="h-16 w-12 rounded-sm object-contain sm:h-20 sm:w-14">
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
        <div class="flex flex-col">
            <h1 class="max-w-2xl text-[27px] font-extrabold leading-[1.25] tracking-[-.025em] text-[#292935] sm:text-[34px]">{{ $book['title'] }}</h1>
            <p class="mt-3 text-sm text-[#777482]">Tác giả: <strong class="font-semibold text-[#494451]">{{ $book['author'] }}</strong></p>
            <x-book-rating :book="$book" />
            <p class="mt-2 text-sm text-[#777482]">Thể loại: <a class="font-semibold text-[#d92768] hover:underline" href="{{ route('home', ['category' => $book['category']]) }}">{{ $categoryName }}</a></p>
            <div class="mt-6 rounded-lg bg-[#fff3f6] px-5 py-5">
                <p class="text-xs font-semibold text-[#ab7187]">Giá bán</p>
                <div class="mt-1 flex flex-wrap items-center gap-3" aria-live="polite" aria-atomic="true">
                    <span class="text-[32px] font-extrabold tracking-tight text-[#e23560]" data-variant-price>{{ $money($selectedVariant->sale_price) }}</span>
                    <span class="text-sm text-[#98939f] line-through" data-variant-original @if (!$discount) hidden @endif>{{ $money($selectedVariant->original_price) }}</span>
                    <span class="rounded bg-[#e43b79] px-2 py-1 text-xs font-bold text-white" data-variant-discount @if (!$discount) hidden @endif>-{{ $discount }}%</span>
                </div>
            </div>
            <div class="mt-4">
                <label for="book-variant" class="mb-2 block text-[13px] font-semibold">Phiên bản sách</label>
                <select id="book-variant" name="variant_id" form="add-book-to-cart" data-variant-select class="w-full rounded-lg border border-[#e6e3e8] bg-white px-3 py-3 text-sm focus:border-[#d92768]" required>
                    @foreach ($book['variants'] as $variant)
                        <option value="{{ $variant->variant_id }}"
                            data-price="{{ $money($variant->sale_price) }}"
                            data-original="{{ $money($variant->original_price) }}"
                            data-cover="{{ $variant->cover_type }}"
                            data-discount="{{ $discountFor($variant) }}"
                            @selected($variant === $selectedVariant)>
                            {{ $variant->label }} @unless(str_starts_with($variant->sku, 'BV-DEMO-'))({{ $variant->sku }})@endunless
                        </option>
                    @endforeach
                </select>
                @error('variant_id')
                    <p class="mt-2 text-sm text-red-700" role="alert">{{ $message }}</p>
                @enderror
            </div>
            <p class="mt-6 text-sm leading-7 text-[#686472]">{{ $book['description'] }}</p>
            <form id="add-book-to-cart" action="{{ route('cart.add', $book['slug']) }}" method="POST" class="mt-6 flex flex-wrap items-end gap-3">@csrf
                <div><label for="quantity" class="mb-2 block text-[13px] font-semibold">Số lượng</label><div class="flex h-12 items-center overflow-hidden rounded-lg border border-[#e6e3e8]" data-quantity-picker><button class="flex h-full w-10 items-center justify-center hover:bg-[#fff0f5]" type="button" data-qty-minus aria-label="Giảm số lượng"><x-icon name="minus" class="h-4 w-4" /></button><input type="number" id="quantity" name="quantity" min="1" max="20" value="1" class="w-12 border-x border-[#eeeaf0] text-center text-sm font-semibold outline-none [appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none"><button class="flex h-full w-10 items-center justify-center hover:bg-[#fff0f5]" type="button" data-qty-plus aria-label="Tăng số lượng"><x-icon name="plus" class="h-4 w-4" /></button></div></div>
                <div class="flex max-w-full items-center gap-2">
                    @if ($book['has_sample'])
                        <a href="{{ route('books.sample', $book['slug']) }}" target="_blank" rel="noopener" class="button-outline h-12"><x-icon name="book" class="h-5 w-5" /> Đọc thử</a>
                    @else
                        <button type="button" disabled class="button-outline h-12 opacity-50" title="Sách chưa có bản đọc thử"><x-icon name="book" class="h-5 w-5" /> Đọc thử</button>
                    @endif
                    <button type="submit" class="button-pink h-12 sm:min-w-[205px]"><x-icon name="cart" class="h-5 w-5" /> Thêm vào giỏ hàng</button>
                </div>
                <a href="{{ route('cart') }}" class="button-outline h-12">Xem giỏ hàng</a>
            </form>
            <div class="mt-7 grid gap-3 border-t border-[#f0edf0] pt-5 text-xs text-[#777482] sm:grid-cols-2"><span class="flex items-center gap-2"><x-icon name="truck" class="h-5 w-5 text-[#d92768]" /> Freeship từ 250k</span><span class="flex items-center gap-2"><x-icon name="book" class="h-5 w-5 text-[#d92768]" /> <span data-variant-cover>{{ $selectedVariant->cover_type }}</span></span></div>
        </div>
    </section>
    <section class="mt-5 rounded-xl bg-white p-5 sm:p-7">
        <h2 class="text-lg font-extrabold">Thông tin sách</h2>
        <div class="mt-4 grid max-w-3xl gap-y-3 text-sm sm:grid-cols-[190px_1fr]">
            <span class="text-[#908c9a]">Tên sách</span><span class="font-medium">{{ $book['title'] }}</span>
            <span class="text-[#908c9a]">Tác giả</span><span>{{ $book['author'] }}</span>
            <span class="text-[#908c9a]">Danh mục</span><span>{{ $categoryName }}</span>
            <span class="text-[#908c9a]">Loại bìa</span><span data-variant-cover>{{ $selectedVariant->cover_type }}</span>
        </div>
        @if(filled($book['description']))
            <h3 class="mt-7 text-base font-bold">Giới thiệu nội dung</h3>
            <p class="mt-3 max-w-4xl text-sm leading-8 text-[#686472]">{{ $book['description'] }}</p>
        @endif
    </section>
    @if($relatedBooks->isNotEmpty())
        <section class="mt-5 rounded-xl bg-white p-5 sm:p-7"><div class="mb-5 flex items-center justify-between"><h2 class="section-title">Sách cùng thể loại</h2><a href="{{ route('home', ['category' => $book['category']]) }}" class="text-xs font-bold text-[#d92768]">Xem thêm</a></div><div class="book-grid">@foreach($relatedBooks as $related)<x-book-card :book="$related" />@endforeach</div></section>
    @endif
</div>
@endsection
