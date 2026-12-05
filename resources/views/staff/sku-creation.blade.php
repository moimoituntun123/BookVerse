<button type="button" class="btn primary" aria-haspopup="dialog" aria-controls="create-sku-dialog" data-open-sku-dialog>Tạo mã SKU</button>
<dialog id="create-sku-dialog" class="modal sku-creation-dialog" aria-labelledby="create-sku-title" data-sku-dialog @if($errors->skuCreation->any()) data-reopen @endif>
    <div class="modal-top">
        <h2 id="create-sku-title">Tạo mã SKU</h2>
    </div>
    @if ($books->isEmpty())
        <div class="modal-body">
            <p>Hãy thêm đầu sách để có thể tạo mã SKU.</p>
        </div>
        <div class="modal-foot">
            <button type="button" class="btn" data-close-sku-dialog>Đóng</button>
            <a class="btn primary" href="{{ route('staff.books.create') }}">Thêm đầu sách</a>
        </div>
    @else
        <form method="POST" action="{{ route('staff.inventory.skus.store') }}" data-sku-form>
            @csrf
            <div class="modal-body sku-creation-fields">
                <div class="form-grid">
                    <div class="form-group wide">
                        <label for="sku-isbn">Mã ISBN</label>
                        <div class="book-code-input">
                            <input id="sku-isbn" name="isbn" type="text" maxlength="20" autocomplete="off" spellcheck="false"
                                placeholder="Nhập hoặc quét ISBN" value="{{ is_string(old('isbn')) ? old('isbn') : '' }}"
                                data-book-code @error('isbn', 'skuCreation') aria-invalid="true" @enderror required>
                            <button type="button" class="btn sm book-scan-button" aria-controls="sku-isbn" data-scan-book>
                                <svg aria-hidden="true"><use href="#i-scan"/></svg> Quét mã
                            </button>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="sku-cover-type">Loại bìa</label>
                        <select id="sku-cover-type" name="cover_type" required>
                            <option value="">Chọn loại bìa</option>
                            @foreach ($skuCoverTypes as $cover)
                                <option value="{{ $cover }}" @selected(old('cover_type') === $cover)>{{ $cover }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="sku-volume-number">Số tập (không bắt buộc)</label>
                        <input id="sku-volume-number" name="volume_number" type="number" min="1" max="9999" step="1"
                            value="{{ is_scalar(old('volume_number')) ? old('volume_number') : '' }}">
                    </div>
                    <div class="form-group">
                        <label for="sku-publication-year">Năm xuất bản</label>
                        <input id="sku-publication-year" name="publication_year" type="number" min="1" max="9999" step="1"
                            value="{{ is_scalar(old('publication_year')) ? old('publication_year') : '' }}" required>
                    </div>
                    <div class="form-group">
                        <label for="sku-book-id">Đầu sách</label>
                        <select id="sku-book-id" name="book_id" aria-describedby="sku-book-help">
                            <option value="">Tự nhận diện theo ISBN</option>
                            @foreach ($books as $book)
                                <option value="{{ $book->book_id }}" @selected(is_scalar(old('book_id')) && (string) old('book_id') === (string) $book->book_id)>{{ $book->book_name }} · {{ $book->book_code }}</option>
                            @endforeach
                        </select>
                        <p class="form-hint" id="sku-book-help">Chọn đầu sách khi ISBN chưa được gắn với một đầu sách duy nhất.</p>
                    </div>
                </div>
                @include('staff.book-scanner-camera')
            </div>
            <div class="modal-foot">
                <button type="button" class="btn" data-close-sku-dialog>Hủy</button>
                <button type="submit" class="btn primary">Xác nhận tạo mã SKU</button>
            </div>
        </form>
    @endif
    <x-notifications bag="skuCreation" />
</dialog>
