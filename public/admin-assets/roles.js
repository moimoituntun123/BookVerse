import { badge, button, header, icon } from './ui.js';
import { permissionRoles, roleLabels, users } from './users.js';

const perms=[
 {key:'view-dashboard',title:'Xem bảng tổng quan',roles:['NHAN_VIEN','QUAN_TRI_VIEN']},
 {key:'catalog',title:'Quản lý sách và tồn kho',roles:['NHAN_VIEN','QUAN_TRI_VIEN']},
 {key:'orders',title:'Xử lý đơn hàng',roles:['NHAN_VIEN','QUAN_TRI_VIEN']},
 {key:'users',title:'Quản lý tài khoản người dùng',roles:['QUAN_TRI_VIEN']},
 {key:'permissions',title:'Cấp và thay đổi quyền',roles:['QUAN_TRI_VIEN']},
 {key:'vouchers',title:'Tạo và cấu hình voucher',roles:['QUAN_TRI_VIEN']},
 {key:'reports',title:'Xem báo cáo và xuất thống kê',roles:['QUAN_TRI_VIEN']}
];

function rolePage(){return header('Vai trò & phân quyền','Cấu hình quyền truy cập dựa trên vai trò. Quyền trong bản mẫu chỉ là minh họa.',button('Lưu thay đổi','save-roles',true,'check'))+`<div class="role-list">${[{name:'KHACH_HANG',desc:'Mua sách, quản lý giỏ hàng và theo dõi đơn hàng.',symbol:'users'},{name:'NHAN_VIEN',desc:'Quản lý nghiệp vụ sách, kho hàng hoặc xử lý đơn tùy chức vụ.',symbol:'setting'},{name:'QUAN_TRI_VIEN',desc:'Quản lý tài khoản, phân quyền, voucher và báo cáo.',symbol:'shield'}].map(r=>`<article class="card role-item"><div class="role-top"><span class="role-mark">${icon(r.symbol)}</span><h3>${roleLabels[r.name]}</h3></div><p>${r.desc}</p><div class="role-count">${users.filter(u=>u.role===r.name).length} tài khoản</div></article>`).join('')}</div><section class="card pad"><div class="panel-head"><div><h2 class="panel-title">Ma trận phân quyền</h2><p class="panel-desc">Bật/tắt quyền truy cập cho từng vai trò (không thay đổi quyền quản trị cốt lõi).</p></div>${badge('Chưa lưu vào DB','amber')}</div><div class="table-wrap"><table class="matrix"><thead><tr><th>Quyền / chức năng</th><th>Khách hàng</th><th>Nhân viên</th><th>Quản trị viên</th></tr></thead><tbody>${perms.map(p=>`<tr><td><span class="strong">${p.title}</span></td>${permissionRoles.map(r=>`<td><input class="permission-check" type="checkbox" data-perm="${p.key}" data-role="${r}" ${p.roles.includes(r)?'checked':''} ${r==='QUAN_TRI_VIEN'||(r==='KHACH_HANG'&&['users','permissions','vouchers','reports','orders','catalog'].includes(p.key))?'disabled':''} aria-label="${p.title} cho ${roleLabels[r]}"></td>`).join('')}</tr>`).join('')}</tbody></table></div><p class="perm-note">Trong hệ thống thật, ma trận quyền được lưu trong cơ sở dữ liệu và thực thi qua middleware/policy Laravel. Với nhân viên, nên có phân quyền nghiệp vụ chi tiết: quản lý sách/kho và xử lý đơn hàng, thay vì mặc định mọi nhân viên đều được phép làm tất cả.</p></section>`;}

export { perms, rolePage };
