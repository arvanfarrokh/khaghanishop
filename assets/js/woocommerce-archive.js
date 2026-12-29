(()=>{
const config=window.KhaghaniArchive||{};
const form=document.getElementById('kh-shop-filter-form');
if(!form)return;
document.documentElement.classList.add('js');
const products=document.getElementById('kh-archive-products');
const region=document.getElementById('kh-archive-products-region');
const filtersOutput=document.getElementById('kh-archive-active-filters');
const paginationOutput=document.getElementById('kh-archive-pagination');
const filterCounts=[...document.querySelectorAll('[data-kh-filter-count]')];
const sidebar=document.querySelector('[data-kh-filter-sidebar]');
const vehicleTree=sidebar?.querySelector('[data-kh-vehicle-tree]');
const backdrop=document.querySelector('[data-kh-close-filters][hidden]');
const filterMobileQuery=window.matchMedia('(max-width: 1023px)');
let controller=null, debounceTimer=0;
let lastFilterTrigger=null, archiveScrollY=0;
const initialVehicle=form.querySelector('[name="vehicle"]')?.value||'0';

const controls=()=>[...form.elements].filter(el=>el.name&&!el.disabled);
const makeParams=(page=1)=>{
const params=new URLSearchParams();
for(const [key,value] of new FormData(form).entries()){
if(value===''||key==='paged'||key==='product-page')continue;
params.append(key,value);
}
params.set('paged',String(page));
const order=document.querySelector('[name="orderby"][form="kh-shop-filter-form"]');
if(order)params.set('orderby',order.value);
return params;
};
const updateVehicleTree=()=>{
if(!vehicleTree)return;
const archiveVehicle=vehicleTree.dataset.archiveVehicle;
const vehicle=archiveVehicle!=='0'?archiveVehicle:form.querySelector('[name="vehicle"]')?.value;
const params=makeParams();
params.delete('vehicle');
params.delete('paged');
const clear=vehicleTree.querySelector('[data-kh-vehicle-clear]');
if(clear){
clear.hidden=!vehicle||vehicle==='0';
const url=new URL(config.baseUrl||window.location.href,window.location.origin);
params.forEach((value,key)=>url.searchParams.append(key,value));
url.searchParams.set('vehicle','0');
clear.href=url.href;
}
const category=vehicleTree.dataset.vehicleCategory;
if(category!=='0'&&!params.getAll('f_cat[]').includes(category))params.append('f_cat[]',category);
let activeNode=null;
let changed=false;
for(const node of vehicleTree.querySelectorAll('[data-kh-vehicle-id]')){
const active=node.dataset.khVehicleId===vehicle;
const link=node.querySelector(':scope > a');
if(active)activeNode=node;
if(link){
changed||=link.hasAttribute('aria-current')!==active;
if(active)link.setAttribute('aria-current','true');
else link.removeAttribute('aria-current');
const url=new URL(link.dataset.khVehicleUrl,window.location.origin);
params.forEach((value,key)=>url.searchParams.append(key,value));
link.href=url.href;
}
}
if(!changed)return;
for(const node of vehicleTree.querySelectorAll('.is-active'))node.classList.remove('is-active');
while(activeNode){
activeNode.classList.add('is-active');
const branch=activeNode.querySelector(':scope > details');
if(branch)branch.open=true;
activeNode=activeNode.parentElement.closest('[data-kh-vehicle-id]');
}
};
const loadProducts=async(page=1,{history='push'}={})=>{
if(controller)controller.abort();
controller=new AbortController();
const body=new FormData(form);
body.set('action','khaghani_filter_product_archive');
body.set('nonce',config.nonce||'');
body.set('base_taxonomy',config.baseTaxonomy||'');
body.set('base_term_id',String(config.baseTermId||0));
body.set('paged',String(page));
const order=document.querySelector('[name="orderby"][form="kh-shop-filter-form"]');
if(order)body.set('orderby',order.value);
region?.setAttribute('aria-busy','true');
region?.classList.add('is-loading');
try{
const response=await fetch(config.ajaxUrl||'',{method:'POST',body,credentials:'same-origin',signal:controller.signal,headers:{'X-Requested-With':'XMLHttpRequest'}});
const result=await response.json();
if(!response.ok||!result?.success)throw new Error(result?.data?.message||config.error||'خطا در دریافت محصولات');
products.innerHTML=result.data.products_html||'';
if(filtersOutput)filtersOutput.innerHTML=result.data.filters_html||'';
if(result.data.result_count_html){const currentCount=document.querySelector('.kh-archive-result-count');const temporary=document.createElement('div');temporary.innerHTML=result.data.result_count_html;const nextCount=temporary.firstElementChild;if(currentCount&&nextCount)currentCount.replaceWith(nextCount);}
if(paginationOutput)paginationOutput.innerHTML=result.data.pagination_html||'';
updateVehicleTree();
filterCounts.forEach(badge=>{badge.textContent=new Intl.NumberFormat('fa-IR').format(result.data.active_count||0);badge.hidden=!result.data.active_count;});
const state={khaghaniPage:result.data.current_page};
if(history==='push')window.history.pushState(state,'',result.data.page_url);
if(history==='replace')window.history.replaceState(state,'',result.data.page_url);
document.dispatchEvent(new CustomEvent('khaghani:archive-updated',{detail:result.data}));
}catch(error){
if(error.name!=='AbortError'){
const message=document.createElement('p');message.className='kh-archive-error';message.setAttribute('role','alert');message.textContent=error.message||config.error||'خطا در دریافت محصولات';
let old=region?.querySelector('.kh-archive-error');old?.remove();region?.prepend(message);
}
}finally{
region?.setAttribute('aria-busy','false');
region?.classList.remove('is-loading');
}
};

const setVehicle=value=>{
let input=form.querySelector('[name="vehicle"]');
if(!input){input=document.createElement('input');input.type='hidden';input.name='vehicle';form.append(input);}
input.value=value||'0';
};
const setFilterValue=(key,value,taxonomy='')=>{
if(key==='vehicle'){
setVehicle('0');return;
}
if(key==='min_price'||key==='max_price'){
const input=form.elements.namedItem(key);if(input)input.value='';return;
}
if(key==='f_sale'){
form.querySelectorAll('[name="f_sale[]"],[name="f_sale"]').forEach(input=>input.checked=false);return;
}
for(const input of controls()){
if(key==='f_cat'&&input.name==='f_cat[]'&&input.value===value)input.checked=false;
if(key==='f_stock'&&input.name==='f_stock[]'&&input.value===value)input.checked=false;
if(key==='f_attr'&&input.name===`f_attr[${taxonomy}][]`&&input.value===value)input.checked=false;
}
};
const clearFilters=()=>{
form.querySelectorAll('input[type="checkbox"]').forEach(input=>input.checked=false);
form.querySelectorAll('input[type="number"]').forEach(input=>input.value='');
const order=document.querySelector('[name="orderby"][form="kh-shop-filter-form"]');
if(order)order.value=config.defaultOrder||'menu_order';
setVehicle('0');
loadProducts(1);
};

form.addEventListener('submit',event=>{event.preventDefault();loadProducts(1);closeFilters();});
form.addEventListener('change',event=>{
if(event.target.matches('[type="checkbox"],select'))loadProducts(1);
});
form.addEventListener('input',event=>{
if(!event.target.matches('input[type="number"]'))return;
window.clearTimeout(debounceTimer);debounceTimer=window.setTimeout(()=>loadProducts(1),450);
});
document.querySelector('[name="orderby"][form="kh-shop-filter-form"]')?.addEventListener('change',()=>loadProducts(1));
document.addEventListener('click',event=>{
const pageLink=event.target.closest('[data-kh-page]');
if(pageLink){event.preventDefault();loadProducts(Number(pageLink.dataset.khPage)||1);window.scrollTo({top:region.getBoundingClientRect().top+window.scrollY-100,behavior:'smooth'});return;}
const chip=event.target.closest('[data-filter-key]');
if(chip){event.preventDefault();setFilterValue(chip.dataset.filterKey,chip.dataset.filterValue,chip.dataset.filterTaxonomy||'');loadProducts(1);return;}
if(event.target.closest('[data-kh-clear-filters]')){event.preventDefault();clearFilters();if(filterMobileQuery.matches)closeFilters();return;}
const filterTrigger=event.target.closest('[data-kh-open-filters]');
if(filterTrigger){event.preventDefault();openFilters(filterTrigger);return;}
if(event.target.closest('[data-kh-close-filters]')){event.preventDefault();closeFilters();return;}
const vehicleTrigger=event.target.closest('[data-kh-open-vehicles]');
if(vehicleTrigger){
event.preventDefault();openFilters(vehicleTrigger);vehicleTree?.querySelector('h3')?.focus();
}
});
function setFilterSidebarMode(){
if(!sidebar)return;
if(filterMobileQuery.matches){
if(!sidebar.classList.contains('is-open')){sidebar.setAttribute('aria-hidden','true');sidebar.setAttribute('inert','');}
return;
}
sidebar.classList.remove('is-open');
sidebar.removeAttribute('role');sidebar.removeAttribute('aria-modal');sidebar.removeAttribute('aria-hidden');sidebar.removeAttribute('inert');
document.documentElement.classList.remove('kh-filters-open');document.body.classList.remove('kh-filters-open');
document.body.style.removeProperty('--kh-archive-scroll-y');
if(backdrop)backdrop.hidden=true;
document.querySelectorAll('[data-kh-open-filters]').forEach(button=>button.setAttribute('aria-expanded','false'));
}
function openFilters(trigger){
if(!sidebar||!filterMobileQuery.matches)return;
lastFilterTrigger=trigger||document.activeElement;
archiveScrollY=window.scrollY||document.documentElement.scrollTop||0;
document.body.style.setProperty('--kh-archive-scroll-y',`${-archiveScrollY}px`);
sidebar.classList.add('is-open');sidebar.removeAttribute('inert');sidebar.setAttribute('aria-hidden','false');sidebar.setAttribute('role','dialog');sidebar.setAttribute('aria-modal','true');
document.documentElement.classList.add('kh-filters-open');document.body.classList.add('kh-filters-open');
if(backdrop)backdrop.hidden=false;
document.querySelectorAll('[data-kh-open-filters]').forEach(button=>button.setAttribute('aria-expanded','true'));
sidebar.querySelector('[data-kh-close-filters]')?.focus({preventScroll:true});
}
function closeFilters(restoreFocus=true){
if(!sidebar)return;
const wasOpen=sidebar.classList.contains('is-open');
sidebar.classList.remove('is-open');document.documentElement.classList.remove('kh-filters-open');document.body.classList.remove('kh-filters-open');
document.body.style.removeProperty('--kh-archive-scroll-y');
if(backdrop)backdrop.hidden=true;
document.querySelectorAll('[data-kh-open-filters]').forEach(button=>button.setAttribute('aria-expanded','false'));
sidebar.removeAttribute('role');sidebar.removeAttribute('aria-modal');
if(filterMobileQuery.matches){sidebar.setAttribute('aria-hidden','true');sidebar.setAttribute('inert','');}
else{sidebar.removeAttribute('aria-hidden');sidebar.removeAttribute('inert');}
if(wasOpen){window.scrollTo(0,archiveScrollY);if(restoreFocus&&lastFilterTrigger?.isConnected)lastFilterTrigger.focus({preventScroll:true});}
lastFilterTrigger=null;
}
function trapFilterFocus(event){
if(!filterMobileQuery.matches||!sidebar?.classList.contains('is-open')||event.key!=='Tab')return;
const focusable=[...sidebar.querySelectorAll('a[href],button:not(:disabled),input:not(:disabled),select:not(:disabled),summary,[tabindex]:not([tabindex="-1"])')].filter(node=>node.getClientRects().length&&!node.closest('[hidden],[inert]'));
if(!focusable.length)return;
const first=focusable[0],last=focusable[focusable.length-1];
if(event.shiftKey&&document.activeElement===first){event.preventDefault();last.focus();}
else if(!event.shiftKey&&document.activeElement===last){event.preventDefault();first.focus();}
}
document.addEventListener('keydown',event=>{
if(!sidebar?.classList.contains('is-open'))return;
trapFilterFocus(event);
if(event.key==='Escape'){event.preventDefault();event.stopPropagation();closeFilters();}
});
const onFilterBreakpointChange=()=>{closeFilters(false);setFilterSidebarMode();};
if(typeof filterMobileQuery.addEventListener==='function')filterMobileQuery.addEventListener('change',onFilterBreakpointChange);
else filterMobileQuery.addListener(onFilterBreakpointChange);
setFilterSidebarMode();
window.addEventListener('popstate',event=>{syncFiltersFromUrl();loadProducts(event.state?.khaghaniPage||config.initialPage||1,{history:'none'});});
function syncFiltersFromUrl(){
const params=new URLSearchParams(window.location.search);
for(const input of form.querySelectorAll('input[type="checkbox"]')){
const name=input.name;
let values=[];
if(name==='f_cat[]'||name==='f_stock[]')values=[...params.getAll(name),...(params.get(name.slice(0,-2))||'').split(',')];
else if(name==='f_sale[]'||name==='f_sale')values=[...(params.getAll('f_sale[]')),...(params.getAll('f_sale'))];
else{const match=name.match(/^f_attr\[([^\]]+)\]\[\]$/);if(match){values=params.getAll(`f_attr[${match[1]}][]`);if(!values.length)values=(params.get(`f_attr[${match[1]}]`)||'').split(',');}}
input.checked=values.includes(input.value)||(name.startsWith('f_sale')&&values.length>0);
}
for(const key of ['min_price','max_price']){const input=form.elements.namedItem(key);if(input)input.value=params.get(key)||'';}
if(params.has('vehicle')||form.querySelector('[name="vehicle"]'))setVehicle(params.get('vehicle')??initialVehicle);
const order=document.querySelector('[name="orderby"][form="kh-shop-filter-form"]');if(order)order.value=params.get('orderby')||config.defaultOrder||'menu_order';
}

async function loadVehicleChildren(parent,select,placeholder){
const status=select.closest('[data-kh-vehicle-selector]')?.querySelector('[data-kh-vehicle-status]');
select.replaceChildren(new Option(placeholder,''));select.disabled=true;
if(!parent)return [];
if(status)status.textContent=config.vehicleLoading;
try{
const url=new URL(config.vehicleTermsUrl||'',window.location.origin);url.searchParams.set('parent',parent);
const response=await fetch(url,{credentials:'same-origin'});if(!response.ok)throw new Error(config.vehicleError);
const terms=await response.json();
for(const term of terms)select.add(new Option(term.name,String(term.id)));
select.disabled=terms.length===0;
if(status)status.textContent=terms.length?'':config.vehicleEmpty;
return terms;
}catch(error){if(status)status.textContent=error.message;return [];}
}
document.querySelectorAll('[data-kh-vehicle-selector]').forEach(selector=>{
const brand=selector.querySelector('[data-kh-vehicle-brand]');
const model=selector.querySelector('[data-kh-vehicle-model]');
const generation=selector.querySelector('[data-kh-vehicle-generation]');
const generationWrap=selector.querySelector('[data-kh-generation-wrap]');
const finalButton=selector.querySelector('[data-kh-vehicle-submit]');
const status=selector.querySelector('[data-kh-vehicle-status]');
const stepButton=selector.querySelector('[data-kh-vehicle-step]');
const updateFinal=()=>{
const selected=Number(generation?.value)||Number(model?.value)||0;
if(finalButton){finalButton.value=String(selected);finalButton.disabled=!selected;}
if(stepButton)stepButton.hidden=true;
};
const updateGenerations=async(modelId,selected='')=>{
if(!generation||!generationWrap)return;
const terms=await loadVehicleChildren(modelId,generation,config.vehicleGenerations);
generationWrap.hidden=!terms.length;generation.disabled=!terms.length;
if(selected&&terms.some(term=>String(term.id)===String(selected)))generation.value=selected;
updateFinal();
};
brand?.addEventListener('change',async()=>{
model?.replaceChildren(new Option(config.vehicleModel,''));if(model)model.disabled=true;
if(generation){generation.replaceChildren(new Option(config.vehicleGenerations,''));generation.disabled=true;}
if(generationWrap)generationWrap.hidden=true;
if(brand.value)await loadVehicleChildren(brand.value,model,config.vehicleModel);
if(model)model.disabled=!model.options.length||!brand.value;
updateFinal();
});
model?.addEventListener('change',()=>updateGenerations(model.value));
generation?.addEventListener('change',updateFinal);
updateFinal();
});
})();
