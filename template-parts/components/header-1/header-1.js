(()=>{
const header=document.querySelector('.site-header-1');
if(!header)return;

const nav=header.querySelector('.site-nav');
const menu=nav?.querySelector('.nav-list');
const navToggle=header.querySelector('[data-kh-nav-toggle]');
const navClose=nav?.querySelector('[data-kh-nav-close]');
const mobileQuery=window.matchMedia('(max-width: 900px)');
const shopActions=header.querySelector('[data-kh-header-shop-actions]');
const actionsSlot=nav?.querySelector('[data-kh-nav-actions-slot]');
const shopActionsMarker=shopActions&&actionsSlot?document.createComment('khaghani-header-slot'):null;
if(shopActionsMarker)shopActions.before(shopActionsMarker);
if(nav&&!mobileQuery.matches){nav.removeAttribute('inert');nav.setAttribute('aria-hidden','false');}

function moveShopActions(){
if(!shopActionsMarker)return;
if(mobileQuery.matches)actionsSlot.append(shopActions);
else shopActionsMarker.after(shopActions);
}
moveShopActions();

const desktopQuery=window.matchMedia('(min-width: 901px)');
const menuPairs=[];

function setSubmenu(item,button,open){
const submenu=item.querySelector(':scope > .sub-menu');
if(open&&item.parentElement){
[...item.parentElement.children].forEach(sibling=>{
if(sibling!==item&&sibling.matches('li'))setSubtreeClosed(sibling);
});
}
item.classList.toggle('is-submenu-open',open);
button?.setAttribute('aria-expanded',String(open));
if(submenu){
if(open){submenu.removeAttribute('inert');submenu.setAttribute('aria-hidden','false');}
else{submenu.setAttribute('inert','');submenu.setAttribute('aria-hidden','true');}
}
if(!open)item.querySelectorAll('.is-submenu-open').forEach(child=>setSubtreeClosed(child));
}

function setSubtreeClosed(item){
item.classList.remove('is-submenu-open');
item.querySelector(':scope > .kh-submenu-toggle')?.setAttribute('aria-expanded','false');
const submenu=item.querySelector(':scope > .sub-menu');
if(submenu){submenu.setAttribute('inert','');submenu.setAttribute('aria-hidden','true');}
item.querySelectorAll('.is-submenu-open').forEach(child=>{
child.classList.remove('is-submenu-open');
child.querySelector(':scope > .kh-submenu-toggle')?.setAttribute('aria-expanded','false');
});
}

function closeSubmenus(){menu?.querySelectorAll('li.is-submenu-open').forEach(setSubtreeClosed);}

if(menu){
menu.querySelectorAll('li.menu-item-has-children').forEach((item,index)=>{
const link=item.querySelector(':scope > a');
const submenu=item.querySelector(':scope > .sub-menu');
let toggle=item.querySelector(':scope > .kh-submenu-toggle');
if(!submenu&&!toggle?.dataset.khMegaPanel)return;
if(submenu&&!submenu.id){
const safeId=(item.id||`item-${index+1}`).replace(/[^a-zA-Z0-9_-]/g,'');
submenu.id=`khaghani-submenu-${safeId}`;
}
if(!toggle&&link){
toggle=document.createElement('button');
toggle.type='button';
toggle.className='kh-submenu-toggle';
toggle.setAttribute('aria-label',`نمایش زیرمنوی ${link.textContent.trim()}`);
toggle.innerHTML='<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>';
link.after(toggle);
}
if(!toggle)return;
const panelId=toggle.dataset.khMegaPanel;
toggle.setAttribute('aria-controls',panelId&&desktopQuery.matches?panelId:(submenu?.id||panelId));
toggle.hidden=!submenu&&!desktopQuery.matches;
toggle.setAttribute('aria-expanded','false');
submenu?.setAttribute('aria-hidden','true');
submenu?.setAttribute('inert','');

let pair=null;
if(panelId){
const panel=document.getElementById(panelId);
if(panel){
pair={item,trigger:toggle,panel,tabs:[...panel.querySelectorAll('[data-kh-mega-tab]')],activeTab:null,closeTimer:0,animationFrame:0,suppressFocusOpen:false};
pair.activeTab=pair.tabs.find(tab=>tab.getAttribute('aria-selected')==='true')||pair.tabs[0]||null;
menuPairs.push(pair);
}
}

toggle.addEventListener('click',()=>{
if(pair&&desktopQuery.matches){setPanel(pair,!panelIsOpen(pair));return;}
if(submenu)setSubmenu(item,toggle,!item.classList.contains('is-submenu-open'));
});

if(pair){
toggle.addEventListener('keydown',event=>{
if(!desktopQuery.matches||event.key!=='ArrowDown')return;
event.preventDefault();
setPanel(pair,true);
(pair.activeTab||pair.panel.querySelector('a'))?.focus({preventScroll:true});
});
item.addEventListener('pointerenter',event=>{
if(!desktopQuery.matches||event.pointerType==='touch')return;
setPanel(pair,true);
});
item.addEventListener('pointerleave',event=>{
if(!desktopQuery.matches||event.pointerType==='touch')return;
schedulePanelClose(pair);
});
item.addEventListener('focusin',()=>{if(desktopQuery.matches&&!pair.suppressFocusOpen)setPanel(pair,true);});
item.addEventListener('focusout',()=>window.setTimeout(()=>{
if(!pair.panel.contains(document.activeElement)&&!pair.item.contains(document.activeElement)&&!pair.item.matches(':hover')&&!pair.panel.matches(':hover'))setPanel(pair,false);
},0));
pair.panel.addEventListener('pointerenter',()=>clearPanelTimer(pair));
pair.panel.addEventListener('pointerleave',()=>{if(desktopQuery.matches)schedulePanelClose(pair);});
pair.panel.addEventListener('focusout',()=>window.setTimeout(()=>{
if(!pair.panel.contains(document.activeElement)&&!pair.item.contains(document.activeElement)&&!pair.item.matches(':hover')&&!pair.panel.matches(':hover'))setPanel(pair,false);
},0));
pair.panel.addEventListener('pointerover',event=>{
const tab=event.target instanceof Element?event.target.closest('[data-kh-mega-tab]'):null;
if(tab&&pair.panel.contains(tab))selectTab(pair,tab);
});
pair.panel.addEventListener('focusin',event=>{
const tab=event.target instanceof Element?event.target.closest('[data-kh-mega-tab]'):null;
if(tab)selectTab(pair,tab);
});
pair.panel.addEventListener('click',event=>{
const tab=event.target instanceof Element?event.target.closest('[data-kh-mega-tab]'):null;
if(tab)selectTab(pair,tab);
});
pair.panel.addEventListener('keydown',event=>handleTabKeys(pair,event));
}
});
}

function panelIsOpen(pair){return pair.panel.getAttribute('aria-hidden')==='false';}
function clearPanelTimer(pair){if(pair.closeTimer){window.clearTimeout(pair.closeTimer);pair.closeTimer=0;}}
function schedulePanelClose(pair){
clearPanelTimer(pair);
pair.closeTimer=window.setTimeout(()=>{
pair.closeTimer=0;
if(!pair.item.matches(':hover')&&!pair.panel.matches(':hover')&&!pair.item.contains(document.activeElement)&&!pair.panel.contains(document.activeElement))setPanel(pair,false);
},180);
}
function setPanel(pair,open,returnFocus=false){
clearPanelTimer(pair);
if(open){
menuPairs.forEach(other=>{if(other!==pair&&panelIsOpen(other))setPanel(other,false);});
pair.panel.hidden=false;
pair.panel.removeAttribute('inert');
pair.panel.setAttribute('aria-hidden','false');
pair.trigger.setAttribute('aria-expanded','true');
pair.item.classList.add('is-mega-open');
if(pair.animationFrame)window.cancelAnimationFrame(pair.animationFrame);
pair.animationFrame=window.requestAnimationFrame(()=>{pair.animationFrame=0;if(panelIsOpen(pair))pair.panel.classList.add('is-open');});
return;
}
if(!panelIsOpen(pair))return;
pair.trigger.setAttribute('aria-expanded','false');
pair.item.classList.remove('is-mega-open');
pair.panel.setAttribute('aria-hidden','true');
pair.panel.setAttribute('inert','');
pair.panel.classList.remove('is-open');
if(pair.animationFrame){window.cancelAnimationFrame(pair.animationFrame);pair.animationFrame=0;}
window.setTimeout(()=>{if(!panelIsOpen(pair))pair.panel.hidden=true;},230);
if(returnFocus){
pair.suppressFocusOpen=true;
pair.trigger.focus({preventScroll:true});
window.setTimeout(()=>{pair.suppressFocusOpen=false;},0);
}
}
function selectTab(pair,tab){
if(pair.activeTab===tab)return;
const nextPanelId=tab.getAttribute('aria-controls');
const nextPanel=nextPanelId?document.getElementById(nextPanelId):null;
if(!nextPanel)return;
if(pair.activeTab){
pair.activeTab.classList.remove('is-active');
pair.activeTab.setAttribute('aria-selected','false');
pair.activeTab.setAttribute('tabindex','-1');
const oldPanel=document.getElementById(pair.activeTab.getAttribute('aria-controls'));
if(oldPanel){oldPanel.hidden=true;oldPanel.setAttribute('inert','');}
}
tab.classList.add('is-active');
tab.setAttribute('aria-selected','true');
tab.setAttribute('tabindex','0');
nextPanel.hidden=false;
nextPanel.removeAttribute('inert');
pair.activeTab=tab;
}
function handleTabKeys(pair,event){
const tab=event.target instanceof Element?event.target.closest('[data-kh-mega-tab]'):null;
if(!tab||!pair.tabs.length)return;
const index=pair.tabs.indexOf(tab);
let next=index;
if(event.key==='ArrowDown')next=(index+1)%pair.tabs.length;
else if(event.key==='ArrowUp')next=(index-1+pair.tabs.length)%pair.tabs.length;
else if(event.key==='Home')next=0;
else if(event.key==='End')next=pair.tabs.length-1;
else return;
event.preventDefault();
pair.tabs[next].focus();
selectTab(pair,pair.tabs[next]);
}

function openMobileNav(){
if(!nav||!navToggle)return;
nav.classList.add('is-open');
nav.removeAttribute('inert');
nav.setAttribute('aria-hidden','false');
navToggle.setAttribute('aria-expanded','true');
navToggle.setAttribute('aria-label','بستن منوی اصلی');
document.documentElement.classList.add('kh-mobile-nav-open');
document.body.classList.add('kh-mobile-nav-open');
navClose?.focus({preventScroll:true});
}
function closeMobileNav(returnFocus=false){
if(!nav||!navToggle)return;
nav.classList.remove('is-open');
nav.setAttribute('aria-hidden','true');
nav.setAttribute('inert','');
navToggle.setAttribute('aria-expanded','false');
navToggle.setAttribute('aria-label','باز کردن منوی اصلی');
document.documentElement.classList.remove('kh-mobile-nav-open');
document.body.classList.remove('kh-mobile-nav-open');
closeSubmenus();
if(returnFocus)navToggle.focus({preventScroll:true});
}
navToggle?.addEventListener('click',()=>{
if(navToggle.getAttribute('aria-expanded')==='true')closeMobileNav();
else openMobileNav();
});
navClose?.addEventListener('click',()=>closeMobileNav(true));
nav?.addEventListener('click',event=>{if(event.target===nav)closeMobileNav(true);});
actionsSlot?.addEventListener('click',event=>{
if(!mobileQuery.matches||event.defaultPrevented||event.button!==0||event.metaKey||event.ctrlKey||event.shiftKey||event.altKey)return;
const link=event.target instanceof Element?event.target.closest('a[href]'):null;
if(link)closeMobileNav(true);
});
menu?.addEventListener('click',event=>{
const link=event.target instanceof Element?event.target.closest('a'):null;
if(link&&mobileQuery.matches)closeMobileNav();
});

function trapMobileFocus(event){
if(!mobileQuery.matches||!nav?.classList.contains('is-open')||event.key!=='Tab')return;
const focusable=[...nav.querySelectorAll('a[href],button:not(:disabled),input:not(:disabled),select:not(:disabled),[tabindex]:not([tabindex="-1"])')].filter(node=>node.getClientRects().length&&!node.closest('[hidden],[inert]'));
if(!focusable.length)return;
const first=focusable[0];
const last=focusable[focusable.length-1];
if(event.shiftKey&&document.activeElement===first){event.preventDefault();last.focus();}
else if(!event.shiftKey&&document.activeElement===last){event.preventDefault();first.focus();}
}

function onBreakpointChange(){
moveShopActions();
if(!mobileQuery.matches){
nav?.classList.remove('is-open');
nav?.removeAttribute('inert');
nav?.setAttribute('aria-hidden','false');
navToggle?.setAttribute('aria-expanded','false');
navToggle?.setAttribute('aria-label','باز کردن منوی اصلی');
document.documentElement.classList.remove('kh-mobile-nav-open');
document.body.classList.remove('kh-mobile-nav-open');
}else if(nav&&!nav.classList.contains('is-open')){
nav.setAttribute('aria-hidden','true');
nav.setAttribute('inert','');
}
closeSubmenus();
menuPairs.forEach(pair=>{
const submenu=pair.item.querySelector(':scope > .sub-menu');
pair.trigger.setAttribute('aria-controls',desktopQuery.matches?pair.panel.id:(submenu?.id||pair.panel.id));
pair.trigger.hidden=!desktopQuery.matches&&!submenu;
if(!desktopQuery.matches)setPanel(pair,false);
});
}
if(typeof mobileQuery.addEventListener==='function')mobileQuery.addEventListener('change',onBreakpointChange);
else mobileQuery.addListener(onBreakpointChange);

document.addEventListener('keydown',event=>{
trapMobileFocus(event);
if(event.key!=='Escape')return;
if(nav?.classList.contains('is-open')){event.preventDefault();event.stopPropagation();closeMobileNav(true);return;}
const openPair=menuPairs.find(panelIsOpen);
if(openPair){event.preventDefault();event.stopPropagation();setPanel(openPair,false,true);}
},true);
document.addEventListener('click',event=>{
if(!desktopQuery.matches)return;
menuPairs.forEach(pair=>{
if(panelIsOpen(pair)&&!pair.item.contains(event.target)&&!pair.panel.contains(event.target))setPanel(pair,false);
});
});

const dialog=header.querySelector('[data-kh-location-dialog]');
const locationTrigger=header.querySelector('[data-kh-location-open]');
const locationItems=[...(dialog?.querySelectorAll('[data-kh-location-item]')||[])];
const locationStatus=dialog?.querySelector('[data-kh-location-status]');
const locationStorageKey='khaghani.selectedStoreLocation';
let selectedLocationId='';
function syncLocationSelection(id,announce){
const selected=locationItems.find(item=>item.dataset.locationId===id);
if(!selected)return false;
selectedLocationId=id;
for(const item of locationItems){
const isSelected=item===selected;
item.classList.toggle('is-selected',isSelected);
const button=item.querySelector('[data-kh-location-select]');
button?.setAttribute('aria-pressed',String(isSelected));
if(button)button.textContent=isSelected?KhaghaniHeaderText.chosen:KhaghaniHeaderText.choose;
item.querySelector('[data-kh-location-selected]')?.toggleAttribute('hidden',!isSelected);
}
const name=selected.dataset.locationName||'';
locationTrigger?.setAttribute('aria-label','نشانی انتخاب‌شده: '+name);
if(locationTrigger)locationTrigger.title='نشانی انتخاب‌شده: '+name;
if(locationStatus)locationStatus.textContent=(announce?'نشانی «':'نشانی ذخیره‌شده: «')+name+'» انتخاب شده است.';
return true;
}
try{
const storedLocationId=window.localStorage.getItem(locationStorageKey);
if(storedLocationId)syncLocationSelection(storedLocationId,false);
}catch(error){}
const closeLocation=()=>{
if(dialog?.open)dialog.close();
locationTrigger?.setAttribute('aria-expanded','false');
};
locationTrigger?.addEventListener('click',()=>{
if(!dialog)return;
if(typeof dialog.showModal==='function')dialog.showModal();
else dialog.setAttribute('open','');
locationTrigger.setAttribute('aria-expanded','true');
dialog.querySelector('[data-kh-location-close]')?.focus();
});
dialog?.querySelector('[data-kh-location-close]')?.addEventListener('click',closeLocation);
dialog?.addEventListener('click',event=>{if(event.target===dialog)closeLocation();});
dialog?.addEventListener('click',event=>{
const button=event.target.closest('[data-kh-location-select]');
if(!button)return;
const item=button.closest('[data-kh-location-item]');
if(!item||!syncLocationSelection(item.dataset.locationId,true))return;
try{window.localStorage.setItem(locationStorageKey,selectedLocationId);}catch(error){}
});
dialog?.addEventListener('close',()=>{
locationTrigger?.setAttribute('aria-expanded','false');
locationTrigger?.focus({preventScroll:true});
});
})();
