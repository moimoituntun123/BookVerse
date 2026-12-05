@props(['books', 'id', 'label'])

@php $visibleCount = 5; @endphp

<x-item-carousel :id="$id" :label="$label" :item-count="$books->count()" :visible-count="$visibleCount" grid-class="book-grid">
    @foreach($books as $book)
        <div data-carousel-item @if($loop->index >= $visibleCount) hidden @endif>
            <x-book-card :book="$book" />
        </div>
    @endforeach
</x-item-carousel>
