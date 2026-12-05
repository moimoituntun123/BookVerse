import { $, badge, button, closeModal, esc, header, modal, toast } from './ui.js';

const { users, currentAdmin, storeUrl } = JSON.parse(document.body.dataset.dashboard);
let userSearch = '', userRole = '', userStatus = '';

const roleLabels = {
    KHACH_HANG: 'Khách hàng',
    NHAN_VIEN: 'Nhân viên',
    QUAN_TRI_VIEN: 'Quản trị viên',
};
const permissionRoles = Object.keys(roleLabels);
const listedRoles = permissionRoles.filter(role => role !== 'QUAN_TRI_VIEN');
const roleValues = { KHACH_HANG: 1, NHAN_VIEN: 2, QUAN_TRI_VIEN: 3 };

function userFiltered() {
    const search = userSearch.toLowerCase();

    return users.filter(user => {
        const searchable = `${user.id} ${user.name} ${user.email} ${user.phone ?? ''}`.toLowerCase();
        return listedRoles.includes(user.role)
            && (!userRole || user.role === userRole)
            && (!userStatus || user.status === userStatus)
            && searchable.includes(search);
    });
}

function usersPage() {
    const filtered = userFiltered();
    return header(
        'Quản lý người dùng',
        'Tìm kiếm và quản lý tài khoản khách hàng, nhân viên.',
        button('Thêm người dùng', 'add-user', true, 'plus'),
    ) + `
        <section class="card table-card">
            <div class="table-top">
                <div class="section-actions">
                    <div class="filter-set">
                        <input class="field search-field" id="user-search" placeholder="Tìm mã, tên, email..." value="${esc(userSearch)}" aria-label="Tìm người dùng">
                        <select class="select" id="user-role" aria-label="Lọc vai trò">
                            <option value="">Tất cả vai trò</option>
                            ${listedRoles.map(role => `<option value="${role}" ${userRole === role ? 'selected' : ''}>${roleLabels[role]}</option>`).join('')}
                        </select>
                        <select class="select" id="user-status" aria-label="Lọc trạng thái">
                            <option value="">Tất cả trạng thái</option>
                            <option value="active" ${userStatus === 'active' ? 'selected' : ''}>Hoạt động</option>
                            <option value="locked" ${userStatus === 'locked' ? 'selected' : ''}>Đã khóa</option>
                        </select>
                    </div>
                    <span class="table-count" id="user-count">${filtered.length} tài khoản</span>
                </div>
            </div>
            <div class="table-wrap">
                <table class="tbl">
                    <thead><tr><th>Người dùng</th><th>Mã</th><th>Vai trò</th><th>Điện thoại</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
                    <tbody id="user-rows">${userRows(filtered)}</tbody>
                </table>
            </div>
        </section>`;
}

function userRows(accounts) {
    if (!accounts.length) {
        return '<tr><td colspan="6" class="empty">Không tìm thấy tài khoản phù hợp.</td></tr>';
    }

    return accounts.map(user => {
        const active = user.status === 'active';
        const initials = user.name.trim().split(/\s+/).slice(-2).map(part => part[0]).join('');
        return `
            <tr>
                <td>
                    <div class="user-line">
                        <div class="user-avatar">${esc(initials)}</div>
                        <div><div class="strong">${esc(user.name)}</div><div class="small">${esc(user.email)}</div></div>
                    </div>
                </td>
                <td class="mono">${esc(user.id)}</td>
                <td>${esc(roleLabels[user.role] ?? '—')}</td>
                <td>${esc(user.phone || '—')}</td>
                <td>${active ? badge('Hoạt động', 'green') : badge('Đã khóa', 'red')}</td>
                <td>
                    <div class="inline-actions">
                        <button class="btn-link" data-action="edit-user" data-id="${esc(user.id)}">Sửa</button>
                        <button class="btn-link ${active ? 'danger' : ''}" data-action="toggle-user" data-id="${esc(user.id)}" ${user.id === currentAdmin ? 'disabled title="Không thể khóa tài khoản quản trị đang sử dụng"' : ''}>
                            ${active ? 'Khóa' : 'Mở khóa'}
                        </button>
                    </div>
                </td>
            </tr>`;
    }).join('');
}

function resetUserFilters() {
    userSearch = '';
    userRole = '';
    userStatus = '';
}

function syncUserFilters() {
    userSearch = $('#user-search').value.trim();
    userRole = $('#user-role').value;
    userStatus = $('#user-status').value;

    const filtered = userFiltered();
    $('#user-rows').innerHTML = userRows(filtered);
    $('#user-count').textContent = filtered.length + ' tài khoản';
}

async function saveUser(url, method, payload, onSaved) {
    const dialog = $('#dialog-form');
    const submitButton = dialog.querySelector('button[type="submit"]');
    if (submitButton.disabled) return;

    submitButton.disabled = true;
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

        if (!response.ok) {
            const error = await response.json();
            toast(Object.values(error.errors ?? {}).flat()[0] ?? error.message ?? 'Không thể lưu tài khoản.', 'error');
            return;
        }

        const { data: saved } = await response.json();
        const index = users.findIndex(user => user.id === saved.id);
        if (index === -1) {
            users.unshift(saved);
        } else {
            users[index] = saved;
        }
        if ($('#dialog-form') === dialog) {
            closeModal();
        }
        onSaved();
        toast('Đã lưu tài khoản.', 'success');
    } catch {
        toast('Không thể lưu tài khoản. Vui lòng thử lại.', 'error');
    } finally {
        submitButton.disabled = false;
    }
}

function userDialog(id, onSaved) {
    const existing = users.find(user => user.id === id);
    const user = existing ?? { name: '', email: '', phone: '', role: 'KHACH_HANG', status: 'active' };
    const editingSelf = id === currentAdmin;
    const field = (label, name, type, value, attributes) => `
        <div class="form-group">
            <label class="form-label" for="user-${name}">${label}</label>
            <input id="user-${name}" class="form-control" name="${name}" type="${type}" value="${esc(value)}" ${attributes}>
        </div>`;
    const accessFields = editingSelf ? '' : `
        <div class="form-group">
            <label class="form-label" for="user-role-input">Vai trò</label>
            <select class="form-control" id="user-role-input" name="role">
                ${permissionRoles.map(role => `<option value="${roleValues[role]}" ${user.role === role ? 'selected' : ''}>${roleLabels[role]}</option>`).join('')}
            </select>
        </div>
        <div class="form-group">
            <label class="form-label" for="user-status-input">Trạng thái</label>
            <select class="form-control" id="user-status-input" name="account_status">
                <option value="1" ${user.status === 'active' ? 'selected' : ''}>Hoạt động</option>
                <option value="0" ${user.status === 'locked' ? 'selected' : ''}>Đã khóa</option>
            </select>
        </div>`;

    modal(existing ? 'Chỉnh sửa tài khoản' : 'Thêm người dùng', 'Quản lý thông tin tài khoản BookVerse', `
        <div class="form-grid">
            ${field('Họ và tên', 'name', 'text', user.name, 'required minlength="2" maxlength="100"')}
            ${field('Email', 'email', 'email', user.email, 'required maxlength="100"')}
            ${field('Số điện thoại', 'phone_number', 'tel', user.phone, 'maxlength="20"')}
            ${existing ? '' : field('Mật khẩu ban đầu', 'password', 'password', '', 'required minlength="8" maxlength="72" autocomplete="new-password"')}
            ${accessFields}
        </div>`, form => saveUser(existing?.updateUrl ?? storeUrl, existing ? 'PATCH' : 'POST', Object.fromEntries(form), onSaved));
}

function toggleUser(id, onSaved) {
    const user = users.find(account => account.id === id);
    if (!user || id === currentAdmin) return;

    const active = user.status === 'active';
    const action = active ? 'Khóa' : 'Mở khóa';
    modal(action + ' tài khoản', 'Xác nhận thay đổi trạng thái', `
        <p>${action} tài khoản ${esc(user.name)} (${esc(user.id)})?</p>`,
    () => saveUser(user.statusUrl, 'PATCH', { account_status: !active }, onSaved), action);
}

export { users, roleLabels, permissionRoles, usersPage, userDialog, toggleUser, resetUserFilters, syncUserFilters };
