import { $, button, esc, header, icon, toast } from './ui.js';
import { permissionRoles, roleLabels, users } from './users.js';

const { permissions, permissionsUrl } = JSON.parse(document.body.dataset.dashboard);
const roleCards = [
    { name: 'KHACH_HANG', description: 'Mua sách, quản lý giỏ hàng và theo dõi đơn hàng.', symbol: 'users' },
    { name: 'NHAN_VIEN', description: 'Quản lý nghiệp vụ sách, kho hàng hoặc xử lý đơn tùy chức vụ.', symbol: 'setting' },
    { name: 'QUAN_TRI_VIEN', description: 'Quản lý tài khoản, phân quyền, voucher và báo cáo.', symbol: 'shield' },
];

export function rolePage() {
    return header('Vai trò & phân quyền', 'Cấu hình quyền theo vai trò.', button('Lưu thay đổi', 'save-roles', true, 'check')) + `
        <div class="role-list">
            ${roleCards.map(role => `
                <article class="card role-item">
                    <div class="role-top"><span class="role-mark">${icon(role.symbol)}</span><h3>${roleLabels[role.name]}</h3></div>
                    <p>${role.description}</p>
                    <div class="role-count">${users.filter(user => user.role === role.name).length} tài khoản</div>
                </article>`).join('')}
        </div>
        <section class="card pad">
            <div class="panel-head"><h2 class="panel-title">Ma trận phân quyền</h2></div>
            <div class="table-wrap">
                <table class="matrix">
                    <thead><tr><th scope="col">Quyền / chức năng</th>${permissionRoles.map(role => `<th scope="col">${roleLabels[role]}</th>`).join('')}</tr></thead>
                    <tbody>
                        ${permissions.map(permission => `
                            <tr>
                                <td><span class="strong">${esc(permission.title)}</span></td>
                                ${permissionRoles.map(role => `
                                    <td><input type="checkbox" class="permission-check" data-perm="${esc(permission.key)}" data-role="${role}"
                                        ${permission.roles.includes(role) ? 'checked' : ''}
                                        ${permission.editableRoles.includes(role) ? '' : 'disabled'}
                                        aria-label="${esc(permission.title)} cho ${roleLabels[role]}"></td>
                                `).join('')}
                            </tr>`).join('')}
                    </tbody>
                </table>
            </div>
        </section>`;
}

export function updatePermissionChoice(checkbox) {
    const { perm, role } = checkbox.dataset;
    const permission = permissions.find(row => row.key === perm);
    if (!permission?.editableRoles.includes(role)) return;

    permission.roles = permission.roles.filter(current => current !== role);
    if (checkbox.checked) permission.roles.push(role);
}

export async function savePermissions(button) {
    if (button.disabled) return;
    button.disabled = true;
    try {
        const payload = Object.fromEntries(permissions.map(row => [
            row.key, row.roles.filter(role => row.editableRoles.includes(role)),
        ]));
        const response = await fetch(permissionsUrl, {
            method: 'PUT',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').content,
            },
            body: JSON.stringify({ permissions: payload }),
        });
        if (response.redirected || response.status === 419) {
            toast('Phiên đăng nhập đã hết hạn. Vui lòng tải lại trang.', 'warning');
            return;
        }
        if (!response.ok) {
            toast('Không thể lưu ma trận phân quyền. Vui lòng thử lại.', 'error');
            return;
        }
        const result = await response.json();
        toast(result.message, 'success');
    } catch {
        toast('Không thể lưu ma trận phân quyền. Vui lòng thử lại.', 'error');
    } finally {
        button.disabled = false;
    }
}
