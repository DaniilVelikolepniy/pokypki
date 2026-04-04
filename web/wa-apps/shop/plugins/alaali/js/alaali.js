/**
 * @author Nikolay Ivanov <megazubr@gmail.com>
 */

$(document).ready(function () {
    
    $.extend($.expr[":"], {
        "containsNoCase": function(elem, i, match, array) {
        return (elem.textContent || elem.innerText || "").toLowerCase().indexOf((match[3] || "").toLowerCase()) >= 0;
        }
    });
    
    $('#alaali-filter').keyup(function(){
        searchFeatures($(this));
    }).change(function(){
        searchFeatures($(this));
    });
    
    function searchFeatures(str){
        var globalTimeout = null;
        if (globalTimeout !== null) {
            clearTimeout(globalTimeout);
        }
        globalTimeout = setTimeout(function() {
            globalTimeout = null;

                var v = str.val();
                if ( v.length < 2){
                    $('.alaali-page .feature').show();
                } else {
                    $('.alaali-page .feature').hide();
                    $('.alaali-page').find('.feature-name:containsNoCase('+v+')').each( function (){
                        $(this).closest('.feature').show();
                    });
                }
                
                
        }, 500);

    }
    
    $('.alaali-page').on('click','.feature-visible-trigger', function () {
        
        var self = $(this);
        var feature_block = self.closest('.feature');
        var animated_block = feature_block.find('.hidden-block');
        
        function saveViewtrigger(fcode, viewtrigger){
            var data = {fcode: fcode, viewtrigger: viewtrigger};
            var product_id = feature_block.data('productid');
            if (typeof product_id !== 'undefined') { data.product_id = product_id; }

            var service_id = feature_block.data('serviceid');
            if (typeof service_id !== 'undefined') { data.service_id = service_id; }
            
            $.post("?plugin=alaali&action=changeviewtrigger", data, function(r) {
                if ( viewtrigger === 1 && alaali_ajax == 1){
                    if (animated_block.find('.values').hasClass('ajax-received')){
                        return;
                    }
                    //тут ajax-запрос получения данных для блока значений характеристики 
                    animated_block.find('.values').html('<i class="icon16 loading"></i>');
                    $.post("?plugin=alaali&action=ajaxvalues", data, function(resp) {
                        if (typeof resp.data.html !== 'undefined'){
                            animated_block.find('.values').html(resp.data.html);
                            animated_block.find('.values').addClass('ajax-received');
                            animated_block.find('.values .value .dragupload').each(function () {
                                alaali_dragAndDrop($(this));
                            });
                        } else {
                            animated_block.find('.values').html("<div class=error>Значения отсутсвуют</div>");
                        }
                    });
                }
                if (r.errors){
                    $.each(r.errors, function(id, err) {
                        console.log(err);
                    });
                }
            });
        }
        
        if ( self.hasClass('show') ){
            animated_block.hide();
            self.removeClass('show').text("+");
            if (typeof feature_block.data('serviceid') !== "undefined"){
                saveViewtrigger("serviceid_"+feature_block.data('serviceid'), 0);
            } else {
                saveViewtrigger(feature_block.data('code'), 0);
            }
        } else {
            animated_block.show();
            self.addClass('show').text("-");
            if (typeof feature_block.data('serviceid') !== "undefined"){
                saveViewtrigger("serviceid_"+feature_block.data('serviceid'), 1);
            } else {
                saveViewtrigger(feature_block.data('code'), 1);
            }
        }

    });
    
    $('.alaali-page').on('click','.delete input', function () {
        var obj=$(this);
        var value = obj.closest('.value');
        obj.find('.loading, .error').remove();
        
        var img_name = value.find('.value-image').data('imgname');
        var data = { img_name: img_name };
        
        var product_id = obj.closest('.feature').data('productid');
        if (typeof product_id !== 'undefined') {
            data.product_id = product_id;
        }
        
        var service_id = obj.closest('.feature').data('serviceid');
        if (typeof service_id !== 'undefined') {
            data.service_id = service_id;
        }
        obj.find('.value-name').after('<i class="icon16 loading"></i>');
        $.post('?plugin=alaali&action=deleteimg', data, function (response) {
            if( response.status === 'ok' ) {
                var new_html = '<div class="dragupload" data-name="'+img_name+'"><div class="value-name">'+value.find('.value-name').text()+'</div><div class="hint">Нажмите или перетащите изображение сюда</div><input type="file" name="'+img_name+'"><input type="submit" value="Загрузить"></div>';
                setTimeout(function () {
                    value.find('.value-image').html(new_html);
                    value.removeClass('ready');
                    value.find('.delete').remove();
                    alaali_dragAndDrop(value.find('.dragupload'));
                },100);
            }
            if ( response.status === 'fail') {
                value.find('.value-name').after('<span class="error">Ошибка удаления изображения</span>').fadeOut(5000);
            }
        }, "json");    
    });

    //prevent "Maximum call stack size exceeded" on click upper element
    $('.alaali-page').on("click", "input[type=file]", function (e) {
        e.stopPropagation();
    });
    $('.alaali-page').on("click", ".dragupload", function (e) {
        $(this).find('input[type=file]').trigger("click");
    });

    $('.alaali-page').on("change", "input[type=file]", function (e) {
        var dragupload = $(this).closest('.dragupload');
        var formdata = new FormData;
        formdata.append($(this).attr('name'), $(this).prop('files')[0]);
        var product_id = $(this).closest('.feature').data('productid');
        if (typeof product_id !== 'undefined') { formdata.append("product_id", product_id) }

        var service_id = $(this).closest('.feature').data('serviceid');
        if (typeof service_id !== 'undefined') { formdata.append("service_id", service_id) }
        $.ajax({
            url: '?plugin=alaali&action=uploadimgajax',
            data: formdata,
            processData: false,
            contentType: false,
            type: 'POST',
            success: function(response){
                dragupload.find('.loading, .error').remove();
                if (response.status == "ok"){
                    var value = dragupload.closest('.value');

                    var img_name = dragupload.data('name');
                    var value_name = dragupload.find('.value-name').text();
                    var now = new Date();
                    var new_html = "<div class='value-name'>"+value_name+"</div><a href='"+response.data.filename+"' target='new'><img src='"+response.data.filename+"?atime="+now.getTime()+"' title='"+value_name+"' class='image'></a><div class='delete'><input type='button' class='button red' value='удалить'/></div>";
                    setTimeout(function () {
                        value.find('.value-image').html(new_html);
                        value.addClass('ready');
                    }, 100);
                } else {
                    dragupload.find('.value-name').after('<span class="error">Ошибка загрузки</span>');
                    dragupload.find('.error').fadeOut(5000);
                }
            }
        });
    });

    alaali_dragAndDrop();

    function alaali_dragAndDrop(elem){
        
        if (typeof elem  !== "undefined"){
            elem.find('input[type=file],input[type=submit]').hide();
            dad_init(elem);
        } else {
            $('.alaali-page .dragupload').each(function (e) {
                var self = $(this);
                $(this).find('input[type=file],input[type=submit]').hide();
                dad_init($(this));
            });
        }
        
        function dad_init(elem) {
            var dropZone = elem;
            dropZone.off();
            
            dropZone[0].ondragover = function() {
                dropZone.addClass('hover');
                dropZone[0].ondrop = function(event) {
                    if (typeof(window.FileReader) === 'undefined') {
                        dropZone.text('Не поддерживается браузером!');
                        dropZone.addClass('error');
                        return false;
                    }
                    event.preventDefault();
                    var file = event.dataTransfer.files[0];
                    var filename = dropZone.data('name');
                    file.newname=filename;
                    var formdata = new FormData();
                    formdata.append(file.newname,file);
                    if (typeof dropZone.closest('.feature').data('productid') !== 'undefined') {
                        formdata.append("product_id",dropZone.closest('.feature').data('productid'));
                    }
                    if (typeof(dropZone.closest('.feature').data('serviceid')) !== 'undefined') {
                        formdata.append("service_id",dropZone.closest('.feature').data('serviceid'));
                    }
                    dropZone.find('.value-name').after('<i class="icon16 loading"></i>');
                    $.ajax({
                        url: '?plugin=alaali&action=uploadimgajax',
                        data: formdata,
                        processData: false,
                        contentType: false,
                        type: 'POST',
                        success: function(response){
                            dropZone.find('.loading, .error').remove();
                            if (response.status == "ok"){
                                var value = dropZone.closest('.value');
                                
                                var img_name = dropZone.data('name');
                                var value_name = dropZone.find('.value-name').text();
                                var now = new Date();
                                var new_html = "<div class='value-name'>"+value_name+"</div><a href='"+response.data.filename+"' target='new'><img src='"+response.data.filename+"?atime="+now.getTime()+"' title='"+value_name+"' class='image'></a><div class='delete'><input type='button' class='button red' value='удалить'/></div>";
                                setTimeout(function () {
                                    value.find('.value-image').html(new_html);
                                    value.addClass('ready');
                                }, 100);
                            } else {
                                dropZone.find('.value-name').after('<span class="error">Ошибка загрузки</span>');
                                dropZone.find('.error').fadeOut(5000);
                            }
                        }
                    });
                };
                return false;
            };

            dropZone[0].ondragleave = function() {
                dropZone.removeClass('hover');
                return false;
            };
            
            return false;
        }
    }

});

