import { $, badge, button, closeModal, esc, header, modal, money, toast } from './ui.js';
function dateVi(value) {
    return value ? value.split('-').reverse().join('/') : '—';
}
let voucherSearch = '', voucherStatus = '';

const { vouchers: initialVouchers, voucherStoreUrl, voucherDate } = JSON.parse(document.body.dataset.dashboard);
const vouchers = initialVouchers.map(voucherFromServer);

function voucherFromServer(voucher) {
    return {
        id: voucher.voucher_code,
        code: voucher.voucher_code,
        name: voucher.voucher_name,
        description: voucher.description ?? '',
        type: voucher.voucher_type,
        value: Number(voucher.discount_value),
        min: Number(voucher.minimum_order_amount),
        max: voucher.maximum_discount,
        limit: voucher.quantity === null ? null : Number(voucher.quantity),
        requiresClaim: Boolean(Number(voucher.requires_claim)),
        start: voucher.start_date,
        end: voucher.end_date,
        enabled: Boolean(Number(voucher.status)),
    };
}

function getStatusVoucher(voucher) {
    if ((!voucher.requiresClaim && voucher.limit === 0) || (voucher.end && voucher.end < voucherDate)) return 'expired';
    if (!voucher.enabled) return 'paused';
    return voucher.start && voucher.start > voucherDate ? 'upcoming' : 'active';
}

const statusVoucherUI=s=>({active:badge('Đang áp dụng','green'),paused:badge('Tạm dừng','red'),expired:badge('Đã kết thúc','amber'),upcoming:badge('Sắp diễn ra','blue')})[s];

function voucherFiltered(){return vouchers.filter(v=>(!voucherSearch||(`${v.code} ${v.name}`).toLowerCase().includes(voucherSearch.toLowerCase()))&&(!voucherStatus||getStatusVoucher(v)===voucherStatus))}
function vouchersPage(){const arr=voucherFiltered();return header('Quản lý voucher','Thiết lập mã giảm giá, điều kiện áp dụng, số lượt sử dụng và thời hạn.',button('Tạo voucher mới','add-voucher',true,'plus'))+`<section class="card table-card"><div class="table-top"><div class="section-actions"><div class="filter-set"><input class="field search-field" placeholder="Tìm mã giảm giá..." id="voucher-search" value="${esc(voucherSearch)}"><select id="voucher-status" class="select" aria-label="Lọc trạng thái voucher"><option value="">Tất cả trạng thái</option><option value="active" ${voucherStatus==='active'?'selected':''}>Đang áp dụng</option><option value="upcoming" ${voucherStatus==='upcoming'?'selected':''}>Sắp diễn ra</option><option value="paused" ${voucherStatus==='paused'?'selected':''}>Tạm dừng</option><option value="expired" ${voucherStatus==='expired'?'selected':''}>Đã kết thúc</option></select></div><span class="table-count" id="voucher-count">${arr.length} voucher</span></div></div><div class="table-wrap"><table class="tbl"><thead><tr><th>Mã và tên ưu đãi</th><th>Mô tả</th><th>Mức giảm</th><th>Điều kiện</th><th>Số lượng còn lại</th><th>Thời hạn</th><th>Trạng thái</th><th>Thao tác</th></tr></thead><tbody id="voucher-rows">${voucherRows(arr)}</tbody></table></div></section>`;}
function voucherRows(arr){return arr.length?arr.map(v=>`<tr><td><div class="voucher-code">${esc(v.code)}</div><div class="voucher-meta">${esc(v.name)}</div></td><td class="voucher-description">${esc(v.description || '—')}</td><td class="strong">${v.type === 'fixed' ? money(v.value) : v.value + '%' + (v.type === 'shipping' ? ' phí giao hàng' : '')}</td><td><div>Từ ${money(v.min)}</div><div class="small">${v.max === null ? 'Không giới hạn mức giảm' : 'Tối đa ' + money(v.max)}</div></td><td>${v.limit ?? 'Không giới hạn'}<div class="small">${v.requiresClaim ? (v.limit === 0 ? 'Hết lượt nhận' : 'Lượt nhận') : 'Lượt sử dụng'}</div></td><td><div>${dateVi(v.start)}</div><div class="small">đến ${dateVi(v.end)}</div></td><td>${statusVoucherUI(getStatusVoucher(v))}</td><td><div class="inline-actions">${voucherActions(v)}</div></td></tr>`).join(''):`<tr><td colspan="8" class="empty">Không tìm thấy voucher phù hợp.</td></tr>`;}

function voucherActions(voucher) {
    const id = esc(voucher.id);
    if (getStatusVoucher(voucher) === 'expired') {
        return `<button class="btn-link" data-action="restore-voucher" data-id="${id}">Khôi phục</button>`;
    }

    return `<button class="btn-link" data-action="edit-voucher" data-id="${id}">Sửa</button>
        <button class="btn-link ${voucher.enabled ? 'danger' : ''}" data-action="toggle-voucher" data-id="${id}">${voucher.enabled ? 'Tạm dừng' : 'Bật lại'}</button>`;
}

function restoreVoucher(id, onSaved) {
    const voucher = vouchers.find(item => item.id === id);
    if (!voucher || getStatusVoucher(voucher) !== 'expired') return;

    const expired = voucher.end && voucher.end < voucherDate;
    const depleted = !voucher.requiresClaim && voucher.limit === 0;
    const earliestEnd = voucher.start && voucher.start > voucherDate ? voucher.start : voucherDate;
    const fields = `<div class="form-grid">
        ${expired ? `<div class="form-group"><label for="restore-end" class="form-label">Ngày kết thúc mới</label>
            <input id="restore-end" class="form-control" name="end_date" type="date" min="${esc(earliestEnd)}" required></div>` : ''}
        ${depleted ? `<div class="form-group"><label for="restore-quantity" class="form-label">Số lượt sử dụng mới</label>
            <input id="restore-quantity" class="form-control" name="quantity" type="number" min="1" max="4294967295" step="1" required></div>` : ''}
    </div>`;

    modal('Khôi phục voucher ' + voucher.code, 'Cập nhật điều kiện để bật lại mã.', fields, form => {
        saveVoucher(voucherStoreUrl + '/' + encodeURIComponent(id) + '/restore', 'PATCH', Object.fromEntries(form), onSaved);
    }, 'Khôi phục');
}

function voucherDialog(id, onSaved){const existing=vouchers.find(v=>v.id===id),v=existing||{code:'',name:'',type:'percent',value:10,min:0,max:null,limit:100,start:voucherDate,end:'',enabled:true};const inp=(name,label,type,value,attrs='')=>`<div class="form-group"><label for="v-${name}" class="form-label">${label}</label><input class="form-control" id="v-${name}" name="${name}" type="${type}" value="${esc(value)}" ${attrs}></div>`;
const html=`<div class="form-grid">${inp('code','Mã voucher','text',v.code,existing ? 'readonly' : 'required maxlength="30"')}${inp('name','Tên chương trình','text',v.name,'required maxlength="150"')}<div class="form-group voucher-description-field"><label class="form-label" for="v-description">Mô tả voucher</label><textarea class="form-control" id="v-description" name="description" maxlength="1000" rows="3">${esc(v.description ?? '')}</textarea></div><div class="form-group"><label class="form-label">Loại giảm giá</label><select class="form-control" name="type"><option value="percent" ${v.type==='percent'?'selected':''}>Giảm theo phần trăm</option><option value="fixed" ${v.type==='fixed'?'selected':''}>Giảm tiền cố định</option><option value="shipping" ${v.type === 'shipping' ? 'selected' : ''}>Giảm phí vận chuyển (%)</option></select></div>${inp('value','Giá trị giảm (%, hoặc đồng)','number',v.value,'required min="0.01" step="0.01"')}${inp('min','Giá trị đơn tối thiểu (đ)','number',v.min,'required min="0" step="0.01"')}${inp('max','Mức giảm tối đa (đ)','number',v.max,'min="0" step="0.01"')}${inp('limit','Lượt nhận hoặc lượt sử dụng còn lại','number',v.limit,'min="0" max="4294967295" step="1"')}${inp('start','Ngày bắt đầu','date',v.start)}${inp('end','Ngày kết thúc','date',v.end)}<div class="form-group"><label class="form-label">Trạng thái</label><select class="form-control" name="enabled"><option value="true" ${v.enabled?'selected':''}>Bật voucher</option><option value="false" ${!v.enabled?'selected':''}>Tạm dừng</option></select></div></div>`;
    const rules = `<div class="form-grid">
        <div class="form-group">
            <label class="form-label" for="v-requires-claim">Cách sử dụng</label>
            <select class="form-control" id="v-requires-claim" name="requires_claim">
                <option value="true" ${v.requiresClaim !== false ? 'selected' : ''}>Phải nhận trước</option>
                <option value="false" ${v.requiresClaim === false ? 'selected' : ''}>Công khai</option>
            </select>
        </div>
        <p>Mỗi tài khoản chỉ được dùng mã một lần.</p>
    </div>`;
    modal(existing ? 'Chỉnh sửa voucher' : 'Tạo voucher mới', 'Mã phải nhận trừ suất khi khách nhận. Mã công khai trừ lượt khi tạo đơn.', html + rules, form => {
        const fields = Object.fromEntries(form);
        const payload = {
            voucher_name: fields.name,
            description: fields.description.trim() || null,
            voucher_type: fields.type,
            discount_value: fields.value,
            minimum_order_amount: fields.min,
            maximum_discount: fields.max || null,
            requires_claim: fields.requires_claim === 'true',
            start_date: fields.start || null,
            end_date: fields.end || null,
            status: fields.enabled === 'true',
        };
        const url = existing ? voucherStoreUrl + '/' + encodeURIComponent(id) : voucherStoreUrl;
        const quantity = fields.limit === '' ? null : Number(fields.limit);
        if (!existing || quantity !== existing.limit) payload.quantity = quantity;
        if (!existing) payload.voucher_code = fields.code.trim().toUpperCase();

        saveVoucher(url, existing ? 'PATCH' : 'POST', payload, onSaved);
    });
}

function toggleVoucher(id, onSaved) {
    const voucher = vouchers.find(item => item.id === id);
    if (!voucher || getStatusVoucher(voucher) === 'expired') return;

    const action = voucher.enabled ? 'Tạm dừng' : 'Bật lại';
    modal(action + ' voucher', 'Xác nhận thay đổi trạng thái', `<p>${action} mã ${esc(voucher.code)}?</p>`, () => {
        saveVoucher(voucherStoreUrl + '/' + encodeURIComponent(id) + '/status', 'PATCH', { status: !voucher.enabled }, onSaved);
    }, action);
}

async function saveVoucher(url, method, payload, onSaved) {
    const dialog = $('#dialog-form');
    const submit = dialog.querySelector('button[type="submit"]');
    if (submit.disabled) return;

    submit.disabled = true;
    try {
        const response = await fetch(url, {
            method,
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').content,
            },
            body: JSON.stringify(payload),
        });
        if (response.redirected || response.status === 419) {
            toast('Phiên đăng nhập đã hết hạn. Vui lòng tải lại trang.', 'warning');
            return;
        }

        const data = await response.json();
        if (!response.ok) {
            toast(Object.values(data.errors ?? {}).flat()[0] ?? data.message ?? 'Không thể lưu voucher.', 'error');
            return;
        }

        const voucher = voucherFromServer(data);
        const index = vouchers.findIndex(item => item.id === voucher.id);
        if (index === -1) {
            vouchers.unshift(voucher);
        } else {
            vouchers[index] = voucher;
        }
        if ($('#dialog-form') === dialog) closeModal();
        onSaved();
        toast('Đã lưu voucher.', 'success');
    } catch {
        toast('Không thể lưu voucher. Vui lòng thử lại.', 'error');
    } finally {
        submit.disabled = false;
    }
}

function resetVoucherFilters() {
    voucherSearch = '';
    voucherStatus = '';
}
function syncVoucherFilters() {
    voucherSearch = $('#voucher-search').value;
    voucherStatus = $('#voucher-status').value;
    const filtered = voucherFiltered();
    $('#voucher-rows').innerHTML = voucherRows(filtered);
    $('#voucher-count').textContent = filtered.length + ' voucher';
}
export { vouchers, getStatusVoucher, vouchersPage, voucherDialog, toggleVoucher, restoreVoucher, resetVoucherFilters, syncVoucherFilters };
