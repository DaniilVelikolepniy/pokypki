(function ($) {
    $.storage = new $.store();

    $.wa.errorHandler = function (xhr) {
        $.storage.del('shop/kmsuppliers/hash');
        if (xhr.status == 404) {
            $.wa.setHash('#/');
            return false;
        }
        return true;
    };

    $.wa.shopKmSuppliers = {
        options: [],
        init: function (options) {
            $('#mainmenu .kmsuppliers').toggleClass('no-tab selected');
            if (typeof($.History) != "undefined") {
                $.History.bind(function () {
                    $.wa.shopKmSuppliers.dispatch();
                });
            }
            $.ajaxSetup({
                cache: false
            });
            this.options = options;
            var hash = window.location.hash;
            //if (!hash) {
            //    hash = $.storage.get('shop/kmsuppliers/' + this.domain + '/hash');
            //    if (hash && hash != null) {
            //        $.wa.setHash('#/' + hash);
            //    } else {
            //        this.dispatch();
            //    }
            //} else {
            //    $.wa.setHash(hash);
            //}

            // Collapsible sidebar sections
            var toggleCollapse = function () {
                $.wa.shopKmSuppliers.collapseSidebarSection(this, 'toggle');
            };
            $("#kmsuppliers").off('click', '.collapse-handler').on('click', '.collapse-handler', toggleCollapse);

            $('[data-km-action="hide-sidebar"]').on('click', function (e) {
                e.preventDefault();

                var $this = $(this),
                    $sidebar = $('#kmsuppliers-sidebar'),
                    $content = $('#kmsuppliers-content');

                if (!$this.data("km-closed")) {
                    $sidebar.animate({"left": '100%'}, 200, function() {$sidebar.hide();});
                    $content.animate({'margin-left': 0}, 200);
                    $this.data("km-closed", true);
                } else {
                    $sidebar.show().animate({"left": '0%'}, 200);
                    $content.animate({'margin-left': 200}, 200);
                    $this.data("km-closed", false);
                }
                $this.find("i").toggleClass("larr-tiny rarr-tiny");
            });
        },

        // if this is > 0 then this.dispatch() decrements it and ignores a call
        skipDispatch: 0,

        showLoading: function (el, fill) {
            fill = fill || false;
            var position = el.css('position'),
                $loading = $('<i class="icon16 loading">');

            if (position === 'relative' && fill === true) {
                el.append($loading.addClass('fill'));
            } else {
                $loading.insertAfter(el);
            }
            return $loading;
        },

        /** Current hash. No URI decoding is performed. */
        getHash: function () {
            return this.cleanHash();
        },

        /** Cancel the next n automatic dispatches when window.location.hash changes */
        stopDispatch: function (n) {
            this.skipDispatch = n;
        },

        dispatch: function (hash, load) {
            if (load) {
                this.skipDispatch = 0;
            } else if (this.skipDispatch > 0) {
                this.skipDispatch--;
                return false;
            }
            if (hash === undefined) {
                hash = window.location.hash;
            }
            if (load) {
                window.location.hash = hash;
            }
            hash = hash.replace(/^[^#]*#\/*/, '');
            if (hash) {
                this.showLoading($('#kmsuppliers-content'), true);

                hash = hash.split('/');
                if (hash[0]) {
                    var actionName = "";
                    var attrMarker = hash.length;
                    for (var i = 0; i < hash.length; i++) {
                        var h = hash[i];
                        if (i < 2) {
                            if (i === 0) {
                                actionName = h;
                            } else if (actionName == 'files') {
                                this.filesAction(hash.slice(i).join('/'));
                                return;
                            } else if (actionName == 'markup') {
                                attrMarker = i;
                            } else if (parseInt(h, 10) != h && h.indexOf('=') == -1) {
                                actionName += h.substr(0, 1).toUpperCase() + h.substr(1);
                            } else {
                                attrMarker = i;
                                break;
                            }
                        } else {
                            attrMarker = i;
                            break;
                        }
                    }
                    var attr = hash.slice(attrMarker);

                    if (this[actionName + 'Action']) {
                        this[actionName + 'Action'].apply(this, attr);
                        // save last page to return to by default later
                        $.storage.set('shop/kmsuppliers/' + this.domain + '/hash', hash.join('/'));
                        $.storage.set('shop/kmsuppliers/hash', hash.join('/'));
                    } else {
                        if (console) {
                            console.log('Invalid action name:', actionName + 'Action');
                        }
                    }
                } else {
                    this.defaultAction();
                }
            } else {
                this.defaultAction();
            }
        },

        // last hash processed by this.dispatch()
        previousHash: null,

        /** Force reload current hash-based 'page'. */
        redispatch: function () {
            this.previousHash = null;
            this.dispatch(window.location.hash, true);
        },

        /** Make sure hash has a # in the begining and exactly one / at the end.
         * For empty hashes (including #, #/, #// etc.) return an empty string.
         * Otherwise, return the cleaned hash.
         * When hash is not specified, current hash is used. */
        cleanHash: function (hash) {
            if (typeof hash == 'undefined') {
                hash = window.location.hash.toString();
            }

            if (!hash.length) {
                hash = '' + hash;
            }
            while (hash.length > 0 && hash[hash.length - 1] === '/') {
                hash = hash.substr(0, hash.length - 1);
            }
            hash += '/';

            if (hash[0] != '#') {
                if (hash[0] != '/') {
                    hash = '/' + hash;
                }
                hash = '#' + hash;
            } else if (hash[1] && hash[1] != '/') {
                hash = '#/' + hash.substr(1);
            }

            if (hash == '#/') {
                return '';
            }

            return hash;
        },

        defaultAction: function () {
            $.wa.setHash('/');
        },

        utilsAction: function () {
            $.get('?plugin=kmsuppliers&module=utils',
                function (r) {
                    $("#kmsuppliers-content").html(r);
                });
        },

        markupAction: function (type, start, records) {
            var search = decodeURIComponent($.wa.shopKmSuppliers.getHash().substr(('#/markup/' + type + '/' + start + '/' + records + '/' + '/').length).replace('/', '')) || '';
            start = start || '0';
            records = records || ($.storage.get('shop/kmsuppliers/markups') ? $.storage.get('shop/kmsuppliers/kmsuppliers_skus') : '50');
            type = type || 'sku';

            $.get(
                '?plugin=kmsuppliers&module=markup',
                {
                    type: type,
                    start: start,
                    records: records,
                    search: search
                },
                function (r) {
                    $("#kmsuppliers-content").html(r);
                    //$.wa.shopKmSuppliers.highlightSidebar();
                });
        },

        supplierAction: function (id, skus, start, records) {
            var search = decodeURIComponent($.wa.shopKmSuppliers.getHash().substr(('#/supplier/' + id + '/' + skus + '/' + start + '/' + records + '/').length).replace('/', '')) || '';
            start = start || '0';
            records = records || ($.storage.get('shop/kmsuppliers/kmsuppliers_skus') ? $.storage.get('shop/kmsuppliers/kmsuppliers_skus') : '50');
            skus = skus || 'unrelated';

            $.get(
                '?plugin=kmsuppliers&module=supplier',
                {
                    id: id,
                    skus: skus,
                    start: start,
                    records: records,
                    search: search
                },
                function (r) {
                    $("#kmsuppliers-content").html(r);
                    $.wa.shopKmSuppliers.highlightSidebar();
                });
        },

        importNewAction: function () {
            $.get('?plugin=kmsuppliers&module=importNew',
                function (r) {
                    $("#kmsuppliers-content").html(r);
                });
        },

        importListAction: function (start, records) {
            start = start || '0';
            records = records || ($.storage.get('shop/kmsuppliers/import_list') ? $.storage.get('shop/kmsuppliers/import_list') : '50');

            $.get('?plugin=kmsuppliers&module=importList', {
                    start: start,
                    records: records
                },
                function (r) {
                    $("#kmsuppliers-content").html(r);
                });
        },


        supplierListAction: function (start, records) {
            start = start || '0';
            records = records || ($.storage.get('shop/kmsuppliers/supplier_list') ? $.storage.get('shop/kmsuppliers/supplier_list') : '50');

            $.get('?plugin=kmsuppliers&module=supplierList', {
                    start: start,
                    records: records
                },
                function (r) {
                    $("#kmsuppliers-content").html(r);
                });
        },

        importAction: function (id, skus, start, records) {
            var search = decodeURIComponent($.wa.shopKmSuppliers.getHash().substr(('#/import/' + id + '/' + skus + '/' + start + '/' + records + '/').length).replace('/', '')) || '';
            start = start || '0';
            records = records || ($.storage.get('shop/kmsuppliers/import_skus') ? $.storage.get('shop/kmsuppliers/import_skus') : '50');
            skus = skus || 'related';

            $.get('?plugin=kmsuppliers&module=import', {
                    id: id,
                    skus: skus,
                    start: start,
                    records: records,
                    search: search,
                    filter: $.storage.get('shop/kmsuppliers/filter/' + skus) || ''
                },
                function (r) {
                    $("#kmsuppliers-content").html(r);
                    $.wa.shopKmSuppliers.highlightSidebar();
                });
        },

        importCurrentAction: function (start, records) {
            var search = decodeURIComponent($.wa.shopKmSuppliers.getHash().substr(('#/importCurrent/' + start + '/' + records + '/').length).replace('/', '')) || '';
            start = start || '0';
            records = records || ($.storage.get('shop/kmsuppliers/import_current_skus') ? $.storage.get('shop/kmsuppliers/import_current_skus') : '50');

            $.get(
                '?plugin=kmsuppliers&module=import&action=current',
                {
                    start: start,
                    records: records,
                    search: search
                },
                function (r) {
                    $("#kmsuppliers-content").html(r);
                }
            );
        },

        settingsProfilesAction: function (start, records) {
            var search = decodeURIComponent($.wa.shopKmSuppliers.getHash().substr(('#/settingsProfiles/' + start + '/' + records + '/').length).replace('/', '')) || '';
            start = start || '0';
            records = records || ($.storage.get('shop/kmsuppliers/settings_profiles_records') ? $.storage.get('shop/kmsuppliers/settings_profiles_records') : '50');

            $.get(
                '?plugin=kmsuppliers&module=settings&action=profiles',
                {
                    start: start,
                    records: records,
                    search: search
                },
                function (r) {
                    $("#kmsuppliers-content").html(r);
                }
            );
        },

        settingsProfileAction: function (id) {
            $.get('?plugin=kmsuppliers&module=settings&action=profile', {id: id}, function (r) {
                $("#kmsuppliers-content").html(r);
            });
        },

        supplierEditAction: function (id) {
            $.post('?plugin=kmsuppliers&module=supplier&action=edit', {id: id}, function (r) {
                $("#kmsuppliers-content").html(r);
                $.wa.shopKmSuppliers.highlightSidebar();
            });
        },

        supplierDeleteAction: function (id) {
            $.post('?plugin=kmsuppliers&module=supplier&action=delete', {id: id}, function (r) {
                $("#kmsuppliers-content").html(r);

            });
        },

        supplierCreateAction: function () {
            $("#kmsuppliers-content").load('?plugin=kmsuppliers&module=supplier&action=edit', function (r) {
                $("#kmsuppliers-content").html(r);
            });
        },

        supplierAutobindAction: function (id) {
            $.post('?plugin=kmsuppliers&module=supplier&action=autobind', {id: id}, function (r) {
                $("#kmsuppliers-content").html(r);
            });
        },

        active: function (el) {
            $(".sidebar a.selected").removeClass('selected');
            $("ul.s-links li.selected").removeClass('selected');
            if (el && el.length) {
                el.addClass('selected');
            }
        },

        parseParams: function (params) {
            if (!params) return {};
            var p = params.split('&');
            var result = {};
            for (var i = 0; i < p.length; i++) {
                var t = p[i].split('=');
                result[t[0]] = t.length > 1 ? t[1] : '';
            }
            return result;
        },

        reloadSidebar: function () {
            $.get("?plugin=kmsuppliers&module=backend&action=sidebar", null, function (response) {
                var sb = $("#kmsuppliers-sidebar");
                sb.css('height', sb.height() + 'px') // prevents blinking in some browsers
                    .html(response)
                    .css('height', '');
                $.wa.shopKmSuppliers.highlightSidebar();
                $.wa.shopKmSuppliers.restoreCollapsibleStatusInSidebar();
            });
        },

        collapseSidebarSection: function (el, action) {
            if (!action) {
                action = 'coollapse';
            }
            el = $(el);
            if (el.size() <= 0) {
                return;
            }

            var arr = el.find('.darr, .rarr');
            if (arr.size() <= 0) {
                arr = $('<i class="icon16 darr">');
                el.prepend(arr);
            }
            var newStatus;
            var id = el.attr('id');
            var oldStatus = arr.hasClass('darr') ? 'shown' : 'hidden';

            var hide = function () {
                el.parent().find('ul.collapsible').hide();
                arr.removeClass('darr').addClass('rarr');
                newStatus = 'hidden';
                el.trigger('collapsible', ['hide']);
            };
            var show = function () {
                el.parent().find('ul.collapsible').show();
                arr.removeClass('rarr').addClass('darr');
                newStatus = 'shown';
                el.trigger('collapsible', ['show']);
            };

            switch (action) {
                case 'toggle':
                    if (oldStatus == 'shown') {
                        hide();
                    } else {
                        show();
                    }
                    break;
                case 'restore':
                    if (id) {
                        var status = $.storage.get('contacts/collapsible/' + id);
                        if (status == 'hidden') {
                            hide();
                        } else {
                            show();
                        }
                    }
                    break;
                case 'uncollapse':
                    show();
                    break;
                //case 'collapse':
                default:
                    hide();
                    break;
            }

            // save status in persistent storage
            if (id && newStatus) {
                $.storage.set('shop/kmsuppliers/collapsible/' + id, newStatus);
            }
        },
        /** Collapse sections in sidebar according to status previously set in $.storage */
        restoreCollapsibleStatusInSidebar: function () {
            $("#kmsuppliers .collapse-handler").each(function (i, el) {
                $.wa.shopKmSuppliers.collapseSidebarSection(el, 'restore');
            });
        },

        highlightSidebar: function () {
            var currentHash = this.cleanHash(location.hash);
            var partialMatch = false;
            var match = false;
            $('#kmsuppliers-sidebar').find('li a').each(function (k, v) {
                v = $(v);
                var h = $.wa.shopKmSuppliers.cleanHash(v.attr('href'));

                // Perfect match?
                if (h == currentHash) {
                    match = v;
                    return false;
                }

                // Partial match? (e.g. for urls that differ in paging only)
                if (!partialMatch && h.length > 2 && currentHash.substr(0, h.length) === h) {
                    partialMatch = v;
                }
            });

            if (!match && partialMatch) {
                match = partialMatch;
            }

            if (match) {
                $('#kmsuppliers-sidebar').find('.selected').removeClass('selected');

                // Only highlight items that are outside of dropdown menus
                if (match.parents('ul.dropdown').size() <= 0) {
                    var p = match.parent();
                    while (p.size() > 0 && p[0].tagName.toLowerCase() != 'li') {
                        p = p.parent();
                    }
                    if (p.size() > 0) {
                        p.addClass('selected');
                    }
                }
            }
        },

        relatedSku: function (el, callback) {
            var $el = $(el),
                $wrapper = $el.closest('[data-kmsupplier="related"]'),
                $cancel = $wrapper.find('[data-kmsupplier-action="cancel"]'),
                $additional_links = $cancel.closest('div'),
                $search_wrapper = $wrapper.find('[data-kmsupplier="product-search"]'),
                $search = $('<input type="search" placeholder="Поиск товаров" data-kmsupplier-action="product-search">'),
                $product_wrapper = $('<div data-kmsupplier="product-search-result" class="search-result">'),
                $related_product_wrapper = $el.closest('[data-kmsupplier-skuid]').find('[data-kmsupplier-product-id]'),
                product_id = $related_product_wrapper.data("kmsupplier-product-id");

            $el.hide();
            $additional_links.show();

            $search_wrapper.html($search);
            $search.after($product_wrapper);

            $search_wrapper.off('click', 'button[name="related"]').on('click', 'button[name="related"]', function (e) {
                var $this = $(this),
                    $loading = $.wa.shopKmSuppliers.showLoading($this, true),
                    $row = $this.closest('tr'),
                    id = $row.data('kmsupplier-skuid'),
                    supplier_id = $row.data('kmsupplier-id'),
                    shop_sku_id = $wrapper.find('[name="sku"]').val();

                $.post('?plugin=kmsuppliers&module=sku&action=bind', {
                    id: id,
                    shop_sku_id: shop_sku_id,
                    supplier_id: supplier_id
                }, function (r) {
                    if (r.status === 'ok') {
                        if (r.data.product_id && $related_product_wrapper.find('a').length) { // replace existing product
                            $related_product_wrapper.data("supplier-product-id", r.data.product_id);
                            var href = $related_product_wrapper.find('a').attr('href');
                            $related_product_wrapper.find('a').attr('href', href.replace('product/' + product_id, 'product/' + r.data.product_id)).html(r.data.product_name + ' <span class="small">(' + r.data.shop_sku_name + ')</span>');

                            $search_wrapper.empty();
                            $el.show();
                            $additional_links.hide();
                        } else { // hide from new skus table
                            $row.hide(400, function () {
                                $(this).remove()
                            });
                        }
                        $row.data('kmsupplier-shopskuid', r.data.shop_sku_id);
                        callback.call(el);
                    } else {
                        alert(r.errors);
                    }
                    $loading.remove();
                }, 'json')
            });

            $cancel.on('click', function (e) {
                e.preventDefault();

                $el.show();
                $search_wrapper.empty();
                $additional_links.hide();
            });

            $wrapper.find('[data-kmsupplier-action="product-search"]').autocomplete({
                source: '?plugin=kmsuppliers&module=backend&action=autocomplete',
                minLength: 3,
                delay: 300,
                select: function (event, ui) {
                    var $loading = $.wa.shopKmSuppliers.showLoading($product_wrapper, true),
                        $row = $(this).closest('tr'),
                        supplier_id = $row.data('kmsupplier-id');
                    $.post('?plugin=kmsuppliers&module=sku&action=select', {
                            id: ui.item.id,
                            sid: supplier_id
                        }, function (r) {
                        $loading.remove();
                        if (r.status === 'ok') {
                                var $skus = '<select name="sku"><option value="0">Не связывать</option>',
                                    $related = $('<button name="related" class="small">Связать</button>');

                                $product_wrapper.html($('<a href="{$wa_app_url}?action=products#/product/' + r.data.product_id + '/" target="_blank">' + r.data.product + '</a>'));
                            if (r.data.skus) {
                                $.each(r.data.skus, function (i, el) {
                                    var sku_name = el.name ? el.name + ' (' + el.sku + ')' : el.sku,
                                        selected = r.data.count == 1 ? ' selected="selected"' : "";

                                    $skus += '<option value="' + el.id + '"' + selected + '>' + sku_name + '</option>';
                                });
                                $product_wrapper.append($($skus));
                                $product_wrapper.append($related);
                            } else {
                                $product_wrapper.append('<p class="small">Все артикулы этого товара уже связаны с этим поставщиком</p>');
                            }
                        }
                    }, 'json');
                    return false;
                },
                close: function (event, ui) {
                }
            });
        },
        excludeSku: function (el, callback) {
            var $this = $(el),
                checked = $this.prop('checked'),
                $loading = $.wa.shopKmSuppliers.showLoading($this, true),
                $row = $this.closest('tr'),
                id = $row.data('kmsupplier-skuid');

            if (id === 'all') {
                if (!confirm($this.attr('title'))) {
                    $loading.remove();
                    $this.prop('checked', !checked);
                    return false;
                }
                id = [];
                $row.closest('table').find('tbody tr').each(function(i, elem){
                    id.push($(elem).data('kmsupplier-skuid'));
                });
            }
            $.post('?plugin=kmsuppliers&module=sku&action=exclude', { exclude: checked ? 1 : 0, id: id }, function(r) {
                if (r.status === 'ok') {
                    //$row.hide(400, function () {
                    //    $(this).remove();
                    //});
                    if (r.data === 'all excluded') {
                        $.wa.shopKmSuppliers.redispatch();
                    } else {
                        $row.data('kmsupplier-shopskuid', r.data.shop_sku_id);
                    }
                    callback.call(el);
                }
                $loading.remove();
            }, 'json')
        },
        excludeSkusByIds: function (ids, checked, callback) {
            var $this = $(this),
                $loading = $.wa.shopKmSuppliers.showLoading($this, true);

            $.post('?plugin=kmsuppliers&module=sku&action=exclude', { exclude: checked, id: ids }, function(r) {
                if (r.status === 'ok') {
                    //$row.hide(400, function () {
                    //    $(this).remove();
                    //});
                    // if (r.data === 'all excluded') {
                        $.wa.shopKmSuppliers.redispatch();
                    // } else {
                    //     $row.data('kmsupplier-shopskuid', r.data.shop_sku_id);
                    // }
                    callback.call(this);
                }
                $loading.remove();
            }, 'json')
        },
        relatedRemoveSku: function (el, callback) {
            var $this = $(el),
                $loading = $.wa.shopKmSuppliers.showLoading($this, true),
                $row = $this.closest('tr'),
                id = $row.data('kmsupplier-skuid');

            $.post('?plugin=kmsuppliers&module=sku&action=unbind', { id: id }, function(r) {
                if (r.status === 'ok') {
                    $row.hide(400, function () {
                        $(this).remove();
                    });
                    //$row.data('kmsupplier-shopskuid', r.data.shop_sku_id);
                    callback.call(el);
                }
                $loading.remove();
            }, 'json')
        },
        suppliersSortable: function () {
            $('#kmsidebar-suppliers').sortable({
                item: '[data-supplier-id]',
                opacity: 0.75,
                distance: 5,
                appendTo: 'body',
                tolerance: 'pointer',
                classes: {
                    'ui-sortable-helper': 'shadowed'
                },
                start: function (e, ui) {
                    ui.placeholder.height(ui.helper.outerHeight());
                },
                stop: function (event, ui) {
                    var getOrder = function () {
                        var data = [];
                        $('#kmsidebar-suppliers').find('[data-supplier-id]').each(function (i) {
                            var $this = $(this);
                            data.push({
                                id: $this.data('supplier-id'),
                                order: i
                            });
                        });
                        return data;
                    };

                    var updateSort = function () {
                        $.post(
                            '?plugin=kmsuppliers&module=supplier&action=sort',
                            {
                                data: getOrder()
                            },
                            function (r) {
                                if (r.status === 'ok') {
                                } else {
                                    alert(r.errors);
                                }
                            },
                            'json'
                        );
                    };

                    updateSort();
                }
            });
        }
    };
})(jQuery);