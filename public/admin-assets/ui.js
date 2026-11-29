const $=s=>document.querySelector(s), $$=s=>[...document.querySelectorAll(s)];
const icon=n=>`<svg aria-hidden="true"><use href="#i-${n}"></use></svg>`;
const esc=s=>String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const money=n=>Number(n||0).toLocaleString('vi-VN')+'đ';
const compact=n=>Number(n||0).toLocaleString('vi-VN');
const newId=(prefix,arr)=>prefix+String(Math.max(0,...arr.map(x=>Number(x.id.replace(/\D/g,''))||0))+1).padStart(3,'0');

const stat=(label,value,sub,i,tone)=>`<div class="card stat"><div class="stat-top"><span class="stat-label">${label}</span><span class="stat-icon ${tone}">${icon(i)}</span></div><div class="stat-number">${value}</div><div class="stat-foot">${sub}</div></div>`;
const badge=(text,tone)=>`<span class="badge ${tone}">${esc(text)}</span>`;
const header=(title,sub,actions='')=>`<div class="header-row"><div><div class="eyebrow">TRUNG TÂM QUẢN TRỊ BOOKVERSE</div><h1 class="page-title">${title}</h1><p class="page-sub">${sub}</p></div><div class="header-actions">${actions}</div></div>`;
const button=(text,action,primary=false,ico='')=>`<button class="btn ${primary?'btn-primary':''}" data-action="${action}">${ico?icon(ico):''}${text}</button>`;
function toast(message){const box=document.createElement('div');box.className='toast';box.textContent=message;$('#toast-host').append(box);setTimeout(()=>box.remove(),3700);}
function modal(title,desc,content,onSubmit,submit='Lưu thay đổi'){const root=$('#modal-root');root.innerHTML=`<div class="overlay" id="overlay"><div class="modal" role="dialog" aria-modal="true" aria-label="${esc(title)}"><div class="modal-head"><div><h2 class="modal-title">${esc(title)}</h2><p class="modal-desc">${esc(desc)}</p></div><button class="icon-close" type="button" data-action="close-modal" aria-label="Đóng">${icon('close')}</button></div><form id="dialog-form"><div class="modal-body">${content}</div><div class="modal-foot"><button type="button" class="btn" data-action="close-modal">Hủy</button><button type="submit" class="btn btn-primary">${esc(submit)}</button></div></form></div></div>`;$('#dialog-form').addEventListener('submit',e=>{e.preventDefault();onSubmit(new FormData(e.currentTarget));});}
function closeModal(){$('#modal-root').innerHTML='';}
function confirmDialog(title,msg,onYes,positive='Xác nhận'){modal(title,'Hãy kiểm tra thao tác trước khi tiếp tục',`<p style="line-height:1.7;color:#67606d;margin:0">${esc(msg)}</p>`,()=>{closeModal();onYes();},positive);}
function saveCSV(filename,lines){const safe=v=>`"${String(v??'').replace(/"/g,'""')}"`;const content='\ufeff'+lines.map(row=>row.map(safe).join(',')).join('\r\n');const blob=new Blob([content],{type:'text/csv;charset=utf-8;'});const url=URL.createObjectURL(blob),a=document.createElement('a');a.href=url;a.download=filename;document.body.append(a);a.click();a.remove();setTimeout(()=>URL.revokeObjectURL(url),1000);}

export { $, $$, icon, esc, money, compact, newId, stat, badge, header, button, toast, modal, closeModal, confirmDialog, saveCSV };
