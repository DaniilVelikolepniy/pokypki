
$(function () {
    $('div.block.delskus').on('click','a', function (e) {
        var lastClicked = null;
        var skus = [];
        var p_id = $('#shop-productprofile').data('product-id');
        $.ajax({
            type: 'POST',
            url: '?plugin=delskus&action=get',
            data: {product_id: p_id},
            dataType: 'json',
            async:false,
            success: function (response) {
                skus = response.data.skus;
            }
        });
        var i = 0, html="<table id='delskus-table'>";
        html += "<tr class='header'>";
        html += "<td class='delskus-checkbox'><input type='checkbox' class='selectall-real' title='Выбрать все реальные'>";
        html += "    <input type='checkbox' class='selectall-virtual ' title='Выбрать все виртуальные'></td>";
        html += "<td class='delskus-sku'><span>Артикул</span></td>";
        html += "<td class='delskus-name'><span>Название артикула</span></td>";
        html += "<td class='delskus-price'><span>Цена</span></td>";
        html += "<td class='delskus-count'><span>Кол-во</span></td>";
        html += "</tr>";
        if (skus.length === 0) {
            html += "<tr><td colspan='5'>У этого товара есть только один основной артикул</td></tr>";
        }
        var index=1;
        for (i in skus) {
            if ( skus[i]['name'] === "" ){
                skus[i]['name'] = "--не задано--";
            }
            if ( skus[i]['count'] === null){
                skus[i]['count'] = '∞';
            }
            if ( skus[i]['virtual'] == 1 ) {
                html += "<tr class='sku'>";
                html += "<td class='delskus-checkbox'><input class='virtual' type='checkbox' name=sku[" + skus[i]['id'] + "] data-id='" + skus[i]['id'] + "' data-index="+index+"></td>";
                html += "<td class='delskus-sku' title='"+skus[i]['sku']+"'><span>" + skus[i]['sku'] + "</span></td>";
                html += "<td class='delskus-name'><span class='virtual' title='Виртуальный. Можно удалить через изменение характиристик в \"Выбор параметров\"'>" + skus[i]['name'] + "</span></td>";
                html += "<td class='delskus-price'><span>" + skus[i]['price'] + "</span></td>";
                html += "<td class='delskus-count'><span>" + skus[i]['count'] + "</span></td></tr>";
            } else {
                html += "<tr class='sku'>";
                html += "<td class='delskus-checkbox'><input class='real' type='checkbox' name=sku[" + skus[i]['id'] + "] data-id='" + skus[i]['id'] + "' data-index="+index+"></td>";
                html += "<td class='delskus-sku' title='"+skus[i]['sku']+"'><span>" + skus[i]['sku'] + "</span></td>";
                html += "<td class='delskus-name'><span class='real' title='Реальный'>" + skus[i]['name'] + "</span></td>";
                html += "<td class='delskus-price'><span>" + skus[i]['price'] + "</span></td>";
                html += "<td class='delskus-count'><span>" + skus[i]['count'] + "</span></td></tr>";
            }
            index++;
        }
        html += "</table>";
        
        $('.delskus .overlay-background').removeClass('hidden');
        $('.delskus.modal-window .skus-list').html(html);

        $("div.block.delskus #delskus-table").colResizable({partialRefresh: true});

        //select all real
        $('.skus-list input.selectall-real').change( function () {
            if ( $(this).is(":checked") ) {
                $('.delskus.selectall').prop('checked', true);
                $('.delskus.modal-window .skus-list input.real').each(function () {
                       $(this).prop('checked', true);
                });
                $(this).prop('title', 'Отжать все реальные');
            } else {
                $('.delskus.selectall').prop('checked', false);
                $('.delskus.modal-window .skus-list input.real').each(function () {
                    $(this).prop('checked',false);
                });
                $(this).prop('title', 'Выбрать все реальные');
            }
        });
        
        //select all virtual
        $('.skus-list input.selectall-virtual').change( function () {
            if ( $(this).is(":checked") ) {
                $('.delskus.selectall').prop('checked', true);
                $('.delskus.modal-window .skus-list input.virtual').each(function () {
                       $(this).prop('checked', true);
                });
                $(this).prop('title', 'Отжать все виртуальные');
            } else {
                $('.delskus.selectall').prop('checked', false);
                $('.delskus.modal-window .skus-list input.virtual').each(function () {
                    $(this).prop('checked',false);
                });
                $(this).prop('title', 'Выбрать все виртуальные');
            }
        });
        
        //change sku chekcbox
        $('.delskus.modal-window .skus-list tr.sku input').change( function () {
            var all_v_sel = true;
            var all_v_unsel = true;
            $('.delskus.modal-window .skus-list tr.sku input.virtual').each(function () {
                    if ( $(this).is(':checked') ) {
                        all_v_unsel = false;
                    } else {
                        all_v_sel = false;
                    }
                });
            if ( all_v_sel === true && all_v_unsel === false){
                $('.skus-list input.selectall-virtual').prop('checked', true);
            } else {
                $('.skus-list input.selectall-virtual').prop('checked', false);
            }

            var all_r_sel = true;
            var all_r_unsel = true;
            $('.delskus.modal-window .skus-list tr.sku input.real').each(function () {
                    if ( $(this).is(':checked') ) {
                        all_r_unsel = false;
                    } else {
                        all_r_sel = false;
                    }
                });
            if ( all_r_sel === true && all_r_unsel === false){
                $('.skus-list input.selectall-real').prop('checked', true);
            } else {
                $('.skus-list input.selectall-real').prop('checked', false);
            }            
        });
        
        $('.delskus.modal-window .control .cancel').click(function () {
                $('.delskus.selectall').prop('checked', false);
                $('.delskus.modal-window .skus-list tr.sku input[type=checkbox]').each(function () {
                    $(this).prop('checked',false);
                });
                $('.delskus .overlay-background').addClass('hidden');
        });
        
        $('.delskus.modal-window .control .delete').click(function () {
                $('.delskus.modal-window').append("<div class='ajaxwork'><i class='icon16 loading'></i></div>");
                var deleted_skus = [];
                $('.delskus.modal-window .skus-list tr.sku input:checked').each( function () {
                    var obj = $(this);
                    deleted_skus.push(obj.data('id'));
                });
                if (deleted_skus.length === 0 ){
                    $('.delskus.modal-window .ajaxwork').remove();
                    return false;
                }
                //предупреждение о виртуальных
                if($('.delskus.modal-window .skus-list tr.sku input.virtual:checked').length > 0){
                    var wrn_txt = "<div class='warning-window'><p>Вы собираетесь удалить 'виртуальные' артикулы, которые формирутся через 'Выбор параметров'. Сами артикулы удалятся, но выбранные характеристики так и останутся 'выбранными'. В последствии это может ввести вас в заблуждение! Пожалуйста - удаляйте виртуальные артикулы путём деселекта характеристик в 'Выборе параметров'.</p>";
                    wrn_txt += "<div class='control'><input type='button' class='button red delete-last' value='Я знаю что делаю. Удалить.' /><br/>";
                    wrn_txt += "<input type='button' class='button green cancel-wrn' value='Ой! Я ошибся. Отмена.' />";
                    wrn_txt += "</div></div>";
                    $('.delskus.modal-window').append(wrn_txt);
                    
                    $('.delskus.modal-window .warning-window input.delete-last').click( function () {
                        $.post('?plugin=delskus&action=delete', {skus: deleted_skus}, function (response) {
                            if ( response.status == 'ok' ){
                                $('.delskus.modal-window .notice').html('<span>'+response.status+'&nbsp;<i class="icon16 yes"></i></span>');
                                $('.delskus.modal-window .warning-window').remove();
                                $('.delskus.modal-window .ajaxwork').remove();
                                setTimeout(window.location.reload(), 150);
                            } else {
                                $('.delskus.modal-window .warning-window').remove();
                                $('.delskus.modal-window .ajaxwork').remove();                                
                                $('.delskus.modal-window .notice').html('<span>'+response.errors+'&nbsp;<i class="icon16 no"></i></span>');
                                setTimeout(function () {$('.delskus.modal-window .notice span').remove()}, 3000);
                            }
                        });
                    });
                    $('.delskus.modal-window .warning-window input.cancel-wrn').click( function () {
                        $('.delskus.modal-window .warning-window').remove();
                        $('.delskus.modal-window .ajaxwork').remove();
                    });
                    
                } else {
                    $.post('?plugin=delskus&action=delete', {skus: deleted_skus}, function (response) {
                        if ( response.status == 'ok' ){
                            $('.delskus.modal-window .notice').html('<span>'+response.status+'&nbsp;<i class="icon16 yes"></i></span>');
                            $('.delskus.modal-window .ajaxwork').remove();
                            setTimeout(window.location.reload(), 150);
                        } else {
                            $('.delskus.modal-window .ajaxwork').remove();                            
                            $('.delskus.modal-window .notice').html('<span>'+response.errors+'&nbsp;<i class="icon16 no"></i></span>');
                            setTimeout(function () {$('.delskus.modal-window .notice span').remove()}, 3000);
                        }                        
                    });
                }
        });
        
        $('#delskus-table tr.sku').hover( 
            function () {
                $(this).css('background-color','#f0f0f0');
            },
            function () {
                $(this).css('background-color','');
            }
        );

        $('.delskus .skus-list').on('click', '.sku input', function (e) {
            currentClicked = $(this).data('index');
            if(e.shiftKey && lastClicked !== null){
                var first = lastClicked;
                var last = currentClicked;
                var state = false;
                if ($(this).is(":checked")){
                    state = true;
                }
                if(first > last){
                    first = currentClicked;
                    last = lastClicked;
                }
                for(var i = first; i <= last; i++){
                    if (state){
                        $('.delskus .skus-list').find('input[data-index='+i+']').prop("checked", "checked");
                    } else {
                        $('.delskus .skus-list').find('input[data-index='+i+']').prop("checked", "");
                    }
                }
            }
            lastClicked = $(this).data('index');
        });
        
        /*при отжатии шифта убираем подсветку последнего нажатого*/
        $(document).keyup(function(e) {
            if(e.keyCode === 16 && lastClicked !== null){
                $('.delskus .skus-list').find('td').css('background','none');
            }
        });
        /*при нажатии шифта подсвечиваем последний нажатый*/
        $(document).keydown(function(e) {
            if(e.shiftKey && lastClicked !== null){
                $('.delskus .skus-list').find('input[data-index='+lastClicked+']').closest('td').css('background','#f0f0f0');               
            }
        });        
        e.preventDefault();
    });
});