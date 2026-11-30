import { variants, movements, slips } from './demo-data.js';
import { state } from './state.js';
import { activity, available, bookById, esc, orderById, stamp, toast, varById } from './ui.js';
import { closeModal, openModal } from './modals.js';

function validateIsbn(s){const d=s.replace(/[-\s]/g,'');if(!/^\d{13}$/.test(d))return false;let sum=0;for(let i=0;i<12;i++)sum+=Number(d[i])*(i%2?3:1);return (10-sum%10)%10===Number(d[12]);}
export function saveForm(form, render){const { modal } = state;const d=Object.fromEntries(new FormData(form).entries());
 if(modal.kind==='edit-book'){
  if(!d.title.trim()||!d.author.trim())return alert('Vui lòng nhập tên sách và tác giả.');
  Object.assign(bookById(modal.id),{title:d.title.trim(),author:d.author.trim(),category:d.category,publisher:d.publisher.trim()});toast('Đã cập nhật thông tin đầu sách.');state.view='catalog';
 }
 if(modal.kind==='variant'||modal.kind==='edit-variant'){
  const isbn=d.isbn.replace(/[-\s]/g,''); if(!validateIsbn(isbn))return alert('ISBN-13 không hợp lệ. Hãy nhập đúng 13 chữ số và số kiểm tra.');
  const sku=d.sku.trim().toUpperCase();if(variants.some(v=>v.sku.toUpperCase()===sku&&v.id!==modal.id))return alert('SKU đã tồn tại. Hãy sử dụng SKU duy nhất.');
  const attrs={bookId:d.bookId,sku,isbn,cover:d.cover,volume:Number(d.volume),year:Number(d.year),price:Number(d.price),min:Number(d.min)};
  if(modal.kind==='variant'){variants.push({id:'BT'+String(Math.max(0,...variants.map(v=>Number(v.id.slice(2))))+1).padStart(3,'0'),...attrs,stock:0,reserved:0});toast('Đã thêm biến thể. Tồn kho ban đầu bằng 0.');activity('Đã thêm biến thể <b>'+esc(sku)+'</b>.','layers');}
  else{Object.assign(varById(modal.id),attrs);toast('Đã cập nhật biến thể và SKU.');}state.view='catalog';
 }
 if(modal.kind==='stock'){
  const v=varById(d.variantId),qty=Number(d.qty);if(!v||!Number.isInteger(qty)||qty<=0)return alert('Vui lòng chọn SKU và nhập số lượng hợp lệ.');
  if(d.direction==='out'&&available(v)<qty)return alert(`Không đủ tồn khả dụng. Chỉ có thể xuất tối đa ${available(v)} cuốn.`);
  v.stock+=d.direction==='in'?qty:-qty;
  const prefix=d.direction==='in'?'NK':'XK';movements.unshift({id:prefix+'-'+String(movements.length+21).padStart(3,'0'),variantId:v.id,type:d.direction,qty,note:d.note.trim(),date:stamp()});
  activity(`Đã ${d.direction==='in'?'nhập':'xuất'} <b>${qty} cuốn</b> SKU ${esc(v.sku)}.`,d.direction==='in'?'down':'up');toast(`Đã ${d.direction==='in'?'nhập':'xuất'} ${qty} cuốn và cập nhật tồn kho.`);state.view='warehouse';
 }
 if(modal.kind==='delivery-form'){
  const o=orderById(modal.id);if(o?.status!=='packed'||o.request)return alert('Đơn hàng không còn đủ điều kiện lập phiếu.');
  if(!d.tracking.trim())return alert('Cần nhập mã vận đơn.');
  if(o.items.some(i=>{let v=varById(i.id);return !v||v.stock<i.qty||v.reserved<i.qty;}))return alert('Dữ liệu tồn kho không hợp lệ. Không thể xuất kho.');
  o.items.forEach(i=>{let v=varById(i.id);v.stock-=i.qty;v.reserved-=i.qty;});
  const id='PG-'+String(39+slips.length).padStart(4,'0');slips.unshift({id,orderId:o.id,carrier:d.carrier,tracking:d.tracking.trim(),date:stamp()});o.status='shipping';activity(`Đã lập phiếu giao <b>${esc(id)}</b> cho đơn ${esc(o.id)}.`,'truck');toast('Đã tạo phiếu giao, xuất kho và chuyển đơn sang Đang giao.');state.view='delivery';
 }
 closeModal();render();
}
export function handleAction(action,id,render){
 if(action==='edit-book')return openModal('edit-book',id);
 if(action==='view-book')return openModal('view-book',id);
 if(action==='open-variant')return openModal('variant',id);
 if(action==='edit-variant')return openModal('edit-variant',id);
 if(action==='stock-in'||action==='stock-out')return openModal('stock',{type:action==='stock-in'?'in':'out',variantId:id||variants[0].id});
 if(action==='view-order')return openModal('view-order',id);
 if(action==='view-slip')return openModal('view-slip',id);
 if(action==='close-modal')return closeModal();
 if(action==='print-slip')return window.print();
 const o=orderById(id);if(!o)return;
 if(action==='confirm'){
  if(o.status!=='pending'||o.request)return alert('Đơn không còn ở trạng thái có thể xác nhận.');
  if(o.items.some(i=>!varById(i.id)||available(varById(i.id))<i.qty))return alert('Không đủ tồn khả dụng để xác nhận đơn. Hãy nhập kho trước.');
  o.items.forEach(i=>varById(i.id).reserved+=i.qty);o.status='confirmed';activity(`Đã xác nhận và giữ hàng cho đơn <b>${esc(o.id)}</b>.`);toast(`Đã xác nhận đơn ${o.id} và giữ hàng theo SKU.`);
 }
 if(action==='pack'){
  if(o.status!=='confirmed'||o.request)return alert('Đơn chưa đủ điều kiện đóng gói.');
  o.status='packed';activity(`Đã đóng gói đơn <b>${esc(o.id)}</b>.`,'box');toast('Đã cập nhật: Đã đóng gói.');
 }
 if(action==='ship'){
  if(o.status!=='packed'||o.request)return alert('Đơn phải được đóng gói trước khi lập phiếu.');return openModal('delivery-form',id);
 }
 if(action==='complete'){
  if(o.status!=='shipping')return alert('Đơn chưa được giao đi.');o.status='completed';activity(`Đã ghi nhận giao thành công đơn <b>${esc(o.id)}</b>.`);toast('Đơn hàng đã hoàn thành.');
 }
 if(action==='approve-request'){
  if(!o.request)return alert('Yêu cầu không còn tồn tại.');
  const request=o.request;
  if(request==='cancel'){
   if(!['pending','confirmed','packed'].includes(o.status))return alert('Đơn đã gửi đi; cần quy trình hoàn hàng.');
   if(!window.confirm(`Duyệt hủy ${o.id}? Số lượng đã giữ (nếu có) sẽ được giải phóng.`))return;
   if(['confirmed','packed'].includes(o.status))o.items.forEach(i=>varById(i.id).reserved-=i.qty);
   o.status='canceled';o.request=null;
  }else{
   if(o.status!=='completed')return alert('Chỉ xác nhận hoàn kho khi đơn đã hoàn tất và đã nhận hàng.');
   if(!window.confirm(`Xác nhận đã nhận lại hàng hoàn của ${o.id} và nhập về kho?`))return;
   o.items.forEach(i=>varById(i.id).stock+=i.qty);o.status='returned';o.request=null;
  }
  activity(`Đã xử lý yêu cầu <b>${request==='cancel'?'hủy':'hoàn'}</b> của đơn ${esc(o.id)}.`,'return');toast(request==='cancel'?'Đã hủy đơn và giải phóng hàng giữ.':'Đã xác nhận hàng hoàn và nhập kho. Hoàn tiền chưa được thực hiện.');
 }
 if(action==='reject-request'){
  if(!o.request)return; if(!window.confirm(`Từ chối yêu cầu của đơn ${o.id}?`))return;
  o.request=null;toast('Đã từ chối yêu cầu và giữ nguyên trạng thái đơn.');
 }
 closeModal();render();
}
