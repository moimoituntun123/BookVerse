import { orders } from './demo-data.js';
import { el, esc, heading, icon, money } from './ui.js';

export function returnsView(){
 heading('Hủy / hoàn hàng','Tiếp nhận, kiểm tra và xử lý yêu cầu sau đặt hàng.',`<button class="btn" data-view="orders">${icon('orders')} Tất cả đơn hàng</button>`);
 const requests=orders.filter(o=>o.request);
 el('page-body').innerHTML=`<div class="info-banner">${icon('info')}<div>Hủy đơn trước khi giao sẽ giải phóng số lượng đã giữ. Với hoàn hàng, chỉ tăng tồn kho khi nhân viên xác nhận đã nhận lại hàng đạt yêu cầu. Việc duyệt yêu cầu không tự động hoàn tiền.</div></div>
 <section class="surface surface-pad"><div class="section-header"><div><h2 class="section-title">Yêu cầu đang chờ</h2><p class="section-desc">Có ${requests.length} trường hợp cần phản hồi</p></div></div><div class="table-scroll"><table class="data-table"><thead><tr><th>Mã đơn</th><th>Khách hàng</th><th>Loại yêu cầu</th><th>Lý do</th><th>Giá trị</th><th class="text-right">Thao tác</th></tr></thead><tbody>${requests.map(o=>`<tr><td class="main-text text-mono">${esc(o.id)}</td><td>${esc(o.customer)}</td><td>${o.request==='cancel'?'<span class="badge orange">Yêu cầu hủy</span>':'<span class="badge pink">Yêu cầu hoàn</span>'}</td><td>${esc(o.reason||'Không có lý do')}</td><td>${money(o.total)}</td><td><div class="inline-actions" style="justify-content:flex-end"><button class="btn sm ${o.request==='cancel'?'danger':'success'}" data-action="approve-request" data-id="${o.id}">${o.request==='cancel'?'Duyệt hủy':'Xác nhận nhận hàng hoàn'}</button><button class="btn sm" data-action="reject-request" data-id="${o.id}">Từ chối</button></div></td></tr>`).join('')||'<tr><td colspan="6"><div class="empty">Không có yêu cầu đang chờ.</div></td></tr>'}</tbody></table></div></section>`;
}
