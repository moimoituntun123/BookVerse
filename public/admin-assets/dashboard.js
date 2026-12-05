import { $, $$, closeModal, toast } from './ui.js';
import { overview, setPeriod } from './overview.js';
import { users, usersPage, userDialog, toggleUser, resetUserFilters, syncUserFilters } from './users.js';
import { rolePage, savePermissions, updatePermissionChoice } from './roles.js';
import { vouchers, vouchersPage, voucherDialog, toggleVoucher, restoreVoucher, getStatusVoucher, resetVoucherFilters, syncVoucherFilters } from './vouchers.js';
import { reportsPage, exportReport } from './reports.js';
import { setMenuOpen } from './navigation.js';

const viewNames={overview:'Tổng quan',users:'Quản lý người dùng',roles:'Vai trò & phân quyền',vouchers:'Voucher & ưu đãi',reports:'Báo cáo tổng hợp'};
const requestedView = new URLSearchParams(window.location.search).get('view');
let view = Object.hasOwn(viewNames, requestedView) ? requestedView : 'overview';

function render(){const pages={overview,users:usersPage,roles:rolePage,vouchers:vouchersPage,reports:reportsPage};$('#crumb').textContent=viewNames[view];$('#page-content').innerHTML='';$('#page-header').innerHTML='';const temp=document.createElement('div');temp.innerHTML=pages[view]();$('#page-header').append(temp.firstElementChild);while(temp.firstChild)$('#page-content').append(temp.firstChild);$$('[data-view].nav-btn').forEach(b=>b.classList.toggle('active',b.dataset.view===view));$('#nav-vouchers').textContent=vouchers.filter(v=>getStatusVoucher(v)==='active').length;}

function navigate(nextView) {
    if (!Object.hasOwn(viewNames, nextView)) return;
    view = nextView;
    const url = new URL(window.location.href);
    if (view === 'overview') {
        url.searchParams.delete('view');
    } else {
        url.searchParams.set('view', view);
    }
    window.history.replaceState(null, '', url);
    resetUserFilters();
    resetVoucherFilters();
    render();
    setMenuOpen(false);
    window.scrollTo({ top: 0, behavior: 'auto' });
}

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
        case 'restore-voucher': return restoreVoucher(id, render);
        case 'save-roles': return savePermissions(btn);
        case 'export-report': return exportReport();
    }
}

document.addEventListener('click', (event) => {
    const nav = event.target.closest('[data-view]');
    if (nav) {
        if (nav.matches('a') && (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey)) return;
        event.preventDefault();
        navigate(nav.dataset.view);
        return;
    }
    const periodButton = event.target.closest('[data-period]');
    if (periodButton) {
        setPeriod(periodButton.dataset.period);
        render();
        return;
    }
    const action = event.target.closest('[data-action]');
    if (action) {
        handleAction(action);
        return;
    }
    if (event.target.id === 'overlay') closeModal();
});

document.addEventListener('input', event => {
    if (event.target.id === 'user-search') syncUserFilters();
    if (event.target.id === 'voucher-search') syncVoucherFilters();
});

document.addEventListener('change', (event) => {
    const control = event.target;
    if (['user-role', 'user-status'].includes(control.id)) syncUserFilters();
    if (control.id === 'voucher-status') syncVoucherFilters();
    if (control.matches('.permission-check')) updatePermissionChoice(control);
});

$('#alerts').addEventListener('click',()=>{toast(`Hiện có ${users.filter(u=>u.status==='locked').length} tài khoản bị khóa và ${vouchers.filter(v=>getStatusVoucher(v)==='upcoming').length} voucher sắp diễn ra.`)});

$('#global-search').addEventListener('keydown',e=>{if(e.key!=='Enter')return;const q=e.target.value.trim();if(!q)return;navigate('users');$('#user-search').value=q;syncUserFilters();});

document.addEventListener('keydown',e=>{if(e.key==='Escape')closeModal();});
render();

