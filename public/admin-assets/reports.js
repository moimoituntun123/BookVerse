import { button, esc, header } from './ui.js';
import { bestBooks, chartToggle, lineChart, orderMetrics, ordersSummary, orderTotal } from './overview.js';

function percentage(count) {
    return (orderTotal ? count / orderTotal : 0).toLocaleString('vi-VN', { style: 'percent', maximumFractionDigits: 1 });
}

function reportsPage(){return header('Báo cáo tổng hợp','Theo dõi doanh thu và tổng hợp trạng thái đơn hàng.',button('Xuất Excel','export-report',true,'download'))+`<div class="report-details"><div class="detail-tile"><small>Doanh thu tháng này</small><b>${orderMetrics.monthRevenue.toLocaleString("vi-VN")} ₫</b></div><div class="detail-tile"><small>Đơn hoàn thành</small><b>${Number(orderMetrics.statusCounts.completed ?? 0).toLocaleString("vi-VN")} đơn</b></div><div class="detail-tile"><small>Tỷ lệ hủy / hoàn</small><b>${percentage(ordersSummary.filter(order => ["canceled", "returned"].includes(order.status)).reduce((sum, order) => sum + order.value, 0))}</b></div></div><div class="report-grid"><section class="card pad"><div class="panel-head"><div><h2 class="panel-title">Xu hướng doanh thu</h2><p class="panel-desc">Thay đổi khoảng thời gian để so sánh</p></div>${chartToggle()}</div>${lineChart()}</section><section class="card pad"><div class="panel-head"><div><h2 class="panel-title">Đầu sách bán chạy</h2><p class="panel-desc">Xếp hạng mẫu theo số lượng bán</p></div></div><div class="best-list">${bestBooks.map((b,i)=>`<div class="best-row"><div class="best-rank">${i+1}</div><div class="best-info"><div class="best-title">${esc(b.title)}</div><div class="best-bar"><span style="width:${Math.round(b.units/bestBooks[0].units*100)}%"></span></div></div><div class="best-amount">${b.units} cuốn</div></div>`).join('')}</div><div class="callout">Danh sách sách bán chạy dùng số liệu minh họa.</div></section></div><section class="card pad"><div class="panel-head"><div><h2 class="panel-title">Tổng hợp trạng thái đơn hàng</h2><p class="panel-desc">Phục vụ phân tích hiệu quả vận hành</p></div></div><div class="table-wrap"><table class="tbl"><thead><tr><th>Trạng thái</th><th>Số đơn</th><th>Tỷ trọng</th></tr></thead><tbody>${ordersSummary.map(x=>`<tr><td><span style="display:inline-block;width:8px;height:8px;border-radius:50%;background:${x.color};margin-right:8px"></span>${esc(x.label)}</td><td class="strong">${x.value}</td><td>${percentage(x.value)}</td></tr>`).join('')}</tbody></table></div></section>`;}
function exportReport() {
    const { reportExportUrl } = JSON.parse(document.body.dataset.dashboard);
    window.location.assign(reportExportUrl);
}

export { reportsPage, exportReport };
