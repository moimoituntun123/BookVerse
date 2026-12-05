@extends('staff.layout')

@section('title', 'Hóa đơn '.$invoice->invoice_code.' | BookVerse')
@section('breadcrumb', 'Hóa đơn bán tại quầy')

@section('content')
<link rel="stylesheet" href="{{ asset('staff-assets/pos.css') }}">
<div class="pos-page">
    <div class="heading-row no-print"><div><div class="eyebrow">THANH TOÁN THÀNH CÔNG</div><h1 class="title">Hóa đơn bán hàng</h1></div><div class="heading-actions"><button class="btn primary" type="button" onclick="window.print()">In hóa đơn</button><a class="btn" href="{{ route('staff.pos.create') }}">Tạo đơn hàng mới</a></div></div>
    <section class="surface surface-pad invoice-paper">
        <div class="invoice-head"><div><h2>BookVerse</h2><p>Bán hàng trực tiếp tại quầy</p></div><div class="text-right"><strong>#{{ $invoice->invoice_code }}</strong><p>{{ \Illuminate\Support\Carbon::parse($invoice->ordered_at)->format('d/m/Y H:i') }}</p></div></div>
        <div class="invoice-meta"><div><span>Nhân viên</span><strong>{{ $invoice->staff_name }}</strong></div><div><span>Khách hàng</span><strong>Khách mua tại quầy</strong></div><div><span>Thanh toán</span><strong>Tiền mặt</strong></div></div>
        <div class="table-scroll"><table class="data-table"><thead><tr><th>Mã sách</th><th>Tên sách</th><th class="text-right">SL</th><th class="text-right">Đơn giá</th><th class="text-right">Thành tiền</th></tr></thead><tbody>@foreach ($items as $item)<tr><td class="text-mono">{{ $item['sku'] ?? $item['code'] }}</td><td>{{ $item['title'] }}</td><td class="text-right">{{ $item['quantity'] }}</td><td class="text-right">{{ number_format($item['unit_price'], 0, ',', '.') }}đ</td><td class="text-right">{{ number_format($item['line_total'], 0, ',', '.') }}đ</td></tr>@endforeach</tbody></table></div>
        <div class="invoice-total"><div><span>Tổng tiền hàng</span><strong>{{ number_format($invoice->subtotal, 0, ',', '.') }}đ</strong></div><div><span>Giảm giá</span><strong>-{{ number_format($invoice->discount, 0, ',', '.') }}đ</strong></div><div class="grand"><span>Tổng thanh toán</span><strong>{{ number_format($invoice->total, 0, ',', '.') }}đ</strong></div><div><span>Tiền khách đưa</span><strong>{{ number_format($invoice->cash_received, 0, ',', '.') }}đ</strong></div><div><span>Tiền thừa</span><strong>{{ number_format($invoice->change_amount, 0, ',', '.') }}đ</strong></div></div>
    </section>
</div>
@endsection
