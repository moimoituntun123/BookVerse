import { state } from './state.js';
import { el } from './ui.js';
import { closeModal } from './modals.js';
import { handleAction, saveForm } from './actions.js';
import { overview, overviewData } from './overview.js';
import { catalog } from './catalog.js';
import { warehouse } from './warehouse.js';
import { orderList } from './orders.js';
import { delivery } from './delivery.js';
import { returnsView } from './returns.js';
import { setMenuOpen } from './navigation.js';

const views = { overview, catalog, warehouse, orders: orderList, delivery, returns: returnsView };
const requestedView = new URLSearchParams(window.location.search).get('view');
if (Object.hasOwn(views, requestedView)) state.view = requestedView;

function render() {
    el('nav-orders').textContent = overviewData.pendingCount;
    el('global-search').value = state.search;
    document.querySelectorAll('[data-view].nav-item').forEach((item) => {
        item.classList.toggle('active', item.dataset.view === state.view);
    });
    views[state.view](state);
}

function navigate(destination) {
    if (state.modal) closeModal();
    state.view = destination;
    state.search = '';
    setMenuOpen(false);
    render();
    window.scrollTo({ top: 0, behavior: 'smooth' });
}
function bind(){
 document.addEventListener('click',event=>{
  const target=event.target.closest('[data-view],[data-action],[data-order-filter]');
  if(target){if(target.dataset.view){if(target.matches('a')&&(event.ctrlKey||event.metaKey||event.shiftKey||event.altKey))return;event.preventDefault();navigate(target.dataset.view);return;}if(target.dataset.orderFilter){state.orderFilter=target.dataset.orderFilter;render();return;}if(target.dataset.action){handleAction(target.dataset.action,target.dataset.id, render);return;}}
  if(event.target.id==='modal-overlay')closeModal();
 });
 document.addEventListener('submit',event=>{if(event.target.id==='modal-form'){event.preventDefault();saveForm(event.target, render);}});
 document.addEventListener('input',event=>{
  if(event.target.id==='global-search'||event.target.id==='local-search'){
   const input=event.target;const position=input.selectionStart;state.search=input.value.toLowerCase().trim();if(input.id==='global-search'&&state.view==='overview'){state.view='catalog';}
   render();const next=el(input.id);if(next){next.focus();if(position!=null){try{next.setSelectionRange(position,position);}catch(_){}}}
  }
 });
 document.addEventListener('change',event=>{if(event.target.id==='stock-filter'){state.stockFilter=event.target.value;render();}});
 el('notification-btn').addEventListener('click',()=>navigate('overview'));
 document.addEventListener('keydown',event=>{if(event.key==='Escape')closeModal();});
}
bind();render();
