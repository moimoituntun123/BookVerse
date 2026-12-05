<section class="detail-section" aria-labelledby="order-verification-title">
    <h2 id="order-verification-title" class="section-title">Đối chiếu sách trước khi bàn giao</h2>
    <form method="POST" action="{{ route('staff.fulfillment.update', $order->order_code) }}" class="order-verification" data-order-verification>
        @csrf
        @method('PATCH')
        <input type="hidden" name="status" value="{{ $order->status }}">
        <input type="hidden" name="return_to" value="detail">
        <input type="hidden" name="verify_products" value="1">
        <input type="hidden" name="confirmation_order" value="{{ $order->order_code }}">
        @php $retryingVerification = old('confirmation_order') === $order->order_code; @endphp

        @foreach ($verificationItems as $item)
            @php
                $field = 'codes.'.$item->variant_id;
                $inputId = 'product-code-'.$item->variant_id;
                $previousCode = $retryingVerification ? old($field) : null;
            @endphp
            <div class="form-group order-verification-item">
                <label for="{{ $inputId }}">{{ $item->book_name }} × {{ $item->quantity }}</label>
                <p class="secondary-text">{{ $item->cover_type }} @if($item->volume_number !== null) · Tập {{ $item->volume_number }} @endif · {{ $item->publication_year }}</p>
                <div class="book-code-input">
                    <input id="{{ $inputId }}" name="codes[{{ $item->variant_id }}]" type="text" maxlength="64" autocomplete="off" spellcheck="false"
                        placeholder="Nhập SKU hoặc quét mã sách" data-book-code required
                        value="{{ is_string($previousCode) ? $previousCode : '' }}"
                        @if($retryingVerification && $errors->has($field)) aria-invalid="true" aria-describedby="{{ $inputId }}-error" @endif>
                    <button type="button" class="btn sm book-scan-button" data-scan-book aria-controls="{{ $inputId }}" aria-label="Quét mã {{ $item->book_name }} {{ $item->cover_type }}">
                        <svg aria-hidden="true"><use href="#i-scan"/></svg> Quét mã
                    </button>
                </div>
                @if ($retryingVerification)
                    @error($field)
                        <p class="warning-box" id="{{ $inputId }}-error" role="alert">{{ $message }}</p>
                    @enderror
                @endif
            </div>
        @endforeach

        @include('staff.book-scanner-camera')
        <div class="inline-actions">
            <button type="submit" class="btn primary">Kiểm tra sản phẩm</button>
            <span class="section-desc" role="status" data-verification-progress></span>
        </div>
    </form>
</section>
