import { addBookLink, el, esc, heading, icon, money, stat, statusBadge } from './ui.js';

export const overviewData = JSON.parse(document.body.dataset.staffOverview);

const number = new Intl.NumberFormat('vi-VN');
const dateTime = new Intl.DateTimeFormat('vi-VN', {
    dateStyle: 'short',
    timeStyle: 'short',
    timeZone: 'Asia/Ho_Chi_Minh',
});
const orderTime = value => dateTime.format(new Date(value.replace(' ', 'T') + 'Z'));

function orderRows(orders) {
    return orders.map(order => `
        <tr>
            <td><span class="text-mono main-text">${esc(order.order_code)}</span><div class="secondary-text">${esc(orderTime(order.ordered_at))}</div></td>
            <td class="main-text">${esc(order.name)}</td>
            <td>${money(order.total)}</td>
            <td>${statusBadge(order.status, overviewData.statusLabels)}</td>
        </tr>`).join('') || '<tr><td colspan="4"><div class="empty">Không có đơn cần xử lý.</div></td></tr>';
}

function recentOrders(orders) {
    return orders.map(order => `
        <div class="activity">
            <span class="activity-dot">${icon('orders')}</span>
            <div><p><span class="text-mono">${esc(order.order_code)}</span> · ${statusBadge(order.status, overviewData.statusLabels)}</p>
            <time>${esc(orderTime(order.ordered_at))}</time></div>
        </div>`).join('') || '<div class="empty">Chưa có đơn hàng.</div>';
}

export function overview() {
    const { bookCount, variantCount, pendingCount, shippingCount, workOrders, recentOrders: latest } = overviewData;

    heading('Tổng quan công việc', 'Theo dõi danh mục sách và tình trạng đơn hàng.', addBookLink());
    el('page-body').innerHTML = `
        <div class="stat-grid">
            ${stat('Đầu sách', number.format(bookCount), 'Đang kinh doanh', 'pink', 'books')}
            ${stat('Đơn chờ xác nhận', number.format(pendingCount), 'Đang chờ xử lý', 'amber', 'orders')}
            ${stat('Biến thể sách', number.format(variantCount), 'Đang kinh doanh', 'blue', 'layers')}
            ${stat('Đơn đang giao', number.format(shippingCount), 'Đang vận chuyển', 'green', 'truck')}
        </div>
        <div class="dashboard-grid">
            <section class="surface surface-pad">
                <div class="section-header">
                    <div><h2 class="section-title">Đơn hàng cần xử lý</h2><p class="section-desc">5 đơn mới nhất đang chờ xác nhận, đã xác nhận hoặc đã đóng gói</p></div>
                </div>
                <div class="table-scroll"><table class="data-table">
                    <thead><tr><th>Mã đơn</th><th>Khách hàng</th><th>Giá trị</th><th>Trạng thái</th></tr></thead>
                    <tbody>${orderRows(workOrders)}</tbody>
                </table></div>
            </section>
            <section class="surface surface-pad">
                <div class="section-header"><div><h2 class="section-title">Đơn hàng mới nhất</h2></div>${icon('clock')}</div>
                <div class="activity-list">${recentOrders(latest)}</div>
            </section>
        </div>`;
}
