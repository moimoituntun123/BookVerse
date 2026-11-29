import { $, $$, closeModal, toast } from './ui.js';
import { overview, setPeriod } from './overview.js';
import { users, usersPage, userDialog, toggleUser, resetUserFilters, syncUserFilters } from './users.js';
import { perms, rolePage } from './roles.js';
import { vouchers, vouchersPage, voucherDialog, toggleVoucher, getStatusVoucher, resetVoucherFilters, syncVoucherFilters } from './vouchers.js';
import { reportsPage, exportReport } from './reports.js';
import { auditPage, exportAudit, log } from './audit.js';

let view = 'overview';

const viewNames={overview:'Tổng quan',users:'Quản lý người dùng',roles:'Vai trò & phân quyền',vouchers:'Voucher & ưu đãi',reports:'Báo cáo tổng hợp',audit:'Nhật ký hoạt động'};
function render(){const pages={overview,users:usersPage,roles:rolePage,vouchers:vouchersPage,reports:reportsPage,audit:auditPage};$('#crumb').textContent=viewNames[view];$('#page-content').innerHTML='';$('#page-header').innerHTML='';const temp=document.createElement('div');temp.innerHTML=pages[view]();$('#page-header').append(temp.firstElementChild);while(temp.firstChild)$('#page-content').append(temp.firstChild);$$('[data-view].nav-btn').forEach(b=>b.classList.toggle('active',b.dataset.view===view));$('#nav-vouchers').textContent=vouchers.filter(v=>getStatusVoucher(v)==='active').length;}

function navigate(v){if(!(v in viewNames))return;view=v;resetUserFilters();resetVoucherFilters();render();$('#sidebar').classList.remove('open');$('#shade').classList.remove('show');window.scrollTo({top:0,behavior:'auto'});}

function handleAction(btn) {
    const { action, id } = btn.dataset;
    switch (action) {
        case 'close-modal': return closeModal();
        case 'add-user': return userDialog(null, render);
        case 'edit-user': return userDialog(id, render);
        case 'toggle-user': return toggleUser(id, render);
        case 'add-voucher': return voucherDialog(null, render);
        case 'edit-voucher': return voucherDialog(id, render);
        case 'toggle-voucher': return toggleVoucher(id, render);
        case 'save-roles':
            log('Lưu cấu hình phân quyền mẫu', 'shield');
            return toast('Đã lưu ma trận quyền trong phiên minh họa.');
        case 'export-report': return exportReport();
        case 'export-audit': return exportAudit();
    }
}

document.addEventListener('click',e=>{const nav=e.target.closest('[data-view]');if(nav){navigate(nav.dataset.view);return;}const periodBtn=e.target.closest('[data-period]');if(periodBtn){setPeriod(periodBtn.dataset.period);render();return;}const action=e.target.closest('[data-action]');if(action){handleAction(action);return;}if(e.target.id==='overlay')closeModal();});

document.addEventListener('input', event => {
    if (event.target.id === 'user-search') syncUserFilters();
    if (event.target.id === 'voucher-search') syncVoucherFilters();
});

document.addEventListener('change',e=>{if(['user-role','user-status'].includes(e.target.id))syncUserFilters();if(e.target.id==='voucher-status')syncVoucherFilters();const p=e.target;if(p.matches('.permission-check')){const perm=perms.find(x=>x.key===p.dataset.perm);if(perm){const role=p.dataset.role;perm.roles=perm.roles.filter(r=>r!==role);if(p.checked)perm.roles.push(role);}}});

$('#menu-toggle').addEventListener('click',()=>{$('#sidebar').classList.add('open');$('#shade').classList.add('show')});$('#shade').addEventListener('click',()=>{$('#sidebar').classList.remove('open');$('#shade').classList.remove('show')});

$('#alerts').addEventListener('click',()=>{toast(`Hiện có ${users.filter(u=>u.status==='locked').length} tài khoản bị khóa và ${vouchers.filter(v=>getStatusVoucher(v)==='upcoming').length} voucher sắp diễn ra.`)});

$('#global-search').addEventListener('keydown',e=>{if(e.key!=='Enter')return;const q=e.target.value.trim();if(!q)return;navigate('users');$('#user-search').value=q;syncUserFilters();});

document.addEventListener('keydown',e=>{if(e.key==='Escape')closeModal();});
render();

