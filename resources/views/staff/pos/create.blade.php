@extends('staff.layout')

@section('title', 'Tạo đơn hàng | BookVerse')
@section('breadcrumb', 'Tạo đơn hàng')

@section('content')
<link rel="stylesheet" href="{{ asset('staff-assets/pos.css') }}">
<div class="pos-page" data-search-url="{{ route('staff.pos.search') }}">
    <div class="heading-row">
        <div><div class="eyebrow">BÁN HÀNG TẠI QUẦY</div><h1 class="title">Tạo đơn hàng</h1><p class="subtitle">Quét mã hoặc nhập mã sách để thêm sản phẩm vào hóa đơn.</p></div>
        <a class="btn" href="{{ route('staff.dashboard') }}">Quay lại tổng quan</a>
    </div>

    @if ($errors->any())
        <div class="pos-alert" role="alert">{{ $errors->first() }}</div>
    @endif

    <div class="pos-grid">
        <section class="surface surface-pad">
            <div class="section-header"><div><h2 class="section-title">Thêm sách</h2><p class="section-desc">Ưu tiên mã SKU, ISBN hoặc mã sách nội bộ.</p></div></div>
            <div class="pos-scan-tools">
                <input class="field" id="book-code" type="text" maxlength="64" placeholder="Nhập SKU / ISBN / mã sách" autocomplete="off">
                <button class="btn primary" id="add-book" type="button">Thêm sách</button>
                <button class="btn soft" id="toggle-camera" type="button">Bật camera</button>
            </div>
            <div id="camera-panel" class="camera-panel" hidden>
                <div class="camera-controls"><select class="field" id="camera-select" aria-label="Chọn camera"></select><button class="btn sm" id="stop-camera" type="button">Tắt camera</button></div>
                <div id="reader" class="reader"></div>
                <p class="form-hint" id="camera-status">Cho phép trình duyệt truy cập camera để quét mã.</p>
            </div>
            <div id="pos-message" class="pos-message" role="status" aria-live="polite"></div>
            <div class="table-scroll">
                <table class="data-table pos-table"><thead><tr><th>Sách</th><th>Đơn giá</th><th>Số lượng</th><th class="text-right">Thành tiền</th><th></th></tr></thead><tbody id="cart-lines"><tr id="empty-cart"><td colspan="5"><div class="empty"><b>Chưa có sách trong đơn</b><p>Quét hoặc nhập mã sách để bắt đầu.</p></div></td></tr></tbody></table>
            </div>
        </section>

        <aside class="surface surface-pad pos-summary">
            <h2 class="section-title">Thanh toán</h2>
            <div class="pos-customer"><strong>Khách mua tại quầy</strong><span> · Không cần tài khoản khách hàng</span></div>
            <dl class="pos-totals"><div><dt>Tổng số lượng</dt><dd id="total-quantity">0</dd></div><div><dt>Tổng tiền hàng</dt><dd id="subtotal">0đ</dd></div><div><dt>Giảm giá</dt><dd><input class="field money-input" id="discount" name="discount" type="number" min="0" step="1" value="0"> đ</dd></div><div class="grand"><dt>Tổng cần thanh toán</dt><dd id="total">0đ</dd></div></dl>
            <form id="payment-form" method="POST" action="{{ route('staff.pos.store') }}">
                @csrf
                <input type="hidden" name="pos_token" value="{{ bin2hex(random_bytes(16)) }}">
                <input type="hidden" name="cash_received" id="cash-received-value">
                <input type="hidden" name="discount" id="discount-value">
                <div id="line-inputs"></div>
                <label class="pos-label" for="cash-received">Tiền khách đưa</label>
                <input class="field money-field" id="cash-received" type="number" min="0" step="1" placeholder="Nhập số tiền khách đưa" required>
                <div class="change-box"><span>Tiền thừa trả khách</span><strong id="change">0đ</strong></div>
                <button class="btn primary pos-pay" type="submit" id="pay-button" disabled>Thanh toán</button>
            </form>
            <p class="form-hint">Giá và tồn kho sẽ được kiểm tra lại trên máy chủ khi thanh toán.</p>
        </aside>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script type="module" src="{{ asset('staff-assets/pos.js') }}"></script>
@endpush
