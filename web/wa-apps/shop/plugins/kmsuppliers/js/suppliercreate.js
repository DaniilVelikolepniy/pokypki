"use strict";
/*global $,window*/
(function () {
    var reader_class = '{if !empty($supplier.settings.advanced.excel_class)}{$supplier.settings.advanced.excel_class}{else}PHPExcel{/if}',
        do_not_save = false,
        $form = $('#kmsuppliers-create'),
        new_supplier = '{if !isset($supplier.id)}1{/if}',
        my_first_time = true,
        init_state = $form.serialize(),
        $filename = $('input[name="supplier[filename]"]'),
        $xml_fields = $('[data-kmsupplier-scope="xml"]'),
        $xls_fields = $('[data-kmsupplier-scope="xls"]'),
        filetype = '{if empty($supplier.settings.filetype)}xls{else}{$supplier.settings.filetype}{/if}';

    var xml_xls = function (type) {
        if (type === 'xml') {
            filetype = 'xml';
            $xml_fields.show();
            $xls_fields.hide();
        } else {
            filetype = 'xls';
            $xml_fields.hide();
            $xls_fields.show();
        }
    };
    var validate = function () {
        var $ok = true;
        $('[data-kmsupplier-action-show-tab]').removeClass('error');

        $form.find('.required').each(function () {
            var $this = $(this),
                type = $this.data('kmsupplier-scope'),
                $input = $this.find('input[type="text"]');
            if ($input.val().trim() === '' && (!type || type === filetype)) {
                $input.addClass('error');
                var tab = $input.closest('[data-kmsupplier-settings-tab]').data('kmsupplier-settings-tab');
                $('[data-kmsupplier-action-show-tab="'+tab+'"]').addClass('error');
                $ok = false;
            }
        });
        return $ok;
    };
    var disableSave = function () {
        $form.find('input[type="submit"]').prop('disabled', true);
        do_not_save = true;
    };
    var enableSave = function () {
        $form.find('input[type="submit"]').prop('disabled', false);
        do_not_save = false;
    };
    var get_excel_reader_classes = function (str) {
        var name = str ? str.split('.') : false,
            ext = false;
        if (name && name.length !== undefined) {
            switch (name[name.length - 1]) {
            case 'xlsx':
            case 'xltx':
            case 'xlsm':
            case 'xltm':
                ext = 'xlsx';
                break;
            case 'xls':
            case 'xlt':
                ext = 'xls';
                break;
            case 'ods':
            case 'odt':
                ext = 'ods';
                break;
            case 'csv':
            case 'txt':
                ext = 'csv';
                break;
            case 'xml':
            case 'yml':
                ext = 'xml';
                break;
            default:
                ext = false;
                break;
            }
        }
        // if ($form.find('[name="supplier[settings][url]"]').val().trim().length && !ext) { //если есть адрес для скачивания, то предполагаем, что скачивается выбранный тип файла
        //     ext = filetype;
        // }
        disableSave();
        if (!ext && name) {
            $filename.next('p.highlighted').show();
        } else {
            $filename.next('p.highlighted').hide();
        }
        // if (ext) {
            //xml_xls($form.find('[name="supplier[settings][filetype]"]').val());
            // $filename.removeClass('error').next('p.errormsg').hide();
            var $loading = $.wa.shopKmSuppliers.showLoading($('#supplier-settings-price-excel-class'), false);
            $.post(
                '?plugin=kmsuppliers&module=supplier&action=readers',
                $form.serialize(),
                function (r) {
                    if (r.status === 'ok') {
                        var options = '';
                        var i = 1;
                        $.each(r.data, function () {
                            options += '<option value="' + this.class + '" ' + ((reader_class == this.class) ? 'selected' : '') + '>' + i++ + '. ' + this.name + '</option>';
                        });
                        $('#supplier-settings-price-excel-class').html(options);
                    } else {
                        window.console && window.console.log(r.errors);
                        $('#supplier-settings-price-excel-class').html('');
                    }
                    if (my_first_time) {
                        init_state = $form.serialize();
                    }
                    $loading.remove();
                    enableSave();
                },
                'json'
            );
        // } else {
        //     if (!my_first_time) {
        //         // $filename.addClass('error').next('p.errormsg').show();
        //     } else {
        //
        //     }
        // }
    };
    var letter_from_num = function (num) {
        var lfn = function (n) {
            return String.fromCharCode(64 + n);
        };
        var letters  = '',
            letter_num = 26;
        num = parseInt(num);
        if (num) {
            var div = parseInt(num / letter_num);
            for (var i = 0; i < div; i++) {
                letters += lfn(letter_num);
            }
            var mod = num % letter_num;
            if (mod) {
                letters += lfn(mod);
            }

        }
        return letters;
    };
    var init_handlers = function () {
        $form.on('click', '[data-kmsupplier-action="filljson"]', function (e) {
            e.preventDefault();

            if ($form.find('[name="supplier_json_settings"]').length) {
                var setValue = function ($input, value) {
                    if ($input.length > 1) {
                        $input = $input.filter('[value="' + value + '"]');
                    }
                    if ($input.length) {
                        if ($input.is(':checkbox')) {
                            $input.prop('checked', true).trigger('change');
                        } else if ($input.is(':radio')) {
                            $input.prop('selected', true).trigger('click');
                        } else {
                            $input.val(value).trigger('change');
                        }
                    }
                };
                var populate = function(json, nodes){
                    $.each(json, function(key, value){
                        var newNodes = nodes ? nodes.slice() : [];
                        newNodes.push(key);

                        if ($.isPlainObject(value)) {
                            populate(value, newNodes);
                        } else {
                            var path = '[' + newNodes.join('][') + ']',
                                $input = $('[name="supplier' + path + '"]');

                            if (newNodes.length > 1) {
                                $input = $('[name$="' + path + '"]');
                            }
                            if ($.isArray(value)) {
                                $.each(value, function(k,v){
                                    $input = $('[name$="' + path + '[]"][value="' + v + '"]');
                                    setValue($input, v);
                                });
                            } else {
                                setValue($input, value);
                            }

                        }
                    });
                };

                try {
                    var json = $.parseJSON($form.find('[name="supplier_json_settings"]').val());
                    populate(json);
                } catch (error) {
                    window.console && console.log(error);
                }
            }
        });

        $form.on('submit', function (e) {
            if (do_not_save) {
                return false;
            }
            if (!validate()) {
                $form.find('.value.submit .errormsg').text('Не все обязательные поля заполнены');
                return false;
            }
            e.preventDefault();
            var $loading = $.wa.shopKmSuppliers.showLoading($form.find('[type="submit"]'), false);
            $.post(
                '?plugin=kmsuppliers&module=supplier&action=save',
                $form.serialize(),
                function (r) {
                    $loading.remove();
                    if (r.status === "ok") {
                        $.wa.shopKmSuppliers.reloadSidebar();
                        $form.find('[type="submit"]').removeClass('yellow');
                        if (new_supplier.length) {
                            window.location.hash = '#/supplier/' + r.data;
                            $.wa.shopKmSuppliers.redispatch();
                        } else {
                            $form.find('.value.submit #saved-status').show(100).delay(5000).hide(100);
                        }
                    } else {
                        $form.find('.value.submit .errormsg').text(r.errors).show(100).delay(15000).hide(100);
                    }
                },
                'json'
            );
            return false;
        });
        $('[data-kmsupplier-wrapper="currencies"]')
            .on('click', '[data-kmsupplier-action="add-currencies-row"]', function (e) {
                e.preventDefault();
                var $this = $(this),
                    $field = $('[data-kmsupplier-wrapper="currencies"] .field:first').clone(),
                    last_id = $('[data-kmsupplier-wrapper="currencies"] .field').length + 1;

                $field.find('[name$="][id]"]').attr('name', 'supplier[settings][currencies][' + last_id + '][id]').val('');
                $field.find('[name$="][manual]"]').attr('name', 'supplier[settings][currencies][' + last_id + '][manual]').val('');
                $field.find('[name$="][shop]"]').attr('name', 'supplier[settings][currencies][' + last_id + '][shop]').val('');

                $this.before($field);
            })
            .on('click', '[data-kmsupplier-action="delete-currencies-row"]', function (e) {
                e.preventDefault();
                var $this = $(this),
                    $field = $this.closest('.field');

                $field.remove();
            });

        $('[data-kmsupplier-action="add-discount-row"]').on('click', function (e) {
            e.preventDefault();
            var $this = $(this),
                $field = $this.closest('div'),
                last_id = $('[data-kmsupplier-new-discount]').length,
                $row = $('<div data-kmsupplier-new-discount="' + last_id + '">' +
                    '<span><input type="text" placeholder="Бренд/Категория" name="supplier[discounts][' + last_id + '][name]"/></span>' +
                    ' <span><input type="text" class="narrow" placeholder="Скидкa в %" name="supplier[discounts][' + last_id + '][amount]"/></span>' +
                    '</div>');

            $row.insertBefore($field);
        });
        $('[data-kmsupplier-action="delete-discount"]').on('click', function (e) {
            e.preventDefault();
            var $this = $(this),
                $field = $this.closest('.field');

            $field.remove();
        });

        $form.find('input').on('focus', function () {
            var $input = $(this),
                tab = $input.closest('[data-kmsupplier-settings-tab]').data('kmsupplier-settings-tab');

            $('[data-kmsupplier-action-show-tab="'+tab+'"]').removeClass('error');
            $input.removeClass('error');
        });
        $filename.on('blur', function () {
            // check extension
            get_excel_reader_classes($(this).val());
        });

        // disable other checkboxes - one will be enough
        $('input[name="supplier[settings][advanced][formula]"]').on('change', function () {
            get_excel_reader_classes($filename.val());
//        if ($this.is(':checked')) {
//            $('input[name="supplier[settings][advanced][formula]"]').prop('enabled', false).closest('label').hide();
//            $this.prop('enabled', true).closest('label').show();
//        } else {
//            $('input[name="supplier[settings][advanced][formula]"]').prop('enabled', true).closest('label').show();
//        }
        });

        $form.on('change', ':input', function () {
            if ($form.serialize() != init_state) {
                $form.find('[type="submit"]').addClass('yellow');
            } else {
                $form.find('[type="submit"]').removeClass('yellow');
            }
        });

        $form.on('change', '[name="supplier[settings][filetype]"]', function () {
            var $this = $(this);

            xml_xls($this.val());
            get_excel_reader_classes();
        });

        $form.on('click', 'a[data-kmsupplier-action="autofill-yml"]', function (e) {
            e.preventDefault();

            $form.find('[name="supplier[settings][tag_article]"]').val('offer');
            $form.find('[name="supplier[settings][column_article]"]').val('model');
            $form.find('[name="supplier[settings][column_price]"]').val('price');
            $form.find('[name="supplier[settings][column_count]"]').val('outlet:id=1:instock');
            $form.find('[name="supplier[settings][column_description]"]').val('name,description');
        });

        $('[name="supplier[settings][advanced][use_prices_price]"]').on('click', function(){
            var $this = $(this),
                $rrc2 = $('[name="supplier[settings][advanced][use_price_with_markup_if_bigger_than_prices_price]"]'),
                $rrc3 = $('[name="supplier[settings][advanced][apply_markup_to_primary_price]"]');
            if ($this.is(':checked')) {
                $rrc2.add($rrc3)
                    .prop('disabled', false);
            } else {
                $rrc2.add($rrc3)
                    .prop('checked', false)
                    .prop('disabled', true);
            }
        });
        
        $('[data-kmtype="letter"]').on('blur', function () {
            var $this = $(this);
            if ($('[name="supplier[settings][filetype]"]:checked').val() === 'xls') {
                var val = $this.val(),
                    newval = letter_from_num(val);
                if (newval) {
                    $this.val(newval);
                } else {
                    $this.val(val.toUpperCase());
                }
            }
        });

        $('[data-kmsupplier-action-show-tab]').on('click', function(e) {
            e.preventDefault();

            var $li = $(this),
                tab = $li.data('kmsupplier-action-show-tab');

            $li.addClass('selected').siblings().removeClass('selected');
            
            $('[data-kmsupplier-settings-tab="'+tab+'"]').show().siblings().hide();
        });

        $('[data-kmsupplier-action="change-article-setting"]').on('click', function (e) {
            e.preventDefault();

            var $this = $(this),
                $w = $this.closest('.field.required');

            $w.find(':input')
                .prop('readonly', false)
                .prop('disabled', false);
            $this.text('Теперь вы можете изменить настройки артикула')
        });

        $form.find('[data-kmsupplier-action="contact-search"]').autocomplete({
            source: '?action=autocomplete&type=customer',
            minLength: 3,
            delay: 300,
            select: function (event, ui) {
                $form.find('[name="supplier[contact_id]"]').val(ui.item.id);
            },
            close: function (event, ui) {
            }
        });
    };

    function init() {
        init_handlers();
        get_excel_reader_classes($filename.val());
        xml_xls(filetype);
        $('[data-kmsupplier-settings-tab="file"]').show().siblings().hide();
    }

    $('.i-button').iButton({
        labelOn: "",
        labelOff: "",
        classContainer: "ibutton-container mini"
    }).change(function () {
        $(this).closest("div.s-ibutton-checkbox").find('span.status')
            .html(this.checked ? 'Да' : 'Нет').toggleClass('s-off');
    });

    init();
}());