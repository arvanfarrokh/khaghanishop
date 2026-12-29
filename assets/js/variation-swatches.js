(()=>{
const sync=control=>{
const select=control.querySelector('select');
if(!select)return;
control.querySelectorAll('[data-kh-swatch]').forEach(button=>{
const option=[...select.options].find(item=>item.value===button.dataset.value);
button.setAttribute('aria-pressed',button.dataset.value===select.value?'true':'false');
button.disabled=!option||option.disabled;
});
};
document.addEventListener('click',event=>{
const button=event.target.closest('[data-kh-swatch]');
if(!button)return;
const control=button.closest('[data-kh-variation-control]');
const select=control?.querySelector('select');
if(!select||button.disabled)return;
select.value=button.dataset.value;
select.dispatchEvent(new Event('change',{bubbles:true}));
sync(control);
});
document.querySelectorAll('[data-kh-variation-control]').forEach(control=>{
const select=control.querySelector('select');
select?.addEventListener('change',()=>sync(control));
sync(control);
});
if(window.jQuery)window.jQuery('form.variations_form').on('woocommerce_update_variation_values found_variation reset_data',function(){
this.querySelectorAll('[data-kh-variation-control]').forEach(sync);
});
})();
