"use strict";
/*global $,window*/
(function () {
    $('#plugins-settings-form').replaceWith($('#plugins-settings-form').html());
    $('.kmhideonnew').remove();

    $('[data-import="kmsuppliers-list"]').before($('#kmsuppliers-settings'));

    $('#kmsupplier-import-profiles').on('change', function (e) {
        var $this = $(this),
            $loading = $('<i class="icon16 loading">'),
            $settings_w = $('[data-kmsuppliers-import="settings"]');

        $this.after($loading);
        $settings_w.animate({ 'opacity': 0.2 }, 50);
        $.get('?plugin=kmsuppliers&module=settings&action=form&id=' + $this.val(), function (html) {
            $loading.remove();
            $settings_w.animate({ 'opacity': 1 }, 50);
            $settings_w.html(html);
        })
    });

    $('#plugins-settings-form .i-button')
        // .iButton("destroy")
        .iButton({
            labelOn: "",
            labelOff: "",
            classContainer: "ibutton-container mini"
        })
        .change(function () {
            var $status = $(this).closest("div.s-ibutton-checkbox").find('span.status'),
                on = $status.data('on-text') ? $status.data('on-text') : 'Да',
                off = $status.data('off-text') ? $status.data('off-text') : 'Нет';

            $status.html(this.checked ? on : off).toggleClass('s-off');

            $(this).trigger('ibuttonChange.kmsuppliers', { status: !!this.checked });
        });

    $('#stock-count-sum').on('ibuttonChange.kmsuppliers', function (e, data) {
        if (data.status) {
            $('#stock-count-sum-type').closest('.field').slideDown();
        } else {
            $('#stock-count-sum-type').closest('.field').slideUp();
        }
    });

    $('[data-action="show-import-settings"]').on('click', function(e) {
        e.preventDefault();
        $('.kmnewimportsettings').slideToggle(200);
    });

    $('[data-kmsupplier-action="check-all-suppliers"]').on('click', function (e) {
        $('.kmsuppliers-to-import [name^="supplier_ids"]').prop('checked', $(this).is(':checked'));
    });

    $('.kmsuppliers-to-import').on('change', '[name^="supplier_ids"]', function (e) {
        var $all_suppliers_checkboxes = $('.kmsuppliers-to-import [name^="supplier_ids"]');

        $('[data-kmsupplier-action="check-all-suppliers"]').prop(
            'checked',
            $all_suppliers_checkboxes.filter(':checked').length === $all_suppliers_checkboxes.length
        );
    });

    $('[name="use_current_import_table"]').on('click', function (e) {
        var checked = $(this).is(':checked');

        $('.s-image-upload-dropbox').toggle();
        if (checked) {
            $('[data-import="kmsuppliers-list"]').hide();
        } else {
            $('[data-import="kmsuppliers-list"]').show();
        }
        $('#kmsuppliers-settings').show();
    });

    $('[data-kmsupplier-action="hide-current-table-msg"]').on('click', function (e) {
        e.preventDefault();

       $('[data-kmsupplier-wrapper="current-table-msg"]').slideToggle(200);
    });

    $('[data-import-action="start"]').on('click', function (e) {
        e.preventDefault();
        var $this = $(this),
            $loading = $('<i class="icon16 loading">');

        var long = $.wa.kmLongAction();

        $this.after($loading);
        $('#kmsuppliers-process-dialog').remove();
        $.post('?plugin=kmsuppliers&module=import&action=start', $('#fileupload').serialize(), function (dialog) {
            $loading.remove();
            var processId,
                with_errors = false,
                default_step_delay = 2000,
                timer_pool = [],
                suppliers = [],
                all_done = $.Deferred(),
                log = $('[name="shop_kmsuppliers[log]"]').val(),
                suppliers_process_url = '?plugin=kmsuppliers&module=import&action=processSuppliers',
                upload_count = parseInt($('input[name="shop_kmsuppliers[upload_count]"]').val()),
                max_upload_filesize = 1024 * 1024,
                stop_upload = 0;

            var debug = function(msg, r) {
                if (log === 'On' && window.console) {
                    r = r || '';
                    window.console.log(msg, r);
                }
            };

            $(dialog).waDialog({
                onLoad: function () {
                    var $d = $(this),
                        $suppliers_wrapper = $d.find('#kmsuppliers-import-suppliers'),
                        $btn_next = $d.find('[data-kmsupplier-action="next"]');

                    $suppliers_wrapper.find('[data-kmsupplier-sid]').each(function () {
                        suppliers.push($(this));
                    });

                    var scrollToBottom = function() {
                        $suppliers_wrapper.find('li:last')[0].scrollIntoView();
                    };

                    var load_price = function() {
                        if (stop_upload) {
                            debug('Останавливаем загрузку файлов');
                            return;
                        }
                        var $s = $(this),
                            $loading = $('<i class="icon16 loading">'),
                            filename = $s.data('kmsupplier-suploadedfilename');

                        $s.prepend($loading);
                        var error = function(msg) {
                            $s.prepend('<i class="icon16 no">');
                            $s.append('<span class="errormsg" style="margin-left: 10px;">' + msg + '</span>');
                            with_errors = true;
                        };

                        debug('Начинаем загрузку файла ' + filename);
                        return $.post(
                            '?plugin=kmsuppliers&module=import&action=process&step=price',
                            {
                                'supplier_id': parseInt($s.data('kmsupplier-sid')),
                                'filename': filename,
                                'log': log
                            },
                            function (r) {
                                debug('Статус после загрузки файл ' + $s.text() + ': ' + r.status);
                                if (r.status === 'ok') {
                                    $s.prepend('<i class="icon16 yes">').append(' <span class="hint">(Загружено ' + r.data + ' строк)</span>');
                                } else {
                                    error(r.errors);
//                                            $s.append('<a class="inline" data-kmsupplier-action="restart">попробовать еще раз</a>');
                                }
                            },
                            'json')
                            .fail(function () {
                                error('ошибка обработки');
                            }).complete(function() {
                                $loading.remove();
                            });

                    };

                    var load_process = function(times){
                        times = times || upload_count;
                        var defs = [],
                            sc = suppliers.length,
                            fs = 0;

                        if ($('[name="use_current_import_table"]').is(':checked')) {
                            $.each(suppliers, function () {
                                $(this)
                                    .prepend('<i class="icon16 yes">')
                                    .append(' <span class="hint">(Загружено ' + $(this).data('kmsupplier-articles') + ' артикулов)</span>')
                            });

                            debug('Файлы не надо обрабатывать, используем что уже было загружено');
                            all_done.resolve();
                            return;
                        }

                        if (!sc) {
                            debug('Все файлы обработаны');
                            all_done.resolve();
                            return;
                        }

                        for (var i = 0 ; i < sc && i < times && fs < max_upload_filesize; i++) {
                            var $s = suppliers.shift();
                            debug('Отправляем на загрузку файл ' + $s.text());
                            fs += parseInt($s.data('kmsupplier-sfilesize'));
                            defs.push(load_price.apply($s)); // return promise
                        }
                        $.when.apply($, defs)
                            .then(function () {
                                load_process();
                            })
                            .fail(function () {
                                load_process(1);
                            });

                    };

                    var suppliers_process = function(import_id) {
                        debug('Начинаем обработку. ');
                        var share_data = {
                            total_time: 0,
                            progress: '',
                            progress_out_sku: ''
                        };
                        long.start({
                            process_url: suppliers_process_url,
                            delay: default_step_delay,
                            parallel: 2,
                            // debug: log === 'On',
                            debug: 1,
                            afterCleanUp: function () {
                                with_errors = false;
                                suppliers = [];
                                all_done = $.Deferred();
                            },
                            onServerError: function (response) {
                                console.log('on server errror:', response);
                            },
                            start: {
                                data: {
                                    'import_id': import_id
                                },
                                onStart: function () {
                                    $btn_next.prop('disabled', true);
                                },
                                onSuccess: function (response) {
                                    $suppliers_wrapper.find('#kmsuppliers-status').show().find('#kmsuppliers-products-count').text(response.total_products);
                                    $suppliers_wrapper.find('#kmsuppliers-status').show().find('#kmsuppliers-articles-count').text(response.total_articles);
                                },
                                onError: function (response) {
                                    $suppliers_wrapper.find('li:last').find('.icon16').toggleClass('loading no');
                                    $suppliers_wrapper.append('<li><i class="icon16 no"></i><span class="errormsg">Ошибка: ' + response.error + '</span></li>');
                                },
                                onEnd: function (response) {
                                    scrollToBottom();
                                }
                            },
                            step: {
                                immediately: false,
                                repeatOnError: 3,
                                onReady: function (response) {
                                    if (response.time) {
                                        share_data.total_time = response.time;
                                    }
                                    if (response.progress) {
                                        share_data.progress = response.progress;
                                    }
                                    if (response.progress_out_sku) {
                                        share_data.progress_out_sku = response.progress_out_sku;
                                    }
                                    $suppliers_wrapper.find('li:last .icon16').toggleClass('loading yes');
                                    $suppliers_wrapper.find('#kmsuppliers-progress').text(share_data.progress);
                                    $suppliers_wrapper.find('#kmsuppliers-progress-out-sku').text(share_data.progress_out_sku);
                                    $suppliers_wrapper.append('<li><i class="icon16 yes"></i><span class="large bold">Импорт завершен' +
                                        (share_data.total_time ? ' (продолжительность ' + share_data.total_time + ')' : '') + '</span></li>');
                                    $btn_next.hide();
                                    $d.find('[data-kmsupplier-action="done"]').prop('disabled', false).show().on('click', function () {
                                        $d.trigger('close');
                                        $.wa.shopKmSuppliers.dispatch('#/import/' + import_id, true);
                                    });
                                    scrollToBottom();
                                    // } else {
                                    //     long.step();
                                    // }
                                },
                                onCustom: function (response) {
                                    if (response && response.finish_step) {
                                        share_data.total_time = response.time;
                                        share_data.progress = response.progress;
                                        share_data.progress_out_sku = response.progress_out_sku;
                                        // first step is just finished
                                        if (!$suppliers_wrapper.find('#kmsuppliers-progress-out-sku').length) {
                                            debug('Готов первый этп. Начинаем второй. ', response);
                                            $suppliers_wrapper.find('#kmsuppliers-progress').text('100%');
                                            $suppliers_wrapper.find('li:last .icon16').toggleClass('loading yes');
                                            $suppliers_wrapper.append('<li><i class="icon16 loading"></i><span>Сохранение информации об артикулах, которые не попали в импорт...</span>. <span id="kmsuppliers-status-out-sku">Обрабатываются данные для <span id="kmsuppliers-products-count-out-sku">' + response.total_out_sku + '</span>  артикулов: <span id="kmsuppliers-progress-out-sku">0%</span></span></li>');
                                            $suppliers_wrapper.find('#kmsuppliers-progress').text(response.progress);
                                            long.step();
                                            scrollToBottom();
                                        } else if (response && response.finish_step && response.offset_out_sku > 0) {
                                            debug('Второй этап. ', response);
                                            // in progress last step
                                            if (response && response.progress_out_sku) {
//                                            var progress = parseFloat(r.progress.replace(/,/, '.'));
                                                $suppliers_wrapper.find('#kmsuppliers-progress-out-sku').text(response.progress_out_sku);
                                            }
                                            long.step(1000); // next iteration (last phase)
                                        }
                                        return true;
                                    } else {
                                        return false;
                                    }
                                },
                                onError: function (r) {
                                    debug('Ошибка. ', r);
                                    $suppliers_wrapper.find('li:last').find('.icon16').toggleClass('loading no');
                                    $suppliers_wrapper.append('<li><i class="icon16 no"></i><span class="errormsg">Ошибка: ' + r.errors + '</span></li>');
                                    scrollToBottom();
                                },
                                onProgress: function (r) {
                                    $suppliers_wrapper.find('#kmsuppliers-progress').text(r.progress);
                                }
                            }
                        });
                    };

                    var save_settings = function() {
                        var import_id = false;
                        debug('Начинаем сохранять настройки.');
                        $.post('?plugin=kmsuppliers&module=import&action=process&step=settings', $('#fileupload').serialize(), function (r) {
                            debug('Сохранили настройки.', r);
                            $suppliers_wrapper.find('li:last').remove();
                            if (r.status === 'ok') {
                                import_id = r.data;
                                $suppliers_wrapper.append('<li><i class="icon16 yes"></i><span>Сохранены настройки для нового импорта: #' + import_id + '</span></li>');
                                $suppliers_wrapper.append('<li><i class="icon16 loading"></i><span>Определение новых артикулов, вычисление скидок и наценок...</span>. <span id="kmsuppliers-status" style="display: none;">Обрабатываются данные для <span id="kmsuppliers-products-count">0</span> товаров и <span id="kmsuppliers-articles-count">0</span> артикулов: <span id="kmsuppliers-progress">0%</span></span></li>');
                                $.wa.shopKmSuppliers.reloadSidebar();
                            } else {
                                $suppliers_wrapper.append('<li><i class="icon16 no"></i><span class="errormsg">Ошибка: ' + r.errors + '</span></li>');
                            }
                            scrollToBottom();
                        }, 'json')
                            .done(function() {
                                suppliers_process(import_id);
                            })
                            .error(function () {
                                alert('server error');
                            });

                        $suppliers_wrapper.append($('<li>').append($loading));
                    };

                    load_process();

                    $.when(all_done)
                        .then(function () {
                            $suppliers_wrapper.append('<li>' +
                                '<i class="icon16 yes"></i>' +
                                '<span>' +
                                ($('[name="use_current_import_table"]').is(':checked')
                                    ? 'Использованы данные уже загруженных ранее прайс-листов'
                                    : 'Загрузка и обработка прайс-листов завершена') +
                                (with_errors ? ' с ошибками. Обратите внимание и если вас все устраивает - нажмите "Далее"' : '. Нажмите "Далее".') +
                                '</span>' +
                                '<span class="small"><a href="#/importCurrent/" target="_blank">Посмотреть что загрузилось из прайсов</a></span>' +
                                '</li>');

                            $btn_next
                                .prop('disabled', false)
                                .on('click', save_settings);
                        });
                },
                onClose: function() {
                    stop_upload = 1;
                    long.stop();
                }
            });
        });
    });
}());