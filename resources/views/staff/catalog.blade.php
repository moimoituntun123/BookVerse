@extends('staff.layout')
@section('breadcrumb', 'Đầu sách & biến thể')

@section('content')
    <div class="section-header">
        <h1 class="section-title">Đầu sách &amp; biến thể</h1>
        <a class="btn primary" href="{{ route('staff.books.create') }}">Thêm đầu sách</a>
    </div>
    <section class="surface surface-pad" aria-label="Danh sách đầu sách theo SKU">
        <form class="toolbar" method="GET" action="{{ route('staff.catalog.index') }}">
            <div class="toolbar-left">
                <input class="field search" type="search" name="q" value="{{ $search }}" maxlength="100" placeholder="Tìm tên sách, SKU, ISBN..." aria-label="Tìm sách theo tên, tác giả, SKU hoặc ISBN">
                <button class="btn" type="submit">Tìm</button>
            </div>
        </form>
        <div class="table-scroll">
            <table class="data-table">
                <thead><tr><th scope="col">Đầu sách</th><th scope="col">SKU</th><th scope="col">ISBN</th><th scope="col">Phiên bản</th><th scope="col">Giá bán</th><th scope="col">Khả dụng</th><th scope="col">Trạng thái</th></tr></thead>
                <tbody>
                    @forelse ($variants as $variant)
                        <tr>
                            <td>{{ $variant->book_name }}<div class="secondary-text">{{ $variant->author }}</div></td>
                            <td class="text-mono">{{ $variant->sku }}</td>
                            <td class="text-mono">{{ $variant->isbn ?? '—' }}</td>
                            <td>{{ $variant->cover_type }} · {{ $variant->publication_year }}</td>
                            <td>{{ number_format($variant->sale_price, 0, ',', '.') }}đ</td>
                            <td><a href="{{ route('staff.inventory.index', ['q' => $variant->sku]) }}">{{ $variant->stock_available }}</a></td>
                            <td>{{ $variant->book_status && $variant->status ? 'Đang kinh doanh' : 'Ngừng kinh doanh' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7">Không tìm thấy biến thể phù hợp.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @include('staff.pagination', ['page' => $variants, 'paginationLabel' => 'Phân trang biến thể sách'])
    </section>
@endsection
