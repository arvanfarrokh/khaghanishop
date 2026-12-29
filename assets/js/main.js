(()=>{
function toggleFaq(header){
const item=header?.parentElement;
const body=item?.querySelector('.faq-body');
if(!item||!body)return;
const wasOpen=item.classList.contains('active');
document.querySelectorAll('.faq-item').forEach(row=>{
row.classList.remove('active');
row.querySelector('.faq-header')?.setAttribute('aria-expanded','false');
const content=row.querySelector('.faq-body');
if(content){content.style.maxHeight=null;content.setAttribute('aria-hidden','true');}
});
if(!wasOpen){
item.classList.add('active');
header.setAttribute('aria-expanded','true');
body.setAttribute('aria-hidden','false');
body.style.maxHeight=body.scrollHeight+'px';
}
}
window.toggleFaq=toggleFaq;
window.addEventListener('resize',()=>{
document.querySelectorAll('.faq-item.active .faq-body').forEach(body=>{
body.style.maxHeight=body.scrollHeight+'px';
});
});
})();
