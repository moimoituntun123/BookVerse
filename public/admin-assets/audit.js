import { badge, button, esc, header, icon, saveCSV, toast } from './ui.js';

let audit=[
 {at:'01/11/2026 09:25',action:'Thay đổi trạng thái voucher BOOK30K',by:'QT001',type:'ticket'},
 {at:'31/10/2026 16:12',action:'Khóa tài khoản ND005',by:'QT001',type:'lock'},
 {at:'31/10/2026 14:40',action:'Xem báo cáo doanh thu tháng 10',by:'QT001',type:'chart'},
 {at:'30/10/2026 11:06',action:'Thêm tài khoản nhân viên ND007',by:'QT001',type:'users'}
];

function auditPage(){return header('Nhật ký hoạt động','Theo dõi những tác vụ quản trị quan trọng trong bản mẫu.',button('Xuất nhật ký CSV','export-audit',false,'download'))+`<section class="card pad"><div class="panel-head"><div><h2 class="panel-title">Lịch sử thao tác</h2><p class="panel-desc">Các tác vụ gần đây được ghi lại trong phiên mô phỏng.</p></div>${badge('Bản demo','blue')}</div><div class="activity">${audit.map(a=>`<div class="activity-row"><div class="activity-dot">${icon(a.type)}</div><div><div class="activity-main"><strong>${esc(a.action)}</strong></div><div class="activity-date">${esc(a.at)} · Thực hiện bởi ${esc(a.by)}</div></div></div>`).join('')}</div></section>`;}
function log(action,type='activity'){audit.unshift({at:new Date().toLocaleString('vi-VN',{hour:'2-digit',minute:'2-digit',day:'2-digit',month:'2-digit',year:'numeric'}),action,by:'QT001',type});}

function exportAudit() {
    saveCSV('bookverse-nhat-ky-demo.csv', [['Thời gian', 'Hành động', 'Người thực hiện'], ...audit.map(a => [a.at, a.action, a.by])]);
    toast('Đã xuất nhật ký mẫu.');
}
export { auditPage, exportAudit, log };
