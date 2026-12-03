@extends($layout)
@section('title', 'Thêm đầu sách | BookVerse')
@section('breadcrumb', 'Thêm đầu sách')

@section('content')
    <div class="category-form-page">
        <div class="header-row">
            <h1 class="page-title">Thêm đầu sách</h1>
        </div>

        <section class="card category-form-card" aria-labelledby="book-form-title">
            <div class="category-form-heading">
                <h2 id="book-form-title" class="panel-title">Thông tin sách</h2>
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
            <form action="{{ route($storeRoute) }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="form-grid">
                    <div class="form-group">
                        <label for="book-code" class="form-label">Mã sách</label>
                        <input id="book-code" class="form-control" name="book_code" value="{{ old('book_code') }}" maxlength="30" pattern="[a-zA-Z0-9]+(?:-[a-zA-Z0-9]+)*" placeholder="VD: sach-thieu-nhi" required>
                    </div>
                    <div class="form-group">
                        <label for="book-name" class="form-label">Tên sách</label>
                        <input id="book-name" class="form-control" name="book_name" value="{{ old('book_name') }}" maxlength="255" required>
                    </div>
                    <div class="form-group">
                        <label for="book-author" class="form-label">Tác giả</label>
                        <input id="book-author" class="form-control" name="author" value="{{ old('author') }}" maxlength="255" required>
                    </div>
                    <div class="form-group">
                        <label for="book-publisher" class="form-label">Nhà xuất bản</label>
                        <input id="book-publisher" class="form-control" name="publisher" value="{{ old('publisher') }}" maxlength="150" required>
                    </div>
                    <div class="form-group">
                        <label for="book-language" class="form-label">Ngôn ngữ</label>
                        <input id="book-language" class="form-control" name="language" value="{{ old('language', 'Tiếng Việt') }}" maxlength="50" required>
                    </div>
                    <div class="form-group">
                        <label for="book-category" class="form-label">Danh mục</label>
                        <select id="book-category" class="form-control" name="category_code">
                            <option value="">Chọn danh mục (không bắt buộc)</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->category_code }}" @selected(old('category_code') === $category->category_code)>{{ $category->category_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="book-cover-type" class="form-label">Loại bìa</label>
                        <input id="book-cover-type" class="form-control" name="cover_type" value="{{ old('cover_type', 'Bìa mềm') }}" maxlength="50" required>
                    </div>
                    <div class="form-group">
                        <label for="book-year" class="form-label">Năm xuất bản</label>
                        <input id="book-year" class="form-control" type="number" name="publication_year" value="{{ old('publication_year') }}" min="1" max="9999" required>
                    </div>
                    <div class="form-group">
                        <label for="book-original-price" class="form-label">Giá niêm yết (₫)</label>
                        <input id="book-original-price" class="form-control" type="number" name="original_price" value="{{ old('original_price') }}" min="0" max="9999999999.99" step="0.01" required>
                    </div>
                    <div class="form-group">
                        <label for="book-sale-price" class="form-label">Giá bán (₫)</label>
                        <input id="book-sale-price" class="form-control" type="number" name="sale_price" value="{{ old('sale_price') }}" min="0" max="9999999999.99" step="0.01" required>
                    </div>
                    <div class="form-group category-form-wide">
                        <label for="book-description" class="form-label">Mô tả</label>
                        <textarea id="book-description" class="form-control" name="description" rows="4" maxlength="5000">{{ old('description') }}</textarea>
                    </div>
                    <div class="form-group">
                        <label for="book-cover" class="form-label">Ảnh bìa</label>
                        <div class="category-upload">
                            <input id="book-cover" class="category-file" type="file" name="cover_image" accept="image/jpeg,image/png,image/webp" aria-describedby="book-cover-help" required>
                            <p id="book-cover-help" class="form-help">Hiển thị ở trang chủ. JPG, PNG hoặc WebP, tối đa 2 MB.</p>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="book-additional-images" class="form-label">Ảnh bổ sung</label>
                        <div class="category-upload">
                            <input id="book-additional-images" class="category-file" type="file" name="additional_images[]" accept="image/jpeg,image/png,image/webp" aria-describedby="book-additional-help" multiple>
                            <p id="book-additional-help" class="form-help">Hiển thị ở trang chi tiết. Tối đa 10 ảnh JPG, PNG hoặc WebP, mỗi ảnh tối đa 2 MB.</p>
                        </div>
                    </div>
                    <div class="form-group category-form-wide">
                        <label for="book-sample-pdf" class="form-label">PDF đọc thử (không bắt buộc)</label>
                        <div class="category-upload">
                            <input id="book-sample-pdf" class="category-file" type="file" name="sample_pdf" accept=".pdf,application/pdf" aria-describedby="book-sample-help">
                            <p id="book-sample-help" class="form-help">Bạn đọc có thể mở tệp này từ trang chi tiết sách.</p>
                        </div>
                    </div>
                </div>
                <div class="category-form-actions">
                    <a class="btn" href="{{ route($dashboardRoute) }}">Hủy</a>
                    <button type="submit" class="btn btn-primary">Lưu đầu sách</button>
                </div>
            </form>
        </section>
    </div>
@endsection
