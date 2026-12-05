import { showNotification } from '../shared-assets/notifications.js';

const page = document.querySelector('.pos-page');
const searchUrl = page.dataset.searchUrl;
const lines = new Map();
const money = value => `${new Intl.NumberFormat('vi-VN').format(Math.max(0, Number(value) || 0))}đ`;
const el = id => document.getElementById(id);
let scanner = null;
let cameras = [];
let lastScan = { code: '', at: 0 };

function message(text, error = true) {
    showNotification(text, error ? 'error' : 'success');
}
function totals() {
    const quantity = [...lines.values()].reduce((sum, item) => sum + item.quantity, 0);
    const subtotal = [...lines.values()].reduce((sum, item) => sum + item.price * item.quantity, 0);
    const discount = Math.min(subtotal, Math.max(0, Number(el('discount').value) || 0));
    const total = subtotal - discount;
    const cash = Math.max(0, Number(el('cash-received').value) || 0);
    el('total-quantity').textContent = quantity;
    el('subtotal').textContent = money(subtotal);
    el('total').textContent = money(total);
    el('change').textContent = money(Math.max(0, cash - total));
    el('pay-button').disabled = lines.size === 0 || cash < total;
    return { subtotal, discount, total };
}
function render() {
    const body = el('cart-lines');
    body.innerHTML = '';
    if (!lines.size) { body.innerHTML = '<tr><td colspan="5"><div class="empty"><b>Chưa có sách trong đơn</b><p>Quét hoặc nhập mã sách để bắt đầu.</p></div></td></tr>'; }
    lines.forEach(item => {
        const row = document.createElement('tr');
        row.innerHTML = `<td><div class="book-line"><img class="book-thumb" alt=""><div><div class="main-text"></div><div class="secondary-text"></div></div></div></td><td>${money(item.price)}</td><td><div class="quantity-control"><button type="button" data-minus="${item.variant_id}">−</button><input type="number" min="1" max="${item.stock}" value="${item.quantity}" data-quantity="${item.variant_id}"><button type="button" data-plus="${item.variant_id}">+</button></div></td><td class="text-right">${money(item.price * item.quantity)}</td><td><button class="btn sm danger" type="button" data-remove="${item.variant_id}">Xóa</button></td>`;
        row.querySelector('.book-thumb').src = item.image;
        row.querySelector('.main-text').textContent = item.name;
        row.querySelector('.secondary-text').textContent = `${item.code} · Còn ${item.stock}`;
        body.append(row);
    });
    el('line-inputs').innerHTML = [...lines.values()].map((item, index) => `<input type="hidden" name="lines[${index}][variant_id]" value="${item.variant_id}"><input type="hidden" name="lines[${index}][quantity]" value="${item.quantity}">`).join('');
    totals();
}
async function addCode(code) {
    code = String(code || '').trim(); if (!code) return;
    try {
        const response = await fetch(`${searchUrl}?code=${encodeURIComponent(code)}`, { headers: { Accept: 'application/json' } });
        const data = await response.json();
        if (!response.ok) throw new Error(data.message || 'Không tìm thấy sách.');
        const current = lines.get(data.variant_id);
        if (data.stock < 1) throw new Error('Sách này đã hết tồn kho.');
        if (current) { if (current.quantity >= data.stock) throw new Error('Số lượng trong đơn đã đạt tồn kho.'); current.quantity += 1; }
        else lines.set(data.variant_id, { ...data, quantity: 1 });
        render(); message(`Đã thêm: ${data.name}`, false); el('book-code').value = ''; el('book-code').focus();
    } catch (error) { message(error.message); }
}
async function startCamera(cameraId = null) {
    if (!window.Html5Qrcode) return message('Không tải được mô-đun camera. Vui lòng nhập mã thủ công.');
    try {
        cameras = await Html5Qrcode.getCameras(); if (!cameras.length) throw new Error('Thiết bị không có camera.');
        el('camera-select').replaceChildren(...cameras.map((camera, i) => new Option(camera.label || `Camera ${i + 1}`, camera.id)));
        el('camera-panel').hidden = false;
        scanner = new Html5Qrcode('reader'); await scanner.start(cameraId || cameras[0].id, { fps: 10, qrbox: { width: 250, height: 150 } }, code => {
            const now = Date.now(); if (lastScan.code === code && now - lastScan.at < 1500) return; lastScan = { code, at: now }; addCode(code);
        }, () => {});
        el('camera-panel').hidden = false; el('toggle-camera').textContent = 'Camera đang bật'; el('camera-status').textContent = 'Đưa mã sách vào khung hình. Mã trùng trong thời gian ngắn sẽ được bỏ qua.';
    } catch (error) { el('camera-panel').hidden = false; message(`Không thể truy cập camera: ${error.message || 'hãy kiểm tra quyền trình duyệt.'}`); }
}
async function stopCamera() { if (scanner) { await scanner.stop().catch(() => {}); scanner.clear(); scanner = null; } el('toggle-camera').textContent = 'Bật camera'; el('camera-panel').hidden = true; }
el('add-book').addEventListener('click', () => addCode(el('book-code').value));
el('book-code').addEventListener('keydown', event => { if (event.key === 'Enter') { event.preventDefault(); addCode(event.target.value); } });
el('toggle-camera').addEventListener('click', () => scanner ? stopCamera() : startCamera());
el('stop-camera').addEventListener('click', stopCamera);
el('camera-select').addEventListener('change', async event => { const code = event.target.value; await stopCamera(); await startCamera(code); });
document.addEventListener('click', event => { const id = Number(event.target.dataset.plus || event.target.dataset.minus || event.target.dataset.remove); if (!id) return; const item = lines.get(id); if (event.target.dataset.plus && item.quantity < item.stock) item.quantity += 1; if (event.target.dataset.minus) item.quantity -= 1; if (event.target.dataset.remove || item.quantity < 1) lines.delete(id); render(); });
document.addEventListener('input', event => { if (event.target.matches('[data-quantity]')) { const item = lines.get(Number(event.target.dataset.quantity)); item.quantity = Math.min(item.stock, Math.max(1, Number(event.target.value) || 1)); render(); } if (event.target.id === 'discount' || event.target.id === 'cash-received') totals(); });
el('payment-form').addEventListener('submit', event => { const { discount, total } = totals(); const cash = Number(el('cash-received').value) || 0; if (!lines.size || cash < total) { event.preventDefault(); message('Vui lòng kiểm tra sản phẩm và số tiền khách đưa.'); return; } el('discount-value').value = discount; el('cash-received-value').value = cash; el('pay-button').disabled = true; el('pay-button').textContent = 'Đang xử lý...'; });
window.addEventListener('beforeunload', () => { if (scanner) scanner.stop().catch(() => {}); });
render();
