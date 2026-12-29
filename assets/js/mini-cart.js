(()=>{
const layer=document.querySelector('[data-kh-cart-layer]');
if(!layer)return;
const drawer=layer.querySelector('.kh-cart-drawer');
const liveRegion=layer.querySelector('[data-kh-cart-live]');
let opener=null;
const open=()=>{
if(!layer.hidden)return;
opener=document.activeElement;
document.querySelectorAll('[data-kh-open-cart]').forEach(button=>button.setAttribute('aria-expanded','true'));
layer.hidden=false;
requestAnimationFrame(()=>layer.classList.add('is-open'));
drawer.setAttribute('aria-hidden','false');
document.body.classList.add('kh-cart-open');
drawer.querySelector('[data-kh-close-cart]')?.focus();
};
const close=()=>{
if(layer.hidden)return;
layer.classList.remove('is-open');
drawer.setAttribute('aria-hidden','true');
document.body.classList.remove('kh-cart-open');
document.querySelectorAll('[data-kh-open-cart]').forEach(button=>button.setAttribute('aria-expanded','false'));
const closeDelay=window.matchMedia('(prefers-reduced-motion: reduce)').matches?0:280;
window.setTimeout(()=>{if(!layer.classList.contains('is-open'))layer.hidden=true;},closeDelay);
opener?.focus?.();
};
const applyFragments=fragments=>{
Object.entries(fragments||{}).forEach(([selector,html])=>{
try{document.querySelectorAll(selector).forEach(element=>element.outerHTML=html);}catch(error){}
});
if(window.jQuery)window.jQuery(document.body).trigger('wc_fragments_refreshed');
};
const updateQuantity=async button=>{
const item=button.closest('[data-kh-cart-item]');
const quantityNode=item?.querySelector('[data-kh-cart-quantity-value]');
const current=Number(quantityNode?.dataset.quantity);
const action=button.dataset.khCartQuantityAction;
const step=action==='increase'?1:-1;
const next=current+step;
const minimum=Number(item?.dataset.minQuantity||1);
const maxRaw=item?.dataset.maxQuantity||'';
const maximum=maxRaw===''?Infinity:Number(maxRaw);
if(!item||!Number.isFinite(current)||next<minimum||next>maximum)return;
const ajaxUrl=window.KhaghaniMiniCart?.ajaxUrl;
if(!ajaxUrl){if(liveRegion)liveRegion.textContent=window.KhaghaniMiniCart?.errorMessage||'به‌روزرسانی سبد خرید انجام نشد.';return;}
const itemKey=item.dataset.khCartItemKey;
const controls=[...item.querySelectorAll('[data-kh-cart-quantity-action]')];
const disabledState=controls.map(control=>control.disabled);
item.setAttribute('aria-busy','true');
controls.forEach(control=>control.disabled=true);
if(liveRegion)liveRegion.textContent=window.KhaghaniMiniCart?.loadingMessage||'';
try{
const body=new URLSearchParams({
security:window.KhaghaniMiniCart?.nonce||'',
cart_item_key:itemKey||'',
quantity:String(next)
});
const response=await fetch(ajaxUrl,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/x-www-form-urlencoded; charset=UTF-8'},body});
const result=await response.json();
if(!response.ok||!result?.fragments)throw new Error(result?.data?.message||window.KhaghaniMiniCart?.errorMessage||'به‌روزرسانی سبد خرید انجام نشد.');
applyFragments(result.fragments);
if(liveRegion)liveRegion.textContent=window.KhaghaniMiniCart?.successMessage||'';
const updatedItem=[...drawer.querySelectorAll('[data-kh-cart-item]')].find(row=>row.dataset.khCartItemKey===itemKey);
const updatedControl=[...(updatedItem?.querySelectorAll('[data-kh-cart-quantity-action]')||[])].find(control=>control.dataset.khCartQuantityAction===action&&!control.disabled);
(updatedControl||drawer).focus({preventScroll:true});
}catch(error){
item.removeAttribute('aria-busy');
controls.forEach((control,index)=>control.disabled=disabledState[index]);
if(liveRegion)liveRegion.textContent=error.message||window.KhaghaniMiniCart?.errorMessage||'به‌روزرسانی سبد خرید انجام نشد.';
}
};
document.addEventListener('click',event=>{
if(!(event.target instanceof Element))return;
const openButton=event.target.closest('[data-kh-open-cart]');
if(openButton){if(event.button!==0||event.metaKey||event.ctrlKey||event.shiftKey||event.altKey)return;event.preventDefault();open();return;}
const quantityButton=event.target.closest('[data-kh-cart-quantity-action]');
if(quantityButton){event.preventDefault();updateQuantity(quantityButton);return;}
if(event.target.closest('[data-kh-close-cart]')){event.preventDefault();close();}
});
document.addEventListener('keydown',event=>{
if(layer.hidden)return;
if(event.key==='Escape'){close();return;}
if(event.key!=='Tab')return;
const focusable=[...drawer.querySelectorAll('a[href],button:not(:disabled),input:not(:disabled),select:not(:disabled),[tabindex]:not([tabindex="-1"])')];
if(!focusable.length)return;
const first=focusable[0],last=focusable[focusable.length-1];
if(event.shiftKey&&document.activeElement===first){event.preventDefault();last.focus();}
else if(!event.shiftKey&&document.activeElement===last){event.preventDefault();first.focus();}
});
if(window.jQuery)window.jQuery(document.body).on('added_to_cart',open);
})();
