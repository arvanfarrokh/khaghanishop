(()=>{
const init=(formId,inputId,boxId,rootSelector,tagsSelector='')=>{
const form=document.getElementById(formId);
if(!form)return;
const input=document.getElementById(inputId);
const box=document.getElementById(boxId);
if(!input||!box)return;
const inner=box.querySelector(':scope > div');
const root=form.closest(rootSelector);
const tags=tagsSelector?root.querySelectorAll(tagsSelector):[];
let timer,controller,requestId=0;
const open=()=>{
box.classList.add('is-open');
box.setAttribute('aria-hidden','false');
input.setAttribute('aria-expanded','true');
};
const close=()=>{
clearTimeout(timer);
requestId++;
controller?.abort();
box.classList.remove('is-open');
box.setAttribute('aria-hidden','true');
input.setAttribute('aria-expanded','false');
inner.replaceChildren();
};
const message=t=>{
if(!t){close();return;}
const el=document.createElement('div');
el.className='search-result-message';
el.textContent=t;
inner.replaceChildren(el);
open();
};
const render=items=>{
if(!Array.isArray(items)){
message(KhaghaniSearch.error);
return;
}
inner.replaceChildren();
if(!items.length){
message(KhaghaniSearch.empty);
return;
}
items.forEach(item=>{
const a=document.createElement('a');
a.className='search-result-item';
a.href=item.url;
if(item.image){const image=document.createElement('img');image.className='search-result-image';image.src=item.image;image.alt='';image.loading='lazy';image.decoding='async';image.addEventListener('error',()=>image.remove(),{once:true});a.append(image);}
const content=document.createElement('span');
content.className='search-result-content';
const title=document.createElement('span');
title.className='search-result-title';
title.textContent=item.title;
content.append(title);
const details=[item.sku?[KhaghaniSearch.sku,item.sku].filter(Boolean).join(' '):'',item.vehicle||''].filter(Boolean).join(' · ');
if(details){const meta=document.createElement('small');meta.className='search-result-meta';meta.textContent=details;content.append(meta);}
if(item.price){const price=document.createElement('strong');price.className='search-result-price';price.textContent=item.price;content.append(price);}
const icon=document.createElementNS('http://www.w3.org/2000/svg','svg');
icon.setAttribute('viewBox','0 0 24 24');
icon.setAttribute('fill','none');
icon.setAttribute('stroke','currentColor');
icon.setAttribute('stroke-width','2');
icon.setAttribute('aria-hidden','true');
const path=document.createElementNS('http://www.w3.org/2000/svg','path');
path.setAttribute('d','M5 12h14m-7-7 7 7-7 7');
icon.append(path);
a.append(content,icon);
inner.append(a);
});
open();
};
const search=async (q,id)=>{
controller=new AbortController();
if(KhaghaniSearch.loading)message(KhaghaniSearch.loading);
try{
const url=new URL(KhaghaniSearch.url,window.location.origin);
url.searchParams.set('q',q);
const response=await fetch(url,{signal:controller.signal,headers:{Accept:'application/json'}});
if(!response.ok)throw new Error();
const items=await response.json();
if(id===requestId)render(items);
}catch(error){
if(error.name!=='AbortError'&&id===requestId)message(KhaghaniSearch.error);
}
};
const run=()=>{
clearTimeout(timer);
controller?.abort();
const q=input.value.trim();
if([...q].length<3){
close();
return;
}
const id=++requestId;
timer=setTimeout(()=>search(q,id),250);
};
input.addEventListener('input',run);
tags.forEach(tag=>tag.addEventListener('click',()=>{
input.value=tag.dataset.searchValue;
input.focus();
run();
}));
document.addEventListener('click',e=>{
if(!root.contains(e.target))close();
});
input.addEventListener('keydown',e=>{
if(e.key==='Escape')close();
});
};
init('khaghani-search-form','floatingSearchInput','khaghani-search-results','.floating-search-card','.pill-tag[data-search-value]');
init('khaghani-header-search-form','topSearchInput','khaghani-header-search-results','.header-search');
init('kh-archive-search-form','khArchiveSearchInput','kh-archive-search-results','.kh-shop-search');
})();
