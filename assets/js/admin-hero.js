jQuery(function($){
const list=$('.khaghani-brand-sortable');

function addBrand(checkbox){
const id=checkbox.value;
if(list.find('[data-id="'+id+'"]').length)return;

const name=checkbox.closest('label').textContent.trim();
const li=$('<li>',{ 'data-id':id });

li.append($('<span>').text(name));
li.append($('<button>',{type:'button',class:'button khaghani-brand-up','aria-label':'انتقال به بالا',text:'↑'}));
li.append($('<button>',{type:'button',class:'button khaghani-brand-down','aria-label':'انتقال به پایین',text:'↓'}));
li.append($('<button>',{type:'button',class:'button khaghani-brand-remove',text:'حذف'}));
li.append($('<input>',{type:'hidden',name:'khaghani_options[hero][brands][]',value:id}));
list.append(li);
}

$('.khaghani-brand-check').on('change',function(){
if(this.checked)addBrand(this);
else list.find('[data-id="'+this.value+'"]').remove();
});

list.on('click','.khaghani-brand-up',function(){
const item=$(this).closest('li'),prev=item.prev();
if(prev.length){item.insertBefore(prev);this.focus();}
});

list.on('click','.khaghani-brand-down',function(){
const item=$(this).closest('li'),next=item.next();
if(next.length){item.insertAfter(next);this.focus();}
});

list.on('click','.khaghani-brand-remove',function(){
const item=$(this).closest('li');
$('.khaghani-brand-check[value="'+item.data('id')+'"]').prop('checked',false).trigger('focus');
item.remove();
});
});
