import { badge, button, compact, esc, header, icon, stat } from './ui.js';
import { users, roleLabels } from './users.js';
import { vouchers, getStatusVoucher } from './vouchers.js';

const { orderMetrics } = JSON.parse(document.body.dataset.dashboard);
const statusColors = {
    pending: '#e3a54e',
    confirmed: '#6e98d9',
    packed: '#8e79cf',
    shipping: '#d9608f',
    completed: '#4b9f79',
    canceled: '#c9535b',
    returned: '#887c96',
};
const ordersSummary = Object.entries(orderMetrics.statusCounts).map(([status, count]) => {
    const label = Object.hasOwn(orderMetrics.statusLabels, status) ? orderMetrics.statusLabels[status] : status;
    const color = Object.hasOwn(statusColors, status) ? statusColors[status] : '#a39bab';
    return { status, label, color, value: Number(count) };
});
const orderTotal = ordersSummary.reduce((sum, order) => sum + order.value, 0);
const bestBooks=[{title:'Nhà giả kim',units:95},{title:'Thói quen nguyên tử',units:78},{title:'Cây cam ngọt của tôi',units:64},{title:'Đắc nhân tâm',units:51}];

const baseStats=()=>[
 stat('Tài khoản người dùng',compact(users.length),'<span class="trend">●</span> Đang quản lý', 'users','pink'),
 stat('Nhân viên',compact(users.filter(u=>u.role==='NHAN_VIEN').length),'Tài khoản nhân viên', 'shield','blue'),
 stat('Voucher đang áp dụng',compact(vouchers.filter(v=>getStatusVoucher(v)==='active').length),'Trong thời hạn sử dụng','ticket','amber'),
 stat('Doanh thu tháng này', compact(orderMetrics.monthRevenue) + ' ₫', 'Tổng tiền đơn hoàn thành trong tháng', 'chart', 'green')
].join('');
function lineChart(selectedPeriod = period) {
    const buckets = orderMetrics.revenue[selectedPeriod];
    const width = 710, height = 240, left = 62, right = 30, top = 18, bottom = 43;
    const plotHeight = height - top - bottom;
    const maxValue = Math.max(1000, ...buckets.flatMap(({ total, books }) => [total, books]));
    const unit = maxValue >= 1000000 ? 1000000 : 1000;
    const unitLabel = unit === 1000000 ? 'triệu đồng' : 'nghìn đồng';
    const max = Math.ceil(maxValue / unit) * unit;
    const x = index => left + index * (width - left - right) / (buckets.length - 1);
    const y = value => top + plotHeight * (1 - value / max);
    const grid = [0, .25, .5, .75, 1].map(fraction => {
        const value = max * fraction;
        return `<line x1="${left}" x2="${width - right}" y1="${y(value)}" y2="${y(value)}" stroke="#ece8ee"/><text x="${left - 8}" y="${y(value) + 4}" text-anchor="end" font-size="11" fill="#756c79">${compact(value / unit)}</text>`;
    }).join('');
    const series = [
        ['total', 'Tổng doanh thu', '#db3b76', 'none'],
        ['books', 'Doanh thu bán sách', '#4269ad', '5 5'],
    ];
    const lines = series.map(([key, , color, dash]) => {
        const points = buckets.map((bucket, index) => `${x(index)},${y(bucket[key])}`).join(' ');
        return `<polyline points="${points}" stroke="${color}" stroke-width="3" stroke-dasharray="${dash}" fill="none"/>`;
    }).join('');
    const labels = buckets.map((bucket, index) => `
        <text x="${x(index)}" y="${height - 16}" text-anchor="middle" font-size="10" fill="#756c79">${esc(bucket.label)}</text>
        <circle cx="${x(index)}" cy="${y(bucket.total)}" r="4" fill="#db3b76"><title>${esc(bucket.label)} · Tổng doanh thu ${compact(bucket.total)} ₫ · Doanh thu bán sách ${compact(bucket.books)} ₫</title></circle>
        <circle cx="${x(index)}" cy="${y(bucket.books)}" r="2.5" fill="#4269ad" pointer-events="none"/>
    `).join('');
    return `<div class="chart-wrap"><svg class="chart-svg" viewBox="0 0 ${width} ${height}" role="img" aria-label="Biểu đồ tổng doanh thu và doanh thu bán sách">${grid}${lines}${labels}</svg></div>
        <div class="chart-legend">${series.map(([, label, color]) => `<span><i class="legend-dot" style="background:${color}"></i>${label}</span>`).join('')}<span style="margin-left:auto">Đơn vị ${unitLabel}</span></div>`;
}
function chartToggle(){return `<div class="pill-switch" aria-label="Khoảng thời gian"><button data-period="week" class="${period==='week'?'active':''}">7 ngày</button><button data-period="month" class="${period==='month'?'active':''}">30 ngày</button><button data-period="year" class="${period==='year'?'active':''}">12 tháng</button></div>`;}
function donut() {
    if (orderTotal === 0) return '<p class="panel-desc">Chưa có đơn hàng.</p>';

    let offset = 0;
    const pieces = ordersSummary.map(({ color, value }) => {
        const start = offset;
        offset += 100 * value / orderTotal;
        return `${color} ${start}% ${offset}%`;
    }).join(',');
    return `<div class="donut-wrap"><div class="donut" style="border-radius:50%;background:conic-gradient(${pieces})"><div class="donut-hole">
        <div class="donut-total">${compact(orderTotal)}</div><div class="donut-label">Đơn hàng</div>
        </div></div><div class="donut-legend">${ordersSummary.map(({ color, label, value }) => `<div class="donut-line"><span><i style="background:${color}"></i>${esc(label)}</span><strong>${compact(value)}</strong></div>`).join('')}</div></div>`;
}
function overview(){return header('Bảng điều khiển','Theo dõi doanh thu và tình trạng đơn hàng của BookVerse.',button('Xuất báo cáo','export-report',false,'download'))+`<div class="stat-grid">${baseStats()}</div><div class="overview-grid"><section class="card pad"><div class="panel-head"><div><h2 class="panel-title">Doanh thu</h2><p class="panel-desc">Đơn hoàn thành theo ngày đặt. Tiền sách tính trước giảm giá và phí giao hàng.</p></div>${chartToggle()}</div>${lineChart()}</section><section class="card pad"><div class="panel-head"><div><h2 class="panel-title">Tình trạng đơn hàng</h2><p class="panel-desc">Tổng hợp các trạng thái xử lý</p></div><button class="link" data-view="reports">Chi tiết ${icon('chevron')}</button></div>${donut()}</section></div><div class="bottom-grid"><section class="card pad"><div class="panel-head"><div><h2 class="panel-title">Tài khoản gần đây</h2><p class="panel-desc">Các tài khoản có mã mới nhất</p></div><button data-view="users" class="link">Xem tất cả ${icon('chevron')}</button></div><div class="table-wrap"><table class="tbl"><thead><tr><th>Họ tên</th><th>Vai trò</th><th>Điện thoại</th><th>Trạng thái</th></tr></thead><tbody>${users.slice(0,5).map(u=>`<tr><td><div class="strong">${esc(u.name)}</div><div class="small">${esc(u.email)}</div></td><td>${esc(roleLabels[u.role])}</td><td>${esc(u.phone || '—')}</td><td>${u.status==='active'?badge('Hoạt động','green'):badge('Đã khóa','red')}</td></tr>`).join('')}</tbody></table></div></section><section class="card pad"><div class="panel-head"><div><h2 class="panel-title">Truy cập nhanh</h2><p class="panel-desc">Những công việc quản trị thường dùng</p></div></div><div class="quick-grid"><button class="quick-action" data-action="add-user"><span class="quick-icon">${icon('users')}</span><span><strong>Thêm người dùng</strong><small>Cấp tài khoản mới</small></span></button><button class="quick-action" data-view="roles"><span class="quick-icon">${icon('shield')}</span><span><strong>Phân quyền</strong><small>Điều chỉnh quyền hạn</small></span></button><button class="quick-action" data-action="add-voucher"><span class="quick-icon">${icon('ticket')}</span><span><strong>Tạo voucher</strong><small>Thiết lập ưu đãi</small></span></button><button class="quick-action" data-view="reports"><span class="quick-icon">${icon('chart')}</span><span><strong>Xem báo cáo</strong><small>Thống kê tổng hợp</small></span></button></div><div class="callout"><strong>Lưu ý phân quyền:</strong> Vai trò quản trị được quản lý riêng; quyền của nhân viên kho và nhân viên xử lý đơn cần kiểm tra tại máy chủ.</div></section></div>`;}

let period = "month";
function setPeriod(value) { period = value; }
export { overview, setPeriod, chartToggle, lineChart, ordersSummary, orderTotal, orderMetrics, bestBooks };
