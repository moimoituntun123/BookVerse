@php
    $idSuffix = $variant ? '-'.$variant->variant_id : '';
    $inputPrefix = $variant ? 'variants['.$variant->variant_id.'][' : '';
    $inputSuffix = $variant ? ']' : '';
    $oldPrefix = $variant ? 'variants.'.$variant->variant_id.'.' : '';
@endphp

<div class="form-group">
    <label for="book-cover-type{{ $idSuffix }}" class="form-label">Loại bìa</label>
    <input id="book-cover-type{{ $idSuffix }}" class="form-control" name="{{ $inputPrefix }}cover_type{{ $inputSuffix }}" value="{{ old($oldPrefix.'cover_type', $variant->cover_type ?? 'Bìa mềm') }}" maxlength="50" required>
</div>
<div class="form-group">
    <label for="book-isbn{{ $idSuffix }}" class="form-label">ISBN (không bắt buộc)</label>
    <input id="book-isbn{{ $idSuffix }}" class="form-control" name="{{ $inputPrefix }}isbn{{ $inputSuffix }}" value="{{ old($oldPrefix.'isbn', $variant->isbn ?? '') }}" maxlength="20">
</div>
<div class="form-group">
    <label for="book-year{{ $idSuffix }}" class="form-label">Năm xuất bản</label>
    <input id="book-year{{ $idSuffix }}" class="form-control" type="number" name="{{ $inputPrefix }}publication_year{{ $inputSuffix }}" value="{{ old($oldPrefix.'publication_year', $variant->publication_year ?? '') }}" min="1" max="9999" required>
</div>
<div class="form-group">
    <label for="book-original-price{{ $idSuffix }}" class="form-label">Giá niêm yết (₫)</label>
    <input id="book-original-price{{ $idSuffix }}" class="form-control" type="number" name="{{ $inputPrefix }}original_price{{ $inputSuffix }}" value="{{ old($oldPrefix.'original_price', $variant->original_price ?? '') }}" min="0" max="9999999999.99" step="0.01" required>
</div>
<div class="form-group">
    <label for="book-sale-price{{ $idSuffix }}" class="form-label">Giá bán (₫)</label>
    <input id="book-sale-price{{ $idSuffix }}" class="form-control" type="number" name="{{ $inputPrefix }}sale_price{{ $inputSuffix }}" value="{{ old($oldPrefix.'sale_price', $variant->sale_price ?? '') }}" min="0" max="9999999999.99" step="0.01" required>
</div>
