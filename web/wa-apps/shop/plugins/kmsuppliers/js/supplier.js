"use strict";
/*global $,window*/
(function(){

    var $upload_wrapper = $('[data-kmsupplier-upload-price="true"]'),
        $upload_input = $upload_wrapper.find('[data-kmsupplier-upload-price="file"]'),
        $upload_progress = $upload_wrapper.find('[data-kmsupplier-upload-price="progress"]'),
        $upload_error = $upload_wrapper.find('[data-kmsupplier-upload-price="error"]'),
        supplier_id = parseInt('{$supplier.id}'),
        $selectAllCheckbox = $('[data-kmsupplier-action="check-all"]'),
        $selectSkuCheckboxes = $('[data-kmsupplier-checked-sku]'),
        regenerate = $('[name="article-regenerate"]').is(':checked'),
        $uploadForm = $upload_wrapper.find('#kmsuppliers-upload-price-form'),
        $uploadIframe = $upload_wrapper.find('#kmsuppliers-upload-price-iframe');

    // function _readCookie(name) {
    //     var matches = document.cookie.match(new RegExp(
    //         "(?:^|; )" + name.replace(/([\.$?*|{}\(\)\[\]\\\/\+^])/g, '\\$1') + "=([^;]*)"
    //     ));
    //
    //     return matches ? decodeURIComponent(matches[1]) : undefined;
    // }

    $uploadForm.on('submit', function () {
        // $uploadForm.trigger('submit');
        $upload_error.hide().find('span:first').text('');
        $upload_progress.show();
        $uploadIframe.on('load', function () {
            $upload_progress.hide();
            var data = $.parseJSON($(this).contents().find('body').html());
            if (data.status === 'ok') {
                $.wa.shopKmSuppliers.dispatch('#/supplier/{$supplier.id}/unrelated', true);
            } else {
                $upload_error.show().find('span:first').text(data.errors || 'error');
            }
        });
    });

    $upload_wrapper.on('click', '[data-kmsupplier-action="upload-price-url"]', function (e) {
        e.preventDefault();
        $upload_progress.show();
        $upload_error.hide().find('span:first').text('');
        $(this).hide();

        $.post(
            '?plugin=kmsuppliers&module=supplier&action=priceUpload',
            {
                url: '{if !empty($supplier.settings.url) && $supplier.settings.filetype == "xml" && !empty($supplier.settings.url)}{$supplier.settings.url}{/if}',
                supplier_id: '{$supplier.id}'
            },
            function (r) {
                $upload_progress.hide();
                $upload_error.hide().find('span:first').text('');
                $(this).show();

                if (r.status === 'ok') {
                    $.wa.shopKmSuppliers.dispatch('#/supplier/{$supplier.id}/unrelated', true);
                } else {
                    $upload_error.show().find('span:first').text(r.errors);
                }
            }, 'json')
            .fail(function () {
                $(this).show();
                $upload_progress.hide();
                $upload_error.show().find('span:first').text('server error');
            });
    });

    $('[data-kmsupplier-action="delete"]').on('click', function(e){
        e.preventDefault();
        var id = $(this).data('kmsupplier-id');
        if (!confirm('Точно хотите удалить поставщика?')) {
            return false;
        }
        $.wa.shopKmSuppliers.showLoading($('#kmsuppliers-content', true));
        $.post(
            '?plugin=kmsuppliers&module=supplier&action=delete',
            { id : id },
            function(r) {
                if (r.status === 'ok') {
                    window.location.hash = '#/supplier/' + id;
                    $.wa.shopKmSuppliers.reloadSidebar();
                    $.wa.shopKmSuppliers.redispatch();
                } else {
                    //todo: show errors
                }
            },
            'json'
        );
        return false;
    });

    $('#records-per-page').on('change', function(e){
        e.preventDefault();
        var records = $(this).val();
        $.storage.set('shop/kmsuppliers/suppliers_skus', records);
        window.location.hash = '#/supplier/{$supplier.id}/{$skus}/{$start}/' + records + '/{$search_url_append|urlencode}';
    });

    // Search field
    var submitSearch = function() {
        var $input = $(this),
            search_string = $input.val(),
            new_hash = $.wa.shopKmSuppliers.cleanHash('#/supplier/{$supplier.id}/{$skus}/{$start}/{$records}/' + encodeURIComponent(search_string));
        if ($.wa.shopKmSuppliers.getHash() != new_hash) {
            $.wa.shopKmSuppliers.showLoading($('#kmsuppliers-content'), true);
            window.location.hash = new_hash;
        }
        return false;
    };
    $('[data-kmsupplier-action="search"]').keyup(function(e) {
        if (e.which != 13 && e.which != 10) {
            return false;
        }
        return submitSearch.apply(this);
    }).bind('search', submitSearch);


    $('[data-kmsupplier-action="related"]').on('click', function(e) {
        e.preventDefault();
        $.wa.shopKmSuppliers.relatedSku(this, function(){});
    });

    $('[data-kmsupplier-action="related-remove"]').on('click', function(e) {
        e.preventDefault();
        $.wa.shopKmSuppliers.relatedRemoveSku(this, function(){});
    });

    $('[data-kmsupplier-action="clear-all-skus"]').on('click', function(e) {
        e.preventDefault();
        if (confirm('Вы уверены? Это необратимое действие!') && confirm('Точно?!')) {
            var $loading = $.wa.shopKmSuppliers.showLoading($(this), true);

            $.post('?plugin=kmsuppliers&module=sku&action=clear', { id: supplier_id }, function (r) {
                if (r.status === 'ok') {
                    $.wa.shopKmSuppliers.redispatch();
                }
                $loading.remove();
            }, 'json');
        }
    });

    $('[data-kmsupplier-action="autobind"]').on('click', function (e) {
        e.preventDefault();
        var $this = $(this);
        $('#kmsuppliers-autobind-dialog').waDialog({
            onLoad: function () {
                var $d = $(this);
            }
        });
    });

    $selectAllCheckbox.on('click', function (e) {
        $selectSkuCheckboxes
            .prop('checked', $selectAllCheckbox.prop('checked'))
            .trigger('change');
    });

    function setCheckedSkusCount(checkedCount) {
        if  (checkedCount) {
            $('[data-kmsupplier-skus-checked-count]')
                .text(' ('+checkedCount+')')
                .closest('div').show();
        } else {
            $('[data-kmsupplier-skus-checked-count]')
                .text('')
                .closest('div').hide();
        }
    }

    $selectSkuCheckboxes.on('change', function (e) {
        var $this = $(this),
            $wrapper = $this.closest('[data-kmsupplier-skuid]');

        $this.is(':checked')
            ? $wrapper.addClass('checked')
            : $wrapper.removeClass('checked');

        var checkedCount = $selectSkuCheckboxes.filter(':checked').length;

        setCheckedSkusCount(checkedCount);

        $selectAllCheckbox.prop('checked', checkedCount == $selectSkuCheckboxes.length);
    });

    function collectCheckedIds() {
        var ids = [];
        $('[data-kmsupplier-checked-sku]:checked').each(function(){
            ids.push(parseInt($(this).data('kmsupplier-checked-sku')));
        });

        return ids;
    }

    function deleteSkusOnPage(ids) {
        if (!confirm('Если вы не хотите использовать эти артикул при импортах - лучше добавьте его в исключения. Удалять следуют только те акртикулы, которых нет и не будет в прайсах поставщиков. Точно хотите удалить артикул?')) {
            return false;
        }
        $.wa.shopKmSuppliers.showLoading($(this));
        $.post(
            '?plugin=kmsuppliers&module=sku&action=delete',
            { id : ids },
            function(r) {
                if (r.status === "ok") {
                    $('[data-kmsupplier-checked-sku]:checked')
                        .closest('[data-kmsupplier-skuid]')
                        .hide(400, function () {
                            $('[data-kmsupplier-checked-sku]:checked')
                                .closest('[data-kmsupplier-skuid]')
                                .remove();

                            setCheckedSkusCount(0);

                            if ($('[data-kmsupplier-skuid]').length === 1) {
                                $.wa.shopKmSuppliers.redispatch();
                            }
                        });
                } else {
                    console.log(r);
                }
                $loading.remove();
            },
            'json'
        );
        return false;
    }

    function addProduct(ids) {
        $('<div>').waDialog({
            url: '?plugin=kmsuppliers&module=supplier&action=addProductDialog&ids=' + ids.join(','),
            height: 400,
            width: 660,
            disableButtonsOnSubmit: true,
            onSubmit: function (dialog) {
                var $loading = $.wa.shopKmSuppliers.showLoading($(this));

                dialog.find('[data-kmsupplier-kmsuppliers-addproduct="error"]').html('');

                $.post(
                    '?plugin=kmsuppliers&module=sku&action=addProduct',
                    $(this).serialize(),
                    function(r) {
                        if (r.status === "ok") {
                            dialog.trigger('close');

                            $('[data-kmsupplier-checked-sku]:checked')
                                .closest('[data-kmsupplier-skuid]')
                                .hide(400, function () {
                                    $('[data-kmsupplier-checked-sku]:checked')
                                        .closest('[data-kmsupplier-skuid]')
                                        .remove();

                                    setCheckedSkusCount(0);

                                    if ($('[data-kmsupplier-skuid]').length === 1) {
                                        $.wa.shopKmSuppliers.redispatch();
                                    }
                                });

                        } else {
                            console.log(r);
                            dialog.find('[data-kmsupplier-kmsuppliers-addproduct="error"]').html(r.errors.join("<br>"));
                        }
                        $loading.remove();
                    },
                    'json'
                );

                return false;
            }
        });
    }

    function addProducts(ids) {
        $('<div>').waDialog({
            url: '?plugin=kmsuppliers&module=supplier&action=addProductsDialog',
            height: 300,
            width: 500,
            disableButtonsOnSubmit: true,
            onSubmit: function (dialog) {
                var $loading = $.wa.shopKmSuppliers.showLoading($(this));

                dialog.find('[data-kmsupplier-kmsuppliers-addproduct="error"]').html('');

                $.post(
                    '?plugin=kmsuppliers&module=sku&action=addProducts',
                    $(this).serialize() + '&' + $.param({ ids: ids }),
                    function(r) {
                        if (r.status === "ok") {
                            dialog.trigger('close');

                            $('[data-kmsupplier-checked-sku]:checked')
                                .closest('[data-kmsupplier-skuid]')
                                .hide(400, function () {
                                    $('[data-kmsupplier-checked-sku]:checked')
                                        .closest('[data-kmsupplier-skuid]')
                                        .remove();

                                    setCheckedSkusCount(0);

                                    if ($('[data-kmsupplier-skuid]').length === 1) {
                                        $.wa.shopKmSuppliers.redispatch();
                                    }
                                });

                        } else {
                            console.log(r);
                            dialog.find('[data-kmsupplier-kmsuppliers-addproduct="error"]').html(r.errors.join("<br>"));
                        }
                        $loading.remove();
                    },
                    'json'
                );

                return false;
            }
        });
    }

    $('[data-kmsupplier-sku-actions-selector]').on('change', function () {
        var $this = $(this),
            action = $('[data-kmsupplier-sku-actions-selector] :selected').val();

        switch (action) {
            case 'add':
                break;

            case 'exclude':
                break;

            case 'include':
                break;

            case 'delete':
                break;
        }
    });

    $('[data-kmsupplier-sku-actions-apply]').on('click', function (e) {
        var $this = $(this),
            action = $('[data-kmsupplier-sku-actions-selector] :selected').val(),
            $wrapper = $this.closest('[data-kmsupplier-skuid]'),
            ids = collectCheckedIds();

        switch (action) {
            case 'add':
                addProduct.call(this, ids);
                break;

            case 'addasone':
                addProducts.call(this, ids);
                break;

            case 'exclude':
                $.wa.shopKmSuppliers.excludeSkusByIds.call(this, ids, 1, function(){});
                break;

            case 'include':
                $.wa.shopKmSuppliers.excludeSkusByIds.call(this, ids, 0, function(){});
                break;

            case 'delete':
                deleteSkusOnPage.call(this, ids);
                break;
        }
    });

    $('[data-kmsupplier-action="supplierskustat"]').on('click', function (e) {
        e.preventDefault();
        var $this = $(this),
            $row = $this.closest('[data-kmsupplier-skuid]'),
            id = $row.data('kmsupplier-skuid');

        var stat_graph;

        $.post(
            '?plugin=kmsuppliers&module=supplier&action=skuStat',
            {
                supplier_sku_id: id,
                supplier_id: supplier_id
            },
            function (r) {
                if (r.status === 'ok') {
                    if (r.data.graph.length < 1) {
                        alert('Недостаточно данных');
                        return;
                    }
                    $('#supplier-sku-stat').waDialog({
                        height: '350px',
                        onLoad: function () {
                            var $d = $(this);
                            console.log(r.data);

                            stat_graph = $.jqplot('supplier-sku-stat-graph', r.data.graph, {
                                seriesDefaults: {
                                    pointLabels: {
                                        show: true
                                    }
                                },
                                cursor: {
                                    zoom: false,
                                    looseZoom: true
                                },
                                highlighter: {
                                    show: true,
                                    sizeAdjust: 7.5
                                },
                                animate: true,
                                animateReplot: true,
                                grid: {
                                    borderWidth: 0,
                                    // shadow: false,
                                    background: '#ffffff'
                                    // gridLineColor: '#eeeeee'
                                },
                                axes: {
                                    xaxis: {
                                        autoscale: true,
                                        renderer: $.jqplot.DateAxisRenderer,
                                        rendererOptions: {
                                            tickRenderer: $.jqplot.CanvasAxisTickRenderer
                                        },
                                        tickOptions: {
                                            formatString: '%Y-%m-%d',
                                            angle: -40
                                        }
                                        // min: r.data.min,
                                        // max: r.data.max,
                                        // tickInterval: '1 day'
                                    },
                                    yaxis:{
                                        tickOptions:{
                                            formatString:'%.2f'
                                        }
                                    }
                                }
                            });

                            $d.on('click', 'button', function () {
                                $d.trigger('close');
                                stat_graph.destroy();
                                return false;
                            });
                        }
                    });
                }
            }, 'json')
            .fail(function () {
            });
    });

}());