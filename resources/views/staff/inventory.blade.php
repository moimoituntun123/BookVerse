@extends('staff.layout')
@section('title', 'Tồn kho & nhập/xuất | BookVerse')
@section('breadcrumb', 'Tồn kho & nhập/xuất')

@section('content')
    <div class="section-header">
        <h1 class="section-title">Tồn kho &amp; nhập/xuất</h1>
        @include('staff.sku-creation')
    </div>

    <section id="phieu-kho" class="surface surface-pad inventory-section" aria-labelledby="inventory-form-title">
        <h2 id="inventory-form-title" class="section-title">Ghi phiếu kho</h2>
        @if (! $hasSkus)
            <p class="section-desc">Hãy thêm đầu sách để có SKU ghi phiếu kho.</p>
        @else
            <form method="POST" action="{{ route('staff.inventory.store') }}" class="inventory-form" data-inventory-form>
                @csrf
                <input type="hidden" name="request_token" value="{{ $requestToken }}">
                <div class="form-grid">
                    <div class="form-group">
                        @php $identifier = old('sku', $selectedSku); @endphp
                        <label class="form-label" for="inventory-sku">Phiên bản sách (SKU)</label>
                        <div class="book-code-input">
                            <input class="form-control" id="inventory-sku" name="sku" type="text" maxlength="64" autocomplete="off" spellcheck="false"
                                placeholder="Nhập mã sách, ISBN hoặc SKU" value="{{ is_string($identifier) ? $identifier : '' }}"
                                data-book-code @error('sku') aria-invalid="true" @enderror required>
                            <button type="button" class="btn sm book-scan-button" aria-controls="inventory-sku" data-scan-book>
                                <svg aria-hidden="true"><use href="#i-scan"/></svg> Quét mã
                            </button>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="inventory-direction">Loại phiếu</label>
                        <select class="form-control" id="inventory-direction" name="direction" required>
                            <option value="in" @selected(old('direction') === 'in')>Nhập kho</option>
                            <option value="out" @selected(old('direction') === 'out')>Xuất kho</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="inventory-quantity">Số lượng (cuốn)</label>
                        <input class="form-control" id="inventory-quantity" name="quantity" type="number" min="1" max="100000" step="1" value="{{ is_scalar(old('quantity')) ? old('quantity') : '' }}" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="inventory-note">Lý do</label>
                        <input class="form-control" id="inventory-note" name="note" maxlength="255" value="{{ is_string(old('note')) ? old('note') : '' }}" required>
                    </div>
                </div>
                @include('staff.book-scanner-camera')
                <button class="btn primary" type="submit">Lưu phiếu</button>
            </form>
        @endif
    </section>

    <section class="surface surface-pad inventory-section" aria-labelledby="inventory-stock-title">
        <div class="section-header">
            <h2 id="inventory-stock-title" class="section-title">Tồn kho theo SKU</h2>
            <form action="{{ route('staff.inventory.index') }}" method="GET" class="inline-actions">
                <input class="field search" type="search" name="q" maxlength="100" value="{{ $keyword }}" placeholder="Tìm SKU hoặc tên sách" aria-label="Tìm SKU hoặc tên sách trong kho và lịch sử">
                <button class="btn" type="submit">Tìm</button>
                @if ($keyword !== '')
                    <a class="btn" href="{{ route('staff.inventory.index') }}">Xóa bộ lọc</a>
                @endif
            </form>
        </div>
        <div class="table-scroll">
            <table class="data-table">
                <thead><tr><th scope="col">SKU</th><th scope="col">Sách</th><th scope="col">Tồn thực tế</th><th scope="col">Đang giữ</th><th scope="col">Khả dụng</th><th scope="col">Thao tác</th></tr></thead>
                <tbody>
                    @forelse ($variants as $variant)
                        <tr>
                            <td class="text-mono">{{ $variant->sku }}</td>
                            <td>{{ $variant->book_name }}<div class="secondary-text">{{ $variant->cover_type }} · {{ $variant->publication_year }}</div></td>
                            <td>{{ $variant->stock_on_hand }}</td>
                            <td>{{ $variant->stock_reserved }}</td>
                            <td class="{{ $variant->stock_available ? 'stock-ok' : 'stock-low' }}">{{ $variant->stock_available }}</td>
                            <td><a class="btn sm" href="{{ route('staff.inventory.index', ['sku' => $variant->sku, 'q' => $keyword ?: null]) }}#phieu-kho" aria-label="Ghi phiếu cho SKU {{ $variant->sku }}">Ghi phiếu</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6">Không tìm thấy SKU phù hợp.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($variants->hasPages())
            <nav class="inline-actions inventory-paging" aria-label="Phân trang tồn kho">
                @if ($variants->previousPageUrl())
                    <a class="btn sm" href="{{ $variants->previousPageUrl() }}" rel="prev">Trang trước</a>
                @endif
                @if ($variants->nextPageUrl())
                    <a class="btn sm" href="{{ $variants->nextPageUrl() }}" rel="next">Trang sau</a>
                @endif
            </nav>
        @endif
    </section>

    <section id="lich-su-kho" class="surface surface-pad inventory-section" aria-labelledby="inventory-history-title">
        <h2 id="inventory-history-title" class="section-title">Lịch sử nhập/xuất</h2>
        <div class="table-scroll">
            <table class="data-table">
                <thead><tr><th scope="col">Mã phiếu</th><th scope="col">Thời gian</th><th scope="col">SKU</th><th scope="col">Loại</th><th scope="col">Số lượng</th><th scope="col">Nhân viên</th><th scope="col">Lý do</th></tr></thead>
                <tbody>
                    @forelse ($movements as $movement)
                        <tr>
                            <td class="text-mono">{{ $movement->direction === 'in' ? 'NK-' : 'XK-' }}{{ $movement->id }}</td>
                            <td>{{ \Illuminate\Support\Carbon::parse($movement->created_at)->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') }}</td>
                            <td><span class="text-mono">{{ $movement->sku }}</span><div class="secondary-text">{{ $movement->book_name }}</div></td>
                            <td><span class="badge {{ $movement->direction === 'in' ? 'green' : 'orange' }}">{{ $movement->direction === 'in' ? 'Nhập kho' : 'Xuất kho' }}</span></td>
                            <td>{{ $movement->quantity }}</td>
                            <td>{{ $movement->staff_name ?? '—' }}</td>
                            <td>{{ $movement->note }} @if($movement->order_code)<div class="secondary-text">{{ $movement->order_code }}</div>@endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="7">Chưa có phiếu kho phù hợp.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($movements->hasPages())
            <nav class="inline-actions inventory-paging" aria-label="Phân trang lịch sử kho">
                @if ($movements->previousPageUrl())
                    <a class="btn sm" href="{{ $movements->previousPageUrl() }}" rel="prev">Trang trước</a>
                @endif
                @if ($movements->nextPageUrl())
                    <a class="btn sm" href="{{ $movements->nextPageUrl() }}" rel="next">Trang sau</a>
                @endif
            </nav>
        @endif
    </section>
@endsection

@section('staff-scripts')
    <script type="module" src="{{ asset('staff-assets/inventory.js') }}"></script>
@endsection
