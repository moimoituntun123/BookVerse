@props(['id', 'label', 'itemCount', 'visibleCount', 'start' => 0, 'gridClass'])

<div class="relative" @if($itemCount > $visibleCount) data-item-carousel data-visible-count="{{ $visibleCount }}" @endif>
    @if($itemCount > $visibleCount)
        <div class="pointer-events-none absolute inset-0 z-10 flex items-center justify-between" role="group" aria-label="{{ $label }}">
            <button type="button" data-carousel-prev aria-controls="{{ $id }}" aria-label="Mục trước" aria-disabled="{{ $start === 0 ? 'true' : 'false' }}" class="pointer-events-auto flex h-9 w-9 items-center justify-center rounded-full border border-pink-200 bg-white text-[#d92768] hover:bg-pink-50 aria-disabled:cursor-default aria-disabled:opacity-40 sm:h-10 sm:w-10">
                <x-icon name="chevron-left" class="h-5 w-5" />
            </button>
            <button type="button" data-carousel-next aria-controls="{{ $id }}" aria-label="Mục tiếp theo" aria-disabled="{{ $start === $itemCount - $visibleCount ? 'true' : 'false' }}" class="pointer-events-auto flex h-9 w-9 items-center justify-center rounded-full border border-pink-200 bg-white text-[#d92768] hover:bg-pink-50 aria-disabled:cursor-default aria-disabled:opacity-40 sm:h-10 sm:w-10">
                <x-icon name="chevron-right" class="h-5 w-5" />
            </button>
        </div>
        <span class="sr-only" role="status" data-carousel-status>Mục {{ $start + 1 }}–{{ $start + $visibleCount }} / {{ $itemCount }}</span>
    @endif
    <div id="{{ $id }}" @class([$gridClass, 'px-10 sm:px-12' => $itemCount > $visibleCount])>
        {{ $slot }}
    </div>
</div>
