import { activities, books, orders, variants } from './demo-data.js';

export const el = (id) => document.getElementById(id);
export const icon = (key) => `<svg aria-hidden="true"><use href="#i-${key}"></use></svg>`;
export const esc = (value) => String(value ?? '').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
export function addBookLink() {
    const url = document.body.dataset.bookCreateUrl;
    return url ? `<a class="btn primary" href="${esc(url)}">${icon('plus')} Thêm đầu sách</a>` : '';
}
export const money = (amount) => Number(amount).toLocaleString('vi-VN') + 'đ';
export const stamp = () => new Date().toLocaleString('vi-VN',{hour:'2-digit',minute:'2-digit',day:'2-digit',month:'2-digit'});
const colors = ['#d97e87','#7587bd','#9a91c9','#b4a087','#70a697','#ac7ea3'];
export const bookById = id=> books.find(b=>b.id===id);
export const varById = id=> variants.find(v=>v.id===id);
export const orderById = id=> orders.find(o=>o.id===id);
export const available = v=>v.stock-v.reserved;
export const low = v=>available(v)<=v.min;
export const numberLow = ()=> variants.filter(low).length;
export const numberPending = ()=> orders.filter(o=>o.status==='pending'&&!o.request).length;
export const numberReturns = ()=>orders.filter(o=>o.request).length;
export const productName = v=> {let b=bookById(v.bookId);return (b?b.title:'Đầu sách không xác định')+(v.volume>1||b?.id==='S004'?` · Tập ${v.volume}`:'');};
export const bookThumb = b=>`<span class="book-thumb" style="background:${colors[Math.max(0,books.indexOf(b))%colors.length]}">${icon('book')}</span>`;
export const statusText = s=>({pending:'Chờ xác nhận',confirmed:'Đã xác nhận',packed:'Đã đóng gói',shipping:'Đang giao',completed:'Hoàn thành',canceled:'Đã hủy',returned:'Đã hoàn'})[s]||s;
export const statusBadge = (status, labels = {}) => {
    const colors = { pending: 'orange', confirmed: 'blue', packed: 'blue', shipping: 'pink', completed: 'green', canceled: 'red', returned: 'grey' };
    const color = Object.hasOwn(colors, status) ? colors[status] : 'grey';
    const label = Object.hasOwn(labels, status) ? labels[status] : statusText(status);

    return `<span class="badge ${color}">${esc(label)}</span>`;
};
export function heading(title,description,actions=''){
  el('heading').innerHTML=`<div class="heading-row"><div><div class="eyebrow">BOOKVERSE / QUẢN LÝ NỘI BỘ</div><h1 class="title">${title}</h1><p class="subtitle">${description}</p></div><div class="heading-actions">${actions}</div></div>`;
  el('crumb').textContent=title;
}
export function stat(label,value,caption,color,ico){return `<section class="surface stat"><div class="stat-top"><span class="stat-label">${label}</span><span class="stat-icon ${color}">${icon(ico)}</span></div><div class="stat-num">${value}</div><div class="stat-desc">${caption}</div></section>`}
export function toast(text){const node=document.createElement('div');node.className='toast';node.innerHTML=icon('check-circle')+'<span>'+esc(text)+'</span>';el('toast-wrap').appendChild(node);setTimeout(()=>node.remove(),4000);}
export function activity(text,ico='check-circle'){activities.unshift({text,date:stamp(),icon:ico});}
export function wrapModal(title,description,body,foot='',wide=false,slip=false){return `<div class="overlay" id="modal-overlay"><div class="modal ${wide?'wide':''} ${slip?'slip-modal':''}" role="dialog" aria-modal="true" aria-labelledby="modal-title"><div class="modal-top"><div><h2 id="modal-title">${title}</h2><p>${description}</p></div><button class="btn sm icon-only" data-action="close-modal" aria-label="Đóng">${icon('close')}</button></div>${body}<div class="modal-foot">${foot||`<button class="btn" data-action="close-modal">Đóng</button>`}</div></div></div>`;}
export const inp=(label,name,placeholder,value='',type='text',required=true,wide=false,other='')=>`<div class="form-group ${wide?'wide':''}"><label for="f-${name}">${label}</label><input id="f-${name}" name="${name}" type="${type}" placeholder="${esc(placeholder)}" value="${esc(value)}" ${required?'required':''} ${other}></div>`;
export const selection=(label,name,options,selected='',wide=false)=>`<div class="form-group ${wide?'wide':''}"><label for="f-${name}">${label}</label><select id="f-${name}" name="${name}" required>${options.map(([v,t])=>`<option value="${esc(v)}" ${String(v)===String(selected)?'selected':''}>${esc(t)}</option>`).join('')}</select></div>`;
