@extends('admin.layout')
@php
    $editing = $category !== null;
    $title = $editing ? 'Sửa danh mục sách' : 'Thêm danh mục sách';
    $status = (string) old('status', $category->status ?? 1);
@endphp
@section('title', $title.' | BookVerse')
@section('breadcrumb', $title)

@section('content')
    <div class="category-form-page">
        <div class="header-row">
            <h1 class="page-title">{{ $title }}</h1>
        </div>

        <section class="card category-form-card" aria-labelledby="category-form-title">
            <div class="category-form-heading">
                <h2 id="category-form-title" class="panel-title">Thông tin danh mục</h2>
            </div>
            <form action="{{ $editing ? route('admin.categories.update', $category->category_code) : route('admin.categories.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                @if ($editing)
                    @method('PATCH')
                @endif
                <div class="form-grid">
                    <div class="form-group">
                        <label for="category-code" class="form-label">Mã danh mục</label>
                        @if ($editing)
                            <input id="category-code" class="form-control" value="{{ $category->category_code }}" readonly aria-describedby="category-code-help">
                            <p id="category-code-help" class="form-help">Mã danh mục được dùng trong đường dẫn cửa hàng và được giữ cố định.</p>
                        @else
                            <input id="category-code" class="form-control" name="category_code" value="{{ old('category_code') }}" maxlength="50" pattern="[a-z0-9]+(?:-[a-z0-9]+)*" placeholder="sach-thieu-nhi" aria-describedby="category-code-help" required>
                            <p id="category-code-help" class="form-help">Dùng chữ thường không dấu, chữ số và dấu gạch ngang.</p>
                        @endif
                    </div>
                    <div class="form-group">
                        <label for="category-name" class="form-label">Tên danh mục</label>
                        <input id="category-name" class="form-control" name="category_name" value="{{ old('category_name', $category->category_name ?? '') }}" maxlength="150" placeholder="Sách thiếu nhi" required>
                    </div>
                    <div class="form-group">
                        <label for="category-status" class="form-label">Trạng thái</label>
                        <select id="category-status" class="form-control" name="status" required>
                            <option value="1" @selected($status === '1')>Đang mở bán</option>
                            <option value="0" @selected($status === '0')>Ngừng mở bán</option>
                        </select>
                    </div>
                    <div class="form-group category-form-wide">
                        <label for="category-description" class="form-label">Mô tả</label>
                        <textarea id="category-description" class="form-control" name="description" rows="4" maxlength="5000" placeholder="Giới thiệu ngắn về danh mục sách">{{ old('description', $category->description ?? '') }}</textarea>
                    </div>
                    <div class="form-group category-form-wide">
                        <label for="category-image" class="form-label">Ảnh danh mục</label>
                        <div class="category-upload">
                            @if ($category?->image_name)
                                <img class="category-thumbnail" src="{{ asset('images/categories/'.$category->image_name) }}" alt="Ảnh danh mục hiện tại" width="48" height="48">
                            @endif
                            <input id="category-image" class="category-file" type="file" name="image" accept="image/jpeg,image/png,image/webp" aria-describedby="category-image-help" @required(! $editing)>
                            <p id="category-image-help" class="form-help">JPG, PNG hoặc WebP, tối đa 2 MB. @if ($category?->image_name) Để trống để giữ ảnh hiện tại. @endif</p>
                        </div>
                    </div>
                </div>
                <div class="category-form-actions">
                    <a class="btn" href="{{ route('admin.categories.index') }}">Hủy</a>
                    <button type="submit" class="btn btn-primary">Lưu danh mục</button>
                </div>
            </form>
        </section>
    </div>
@endsection
