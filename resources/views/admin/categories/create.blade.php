@extends('admin.layout')
@section('title', 'Thêm danh mục sách | BookVerse')
@section('breadcrumb', 'Thêm danh mục sách')

@section('content')
    <div class="category-form-page">
        <div class="header-row">
            <div><h1 class="page-title">Thêm danh mục sách</h1></div>
        </div>

        <section class="card category-form-card" aria-labelledby="category-form-title">
            <div class="category-form-heading">
                <h2 id="category-form-title" class="panel-title">Thông tin danh mục</h2>
                <p class="panel-desc">Nhập thông tin và chọn ảnh đại diện cho danh mục.</p>
            </div>
            @if (session('success'))
                <p class="callout" role="status">{{ session('success') }}</p>
            @endif
            @if ($errors->any())
                <ul class="callout" role="alert">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            @endif
            <form action="{{ route('admin.categories.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="form-grid">
                    <div class="form-group">
                        <label for="category-code" class="form-label">Mã danh mục</label>
                        <input id="category-code" class="form-control" name="category_code" value="{{ old('category_code') }}" maxlength="50" pattern="[a-z0-9]+(?:-[a-z0-9]+)*" placeholder="sach-thieu-nhi" aria-describedby="category-code-help" required>
                        <p id="category-code-help" class="form-help">Dùng chữ thường không dấu, chữ số và dấu gạch ngang.</p>
                    </div>
                    <div class="form-group">
                        <label for="category-name" class="form-label">Tên danh mục</label>
                        <input id="category-name" class="form-control" name="category_name" value="{{ old('category_name') }}" maxlength="150" placeholder="Sách thiếu nhi" required>
                    </div>
                    <div class="form-group">
                        <label for="category-status" class="form-label">Trạng thái</label>
                        <select id="category-status" class="form-control" name="status" required>
                            <option value="1" @selected(old('status', '1') === '1')>Đang mở bán</option>
                            <option value="0" @selected(old('status') === '0')>Ngừng mở bán</option>
                        </select>
                    </div>
                    <div class="form-group category-form-wide">
                        <label for="category-description" class="form-label">Mô tả</label>
                        <textarea id="category-description" class="form-control" name="description" rows="4" maxlength="5000" placeholder="Giới thiệu ngắn về danh mục sách">{{ old('description') }}</textarea>
                    </div>
                    <div class="form-group category-form-wide">
                        <label for="category-image" class="form-label">Ảnh danh mục</label>
                        <div class="category-upload">
                            <input id="category-image" class="category-file" type="file" name="image" accept="image/jpeg,image/png,image/webp" aria-describedby="category-image-help" required>
                            <p id="category-image-help" class="form-help">JPG, PNG hoặc WebP, tối đa 2 MB.</p>
                        </div>
                    </div>
                </div>
                <div class="category-form-actions">
                    <a class="btn" href="{{ route('admin.dashboard') }}">Hủy</a>
                    <button type="submit" class="btn btn-primary">Lưu danh mục</button>
                </div>
            </form>
        </section>
    </div>
@endsection
