@extends($layout)
@php
    $editing = isset($book);
    $title = $editing ? 'Sửa đầu sách' : 'Thêm đầu sách';
@endphp
@section('title', $title.' | BookVerse')
@section('breadcrumb', $title)

@section('content')
    <div class="category-form-page">
        <div class="header-row">
            <h1 class="page-title">{{ $title }}</h1>
        </div>

        <section class="card category-form-card" aria-labelledby="book-form-title">
            <div class="category-form-heading">
                <h2 id="book-form-title" class="panel-title">Thông tin sách</h2>
            </div>
            <form action="{{ $editing ? route('admin.books.update', $book->book_id) : route($storeRoute) }}" method="POST" enctype="multipart/form-data">
                @csrf
                @if ($editing)
                    @method('PATCH')
                @endif
                <div class="form-grid">
                    @unless ($autoBookCode ?? false)
                        <div class="form-group">
                            <label for="book-code" class="form-label">Mã sách</label>
                            @if ($editing)
                                <input id="book-code" class="form-control" value="{{ $book->book_code }}" readonly>
                            @else
                                <input id="book-code" class="form-control" name="book_code" value="{{ old('book_code') }}" maxlength="30" pattern="[a-zA-Z0-9]+(?:-[a-zA-Z0-9]+)*" placeholder="VD: sach-thieu-nhi" required>
                            @endif
                        </div>
                    @endunless
                    <div class="form-group">
                        <label for="book-name" class="form-label">Tên sách</label>
                        <input id="book-name" class="form-control" name="book_name" value="{{ old('book_name', $book->book_name ?? '') }}" maxlength="255"
                            @if ($autoBookCode ?? false) aria-describedby="book-code-help" @endif required>
                        @if ($autoBookCode ?? false)
                            <p id="book-code-help" class="form-help">Mã sách sẽ được tạo tự động từ tên sách khi lưu.</p>
                        @endif
                    </div>
                    <div class="form-group">
                        <label for="book-author" class="form-label">Tác giả</label>
                        <input id="book-author" class="form-control" name="author" value="{{ old('author', $book->author ?? '') }}" maxlength="255" required>
                    </div>
                    <div class="form-group">
                        <label for="book-publisher" class="form-label">Nhà xuất bản</label>
                        <input id="book-publisher" class="form-control" name="publisher" value="{{ old('publisher', $book->publisher ?? '') }}" maxlength="150" required>
                    </div>
                    <div class="form-group">
                        <label for="book-language" class="form-label">Ngôn ngữ</label>
                        <input id="book-language" class="form-control" name="language" value="{{ old('language', $book->language ?? 'Tiếng Việt') }}" maxlength="50" required>
                    </div>
                    @if ($editing)
                        <div class="form-group">
                            <label for="book-status" class="form-label">Trạng thái</label>
                            <select id="book-status" class="form-control" name="status" required>
                                <option value="1" @selected((string) old('status', $book->status) === '1')>Đang kinh doanh</option>
                                <option value="0" @selected((string) old('status', $book->status) === '0')>Ngừng kinh doanh</option>
                            </select>
                        </div>
                    @endif
                    <fieldset class="category-form-wide book-fieldset book-category-fieldset">
                        <legend class="form-label">Danh mục (không bắt buộc)</legend>
                        @if ($editing)
                            <input type="hidden" name="sync_categories" value="1">
                        @endif
                        @php $checkedCategories = (array) old('category_codes', old('sync_categories') ? [] : ($selectedCategories ?? [])); @endphp
                        <div class="form-grid book-category-options">
                            @forelse ($categories as $category)
                                <label>
                                    <input type="checkbox" name="category_codes[]" value="{{ $category->category_code }}" @checked(in_array($category->category_code, $checkedCategories, true))>
                                    <span>{{ $category->category_name }} @if (! $category->status) (Ngừng mở bán) @endif</span>
                                </label>
                            @empty
                                <p class="form-help">Chưa có danh mục để chọn.</p>
                            @endforelse
                        </div>
                    </fieldset>
                    @if ($editing)
                        @foreach ($variants as $variant)
                            <fieldset class="category-form-wide book-fieldset">
                                <legend class="form-label">Biến thể {{ $variant->sku }}</legend>
                                <div class="form-grid">
                                    @include('admin.books.variant-fields', ['variant' => $variant])
                                </div>
                            </fieldset>
                        @endforeach
                    @else
                        @include('admin.books.variant-fields', ['variant' => null])
                    @endif
                    <div class="form-group category-form-wide">
                        <label for="book-description" class="form-label">Mô tả</label>
                        <textarea id="book-description" class="form-control" name="description" rows="4" maxlength="5000">{{ old('description', $book->description ?? '') }}</textarea>
                    </div>
                    <div class="form-group">
                        <label for="book-cover" class="form-label">Ảnh bìa</label>
                        <div class="category-upload">
                            @if ($editing && ($cover = $images->firstWhere('is_primary', true)))
                                <img class="category-thumbnail" src="{{ asset($cover->image_path) }}" alt="Ảnh bìa hiện tại" width="48" height="48">
                            @endif
                            <input id="book-cover" class="category-file" type="file" name="cover_image" accept="image/jpeg,image/png,image/webp" aria-describedby="book-cover-help" @required(! $editing)>
                            <p id="book-cover-help" class="form-help">JPG, PNG hoặc WebP, tối đa 2 MB. @if ($editing) Để trống để giữ ảnh bìa hiện tại. @endif</p>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="book-additional-images" class="form-label">Ảnh bổ sung</label>
                        <div class="category-upload">
                            @if ($editing)
                                <div class="inline-actions">
                                    @foreach ($images->where('is_primary', false) as $image)
                                        <img class="category-thumbnail" src="{{ asset($image->image_path) }}" alt="Ảnh bổ sung {{ $loop->iteration }}" width="40" height="40">
                                    @endforeach
                                </div>
                            @endif
                            <input id="book-additional-images" class="category-file" type="file" name="additional_images[]" accept="image/jpeg,image/png,image/webp" aria-describedby="book-additional-help" multiple>
                            <p id="book-additional-help" class="form-help">Tối đa 10 ảnh JPG, PNG hoặc WebP, mỗi ảnh tối đa 2 MB. @if ($editing) Chọn ảnh mới để thay bộ ảnh bổ sung hiện tại. @endif</p>
                        </div>
                    </div>
                    <div class="form-group category-form-wide">
                        <label for="book-sample-pdf" class="form-label">PDF đọc thử (không bắt buộc)</label>
                        <div class="category-upload">
                            <input id="book-sample-pdf" class="category-file" type="file" name="sample_pdf" accept=".pdf,application/pdf" aria-describedby="book-sample-help">
                            <p id="book-sample-help" class="form-help">
                                @if ($editing && $book->sample_pdf_path)
                                    Sách đã có PDF đọc thử. Để trống để giữ tệp hiện tại.
                                @else
                                    Bạn đọc có thể mở tệp này từ trang chi tiết sách.
                                @endif
                            </p>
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
