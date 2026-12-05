@extends('admin.layout')
@section('title', 'Quản lý danh mục | BookVerse')
@section('breadcrumb', 'Quản lý danh mục')

@section('content')
    <div class="header-row">
        <h1 class="page-title">Quản lý danh mục</h1>
        <a class="btn btn-primary" href="{{ route('admin.categories.create') }}">Thêm danh mục</a>
    </div>

    <section class="card table-card" aria-label="Danh sách danh mục sách">
        <div class="table-wrap">
            <table class="tbl">
                <thead>
                    <tr>
                        <th scope="col">Danh mục</th>
                        <th scope="col">Trạng thái</th>
                        <th scope="col">Số đầu sách</th>
                        <th scope="col">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($categories as $category)
                        <tr>
                            <td>
                                <div class="user-line">
                                    @if ($category->image_name)
                                        <img class="category-thumbnail" src="{{ asset('images/categories/'.$category->image_name) }}" alt="" width="48" height="48">
                                    @endif
                                    <div>
                                        <div class="strong">{{ $category->category_name }}</div>
                                        <div class="small mono">{{ $category->category_code }}</div>
                                    </div>
                                </div>
                            </td>
                            <td><span class="badge {{ $category->status ? 'green' : 'red' }}">{{ $category->status ? 'Đang mở bán' : 'Ngừng mở bán' }}</span></td>
                            <td>{{ $category->book_count }}</td>
                            <td>
                                <div class="inline-actions">
                                    <a class="btn-link" href="{{ route('admin.categories.edit', $category->category_code) }}" aria-label="Sửa {{ $category->category_name }}">Sửa</a>
                                    <form action="{{ route('admin.categories.destroy', $category->category_code) }}" method="POST"
                                        onsubmit="return confirm('Xóa danh mục này? Các đầu sách sẽ được giữ lại và gỡ khỏi danh mục.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-link danger" aria-label="Xóa {{ $category->category_name }}">Xóa</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="empty">Chưa có danh mục nào trên trang này.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($categories->hasPages())
            <nav class="header-actions pagination-hint" aria-label="Phân trang danh mục">
                @if ($categories->previousPageUrl())
                    <a class="btn" rel="prev" href="{{ $categories->previousPageUrl() }}">Trang trước</a>
                @endif
                <span>Trang {{ $categories->currentPage() }} / {{ $categories->lastPage() }}</span>
                @if ($categories->nextPageUrl())
                    <a class="btn" rel="next" href="{{ $categories->nextPageUrl() }}">Trang sau</a>
                @endif
            </nav>
        @endif
    </section>
@endsection
