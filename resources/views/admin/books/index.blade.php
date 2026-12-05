@extends('admin.layout')
@section('title', 'Quản lý đầu sách | BookVerse')
@section('breadcrumb', 'Quản lý đầu sách')

@section('content')
    <div class="header-row">
        <h1 class="page-title">Quản lý đầu sách</h1>
        <a class="btn btn-primary" href="{{ route('admin.books.create') }}">Thêm đầu sách</a>
    </div>

    <section class="card table-card" aria-label="Danh sách đầu sách">
        <div class="table-wrap">
            <table class="tbl">
                <thead>
                    <tr>
                        <th scope="col">Đầu sách</th>
                        <th scope="col">Tác giả</th>
                        <th scope="col">Trạng thái</th>
                        <th scope="col">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($books as $book)
                        <tr>
                            <td>
                                <div class="user-line">
                                    @if ($book->cover)
                                        <img class="category-thumbnail" src="{{ asset($book->cover) }}" alt="" width="40" height="52">
                                    @endif
                                    <div>
                                        <div class="strong">{{ $book->book_name }}</div>
                                        <div class="small mono">{{ $book->book_code }}</div>
                                    </div>
                                </div>
                            </td>
                            <td>{{ $book->author }}</td>
                            <td><span class="badge {{ $book->status ? 'green' : 'red' }}">{{ $book->status ? 'Đang kinh doanh' : 'Ngừng kinh doanh' }}</span></td>
                            <td>
                                @php
                                    $keepBook = $book->order_count || $book->stocked_variant;
                                    $removeLabel = $keepBook ? 'Ngừng kinh doanh' : 'Xóa';
                                    $confirmation = $keepBook
                                        ? 'Ngừng kinh doanh đầu sách này? Thông tin đầu sách, tồn kho và lịch sử đơn hàng được giữ lại.'
                                        : 'Xóa vĩnh viễn đầu sách này cùng các biến thể và ảnh?';
                                @endphp
                                <div class="inline-actions">
                                    <a class="btn-link" href="{{ route('admin.books.edit', $book->book_id) }}" aria-label="Sửa {{ $book->book_name }}">Sửa</a>
                                    @if ($book->status || ! $keepBook)
                                        <form action="{{ route('admin.books.destroy', $book->book_id) }}" method="POST"
                                            onsubmit="return confirm(this.dataset.confirm)"
                                            data-confirm="{{ $confirmation }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn-link danger" aria-label="{{ $removeLabel }} {{ $book->book_name }}">
                                                {{ $removeLabel }}
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="empty">Chưa có đầu sách nào trên trang này.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($books->hasPages())
            <nav class="header-actions pagination-hint" aria-label="Phân trang đầu sách">
                @if ($books->previousPageUrl())
                    <a class="btn" rel="prev" href="{{ $books->previousPageUrl() }}">Trang trước</a>
                @endif
                <span>Trang {{ $books->currentPage() }} / {{ $books->lastPage() }}</span>
                @if ($books->nextPageUrl())
                    <a class="btn" rel="next" href="{{ $books->nextPageUrl() }}">Trang sau</a>
                @endif
            </nav>
        @endif
    </section>
@endsection
