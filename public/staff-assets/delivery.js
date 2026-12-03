import { slips } from './demo-data.js';
import { el, esc, heading, icon } from './ui.js';

export function delivery(){
 heading('Phiếu giao hàng','Quản lý các phiếu đã lập và thông tin đơn vị vận chuyển.',`<button class="btn primary" data-view="orders">${icon('plus')} Xử lý đơn cần giao</button>`);
 el('page-body').innerHTML=`<section class="surface surface-pad"><div class="section-header"><div><h2 class="section-title">Danh sách phiếu giao</h2><p class="section-desc">Phiếu tạo sau khi đơn hàng được đóng gói</p></div></div><div class="table-scroll"><table class="data-table"><thead><tr><th>Số phiếu</th><th>Mã đơn</th><th>Ngày lập</th><th>Đơn vị vận chuyển</th><th>Mã vận đơn</th><th class="text-right">Thao tác</th></tr></thead><tbody>${slips.map(s=>`<tr><td class="main-text text-mono">${esc(s.id)}</td><td class="text-mono">${esc(s.orderId)}</td><td>${esc(s.date)}</td><td>${esc(s.carrier)}</td><td class="text-mono">${esc(s.tracking || '—')}</td><td class="text-right"><button class="btn sm" data-action="view-slip" data-id="${s.id}">${icon('eye')} Xem phiếu</button></td></tr>`).join('')||'<tr><td colspan="6"><div class="empty">Chưa có phiếu giao hàng.</div></td></tr>'}</tbody></table></div></section>`;
}
