@props(['book'])
<p class="mt-2 flex items-center gap-1 text-xs text-[#746f7e]">
    <x-icon name="star" class="h-4 w-4 fill-current text-amber-500" />
    <span class="font-semibold">{{ number_format($book['average_stars'], 1, '.', '') }} sao</span>
    <span>({{ $book['review_count'] }} đánh giá)</span>
</p>
