(function($){
    'use strict';

    $(document).on('click','[data-khaghani-select-brand-image]',function(event){
        event.preventDefault();
        var field=$(this).closest('.khaghani-brand-image-field');
        var frame=wp.media({
            title:'انتخاب تصویر برند یا خودرو',
            button:{text:'استفاده از تصویر'},
            multiple:false,
            library:{type:'image'}
        });

        frame.on('select',function(){
            var attachment=frame.state().get('selection').first().toJSON();
            var preview=field.find('[data-khaghani-brand-image-preview]');
            var imageUrl=attachment.sizes&&attachment.sizes.thumbnail?attachment.sizes.thumbnail.url:attachment.url;
            field.find('input[type="hidden"]').val(attachment.id);
            preview.empty().append($('<img>',{src:imageUrl,alt:''}));
        });

        frame.open();
    });

    $(document).on('click','[data-khaghani-remove-brand-image]',function(event){
        event.preventDefault();
        var field=$(this).closest('.khaghani-brand-image-field');
        field.find('input[type="hidden"]').val('');
        field.find('[data-khaghani-brand-image-preview]').empty().append($('<span>').text('تصویری انتخاب نشده'));
    });
})(jQuery);
