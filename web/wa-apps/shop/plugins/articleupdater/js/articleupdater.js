window.addEventListener('load', function () {
    var head = document.getElementsByTagName('head')[0];
    if (typeof articleupdater_windowOld !== 'undefined') {
        if (typeof webix === 'undefined') {
            var wx = document.createElement('script');
            wx.setAttribute('src', articleupdater_windowOld.webix_url);
            head.appendChild(wx);
        }
    } else if (typeof articleupdater_window !== 'undefined') {
        articleupdaterThemeLoad(articleupdater_window);

    }
});
var articleupdaterThemeLoad = function (prm = {}) {
        var head = document.getElementsByTagName('head')[0],
            theme = 'light', html = document.querySelector("html");
        if (html) {
            theme = html.getAttribute('data-theme');
        }
        if (theme === 'dark') {
            if (!prm.webix_css_url) {
                return;
            }
            var linkNode = document.createElement('link');
            linkNode.setAttribute('href', prm.webix_css_url);
            linkNode.setAttribute('rel', 'stylesheet');
            linkNode.setAttribute('data-theme', 'dark');
            head.appendChild(linkNode);
        } else {
            var linkNode = head.querySelector("link[data-theme='dark']");
            if (linkNode) {
                head.removeChild(linkNode);
            }
        }
    },
    articleupdaterSkusStart = function (event) {
        var te = document.querySelector('#js-sku-modifications-section .s-section-header > div');
        var sb = document.querySelector('.articleupdater-skus-button');
        if (te && !sb && articleupdater_window.premium) {
            var button = document.createElement('button');
            button.classList.add('button', 'light-gray', 'rounded', 'small', 'articleupdater-skus-button');
            button.setAttribute("onclick", "articleupdaterStart()");
            button.innerHTML = '<i class="fas fa-hashtag"></i> <span class="s-name">' + articleupdater_window.plugin_name + '</span>';
            te.append(button);
        }
        if (parseInt(articleupdater_window.showList) && articleupdater_window.premium) {
            setTimeout(function () {
                var productsList = event.querySelector('#js-products-list-page');
                if (!productsList) {
                    return
                }
                var prds = productsList.querySelectorAll('.vue-products-table-field[data-feature-id=sku]');
                if (!prds.length) {
                    prds = productsList.querySelectorAll('.vue-products-table-field[data-feature-id=name]');
                }
                if (!prds) {
                    return
                }
                for (var i = 0, len = prds.length; i < len; i++) {
                    var a = document.createElement('a')
                    a.innerHTML = articleupdater_window.locale['List of codes'];
                    prds[i].parentElement.append(a);
                    a.addEventListener("click", function (e) {
                        articleupdaterListCodes(e, e.target.closest('[data-product-id]'));
                    });
                }
            }, 500);
        }
    },
    articleupdaterListCodes = function (event, parent) {
        webix.ready(function () {
            if (!parent) {
                return;
            }
            var product_id = parent.getAttribute('data-product-id');
            if (!product_id) {
                return;
            }
            webix.ajax().post('?plugin=articleupdater', {_csrf: webix.storage.cookie.getRaw('_csrf'), getList: product_id}).then(function (data) {
                var au_r = data.json(),
                    offsetEl = webix.html.offset(event.target.parentElement),
                    getListWindow = webix.ui({
                        view: "popup",
                        minHeight: offsetEl.height,
                        maxHeight: 150,
                        zIndex: 9999,
                        position: function (state) {
                            state.left = offsetEl.x + offsetEl.width; // fixed values
                            state.top = offsetEl.y;
                        },
                        body: {
                            view: "list",
                            select: 'auto',
                            data: webix.copy(au_r.skus),
                            template: function (obj) {
                                if (obj.sku) {
                                    return `${obj.sort}. ${obj.sku} <i class="mdi mdi-arrow-top-right" style="float: right;"></i>`;
                                }
                                return `${$obj.sort}. ${articleupdater_window.locale["Not specified"]}`;
                            },
                            on: {
                                onItemClick: function (id, e) {
                                    if ((e.target || e.srcElement).classList.contains("mdi-arrow-top-right")) {
                                        window.open(au_r.url, '_blank')
                                    } else {
                                        if (this.getItem(id) && typeof this.getItem(id).sku !== 'undefined') {
                                            articleupdaterToClipboard(this.getItem(id).sku, articleupdater_window);
                                        }
                                    }
                                }
                            }
                        }
                    });
                getListWindow.show();
            });
        });
    },
    articleupdaterStart = function () {
        if (typeof articleupdater_window !== 'undefined') {
            articleupdaterThemeLoad(articleupdater_window);
        }
        webix.ready(function () {
            if ($$("au_windowForm")) {
                $$("au_windowForm").destructor();
            }
            if ($$("au_windowTable")) {
                $$("au_windowTable").destructor();
            }
            var au_params = {_csrf: webix.storage.cookie.getRaw('_csrf')}, newVer = false, products = [];
            if (typeof articleupdater_window !== 'undefined') {
                newVer = true;
                products = articleupdater_window;
            } else {
                products = $.product_list.getSelectedProducts(true);
            }
            var au_settings = {};
            if (typeof articleupdater_windowOld !== 'undefined') {
                au_settings = articleupdater_windowOld;
            }
            if (typeof articleupdater_window !== 'undefined') {
                au_settings = articleupdater_window;
            }


            webix.ajax().post('?plugin=articleupdater', au_params).then(function (data) {
                var au_data = data.json();
                var settingsLoad = {};
                for (id in au_data.settings) {
                    if (typeof au_data.settings[id] === 'object') {
                        for (let i = 0; i < Object.keys(au_data.settings[id]).length; i++) {
                            settingsLoad["settings[" + id + "][" + i + "]"] = au_data.settings[id][i];
                        }
                    } else {
                        settingsLoad["settings[" + id + "]"] = au_data.settings[id];
                    }
                }
                var au_window = webix.ui({
                    view: "window",
                    position: "center",
                    modal: true,
                    move: true,
                    close: true,
                    adjust: true,
                    escHide: true,
                    zIndex: 9999,
                    maxWidth: 800,
                    minHeight: 500,
                    head: products.count ? au_data.locale["Update codes articles %d"].replace('%d', products.count + ' ' + au_data.locale["prod."]) : `<span class='webix_error'>${au_data.locale["Please select at least one product"]}</span>`,
                    body: {
                        rows: [
                            {
                                borderless: true,
                                autoheight: true,
                                css: {"text-align": "center"},
                                hidden: !au_settings.v2,
                                template: au_settings.v2
                            },
                            {
                                view: "form",
                                id: "au_windowForm",
                                data: settingsLoad,
                                elements: [
                                    {
                                        hidden: products.count ? false : true,
                                        rows: [
                                            {
                                                view: "datatable",
                                                id: "au_windowTable",
                                                autoConfig: true,
                                                height: 300,
                                                tooltip: true,
                                                editable: true,
                                                drag: true,
                                                dragscroll: true,
                                                scroll: 'y',
                                                data: au_data.settings.elements,
                                                columns: [
                                                    {id: "drag", header: "", template: `<i class="mdi mdi-menu webix_drag_handle"></i>`, adjust: true, headermenu: false, tooltip: false},
                                                    {
                                                        id: "field",
                                                        tooltip: au_data.locale["Field"],
                                                        header: au_data.locale["Field"],
                                                        minWidth: 200,
                                                        editor: "select",
                                                        options: au_data.options,
                                                    },
                                                    {
                                                        id: "value",
                                                        header: au_data.locale["Text"],
                                                        editor: "text",
                                                        fillspace: true,
                                                        tooltip: function (obj) {
                                                            if (obj.field === 'category_name') {
                                                                return au_data.locale["To use the desired category, go to it and perform the update!"];
                                                            }
                                                            if (obj.field === 'text') {
                                                                return au_data.locale["Text or separator"];
                                                            }
                                                            return '';
                                                        },
                                                        template: function (obj) {
                                                            if (obj.field === 'category_name') {
                                                                return typeof is_hash !== 'undefined' && is_hash ? au_data.locale["The name of the current category"] : au_data.locale["The name of the root product category"];
                                                            }
                                                            if (obj.field !== 'text') {
                                                                return '';
                                                            }
                                                            return obj.value || '';
                                                        }
                                                    },
                                                    {
                                                        id: "length",
                                                        tooltip: au_data.locale["Shorten to N characters"],
                                                        header: [{height: 20, text: au_data.locale["Short."], css: {"text-align": "center"}}],
                                                        editor: "text",
                                                        adjust: true,
                                                        css: {"text-align": "center"},
                                                        editFormat: function (value) {
                                                            value = value.match(/\d+/g);
                                                            return value > 0 ? value.join('') : '';
                                                        },
                                                        editParse: function (value) {
                                                            value = value.match(/\d+/g);
                                                            return value > 0 ? value.join('') : '';
                                                        },
                                                    },
                                                    {
                                                        id: "register",
                                                        tooltip: au_data.locale["Upper register"],
                                                        header: [{height: 20, text: au_data.locale["Up.Reg"], css: {"text-align": "center"}}],
                                                        options: {
                                                            "true": "On",
                                                            "false": "Off",
                                                            "undefined": "Off"
                                                        },
                                                        template: "{common.checkbox()}",
                                                        editor: "checkbox",
                                                        adjust: true,
                                                        css: {"text-align": "center"}
                                                    },
                                                    {
                                                        id: "translate",
                                                        tooltip: au_data.locale["Translate"] + ' ' + au_data.locale["in Latin"],
                                                        header: [{height: 20, text: au_data.locale["Translat."], css: {"text-align": "center"}}],
                                                        options: {
                                                            "true": "On",
                                                            "false": "Off",
                                                            "undefined": "Off"
                                                        },
                                                        template: "{common.checkbox()}",
                                                        editor: "checkbox",
                                                        adjust: true,
                                                        css: {"text-align": "center"}
                                                    },
                                                    {
                                                        id: 'delete',
                                                        header: "",
                                                        width: 40,
                                                        tooltip: false,
                                                        headermenu: false,
                                                        css: "cursor-pointer",
                                                        template: '<i class="mdi mdi-24px mdi-close webix_icon-red"></i>',
                                                    }
                                                ],
                                                on: {
                                                    onBeforeDrag: function (ctx, e) {
                                                        return (e.target || e.srcElement).classList.contains("webix_drag_handle");
                                                    },
                                                    onBeforeEditStart: function (cell, a) {
                                                        var table = this,
                                                            item = table.getItem(cell);
                                                        if (typeof item !== 'undefined') {
                                                            if (cell.column === 'value' && item.field !== 'text') {
                                                                return false;
                                                            }
                                                        }
                                                    },
                                                    onAfterLoad: function (act) {
                                                        this.hideOverlay();
                                                        if (!this.count()) {
                                                            this.showOverlay(au_data.locale["Add data to generate"]);
                                                            setTimeout(function () {
                                                                $$("au_buttonUpdate").disable();
                                                            }, 200);
                                                        } else {
                                                            setTimeout(function () {
                                                                $$("au_buttonUpdate").enable();
                                                            }, 200);
                                                        }
                                                    },
                                                    onItemClick: function (act) {
                                                        var table = this,
                                                            item = table.getItem(act.row);
                                                        if (act.column === 'delete') {
                                                            webix.confirm({
                                                                text: au_data.locale["Delete"] + '?',
                                                                type: 'confirm-error',
                                                                ok: au_data.locale["Delete"],
                                                                cancel: au_data.locale["Cancel"],
                                                            }).then(function (result) {
                                                                table.remove(item.id);
                                                                table.callEvent("onAfterLoad")
                                                            });
                                                        }
                                                    },
                                                }
                                            },
                                            {
                                                cols: [
                                                    {
                                                        view: 'button',
                                                        value: au_data.locale["Add"],
                                                        autowidth: true,
                                                        css: "webix_primary",
                                                        click: function () {
                                                            var table = $$("au_windowTable");
                                                            if (!au_settings.premium && table.count() >= 6) {
                                                                $$("au_v2bounce").setHTML(au_settings.v2bounce)
                                                                setTimeout(function () {
                                                                    $$("au_v2bounce").setHTML('')
                                                                }, 2000)
                                                                return;
                                                            }
                                                            table.add({
                                                                field: "text",
                                                                length: "5",
                                                                register: "0",
                                                            });
                                                            table.callEvent("onAfterLoad")
                                                        }
                                                    },
                                                    {
                                                        view: "template",
                                                        id: "au_v2bounce",
                                                        borderless: true,
                                                        autoheight: true,
                                                        autowidth: true,
                                                    }
                                                ]
                                            },
                                            {
                                                cols: [
                                                    {
                                                        view: "switch",
                                                        name: "settings[auto]",
                                                        hidden: !au_settings.admin,
                                                        label: au_data.locale["Auto generation when saving if empty"],
                                                        labelWidth: 255,
                                                        width: 320,
                                                        labelAlign: "right",
                                                        on: {
                                                            onChange: function (value, old, who) {
                                                                au_params.auto = value;
                                                                webix.ajax().post('?plugin=articleupdater', au_params).then(function (data) {
                                                                    var r = data.json();
                                                                    if (who === 'user') {
                                                                        webix.message({type: r.auto > 0 ? 'success' : 'error', text: au_data.locale["Autogeneration %d"].replace('%d', " " + (r.auto > 0 ? au_data.locale["On"] : au_data.locale["Off"]))});
                                                                    }
                                                                    var au_iconAuto = document.querySelector('.au_iconAuto');
                                                                    if (au_iconAuto) {
                                                                        if (au_iconAuto.tagName === 'SPAN') {
                                                                            au_iconAuto.style.display = r.auto > 0 ? 'block' : 'none';
                                                                        }
                                                                    }
                                                                    if (au_settings.admin) {
                                                                        if (r.auto > 0) {
                                                                            $$("au_cron").show();
                                                                        } else {
                                                                            $$("au_cron").hide();
                                                                        }
                                                                    }
                                                                });
                                                            }
                                                        }
                                                    },
                                                    {
                                                        view: "switch",
                                                        name: "settings[showList]",
                                                        hidden: typeof articleupdater_window === 'undefined' || !au_settings.premium,
                                                        label: au_data.locale["Show the list of items in the product table"],
                                                        labelWidth: 290,
                                                        width: 350,
                                                        labelAlign: "right",
                                                        on: {
                                                            onChange: function (value, old, who) {
                                                                au_params.showList = value;
                                                                if (typeof articleupdater_window !== 'undefined') {
                                                                    articleupdater_window.showList = value;
                                                                }
                                                                webix.ajax().post('?plugin=articleupdater', au_params);
                                                            }
                                                        }
                                                    },
                                                    {}
                                                ]
                                            },
                                            {
                                                id: "au_cron",
                                                hidden: true,
                                                rows: [
                                                    {
                                                        borderless: true,
                                                        autoheight: true,
                                                        css: {"text-align": "center"},
                                                        template: au_settings.cli.description,
                                                    },
                                                    {
                                                        borderless: true,
                                                        autoheight: true,
                                                        css: {"text-align": "center"},
                                                        template: `<span style="font-weight: bold;">${au_settings.cli.task}</span>`,
                                                    },
                                                ]
                                            },
                                            {
                                                view: "counter",
                                                name: "settings[min_id_count]",
                                                labelPosition: "left",
                                                labelWidth: 350,
                                                min: 1,
                                                max: 20,
                                                step: 1,
                                                label: au_data.locale["Min. number of characters"] + " (" + au_data.locale["missing characters"] + " = 0)",
                                                title: function (obj) {
                                                    return obj.value;
                                                }
                                            },
                                            {height: 10},
                                            {
                                                cols: [
                                                    {},
                                                    {
                                                        view: "button",
                                                        id: "au_buttonUpdate",
                                                        value: au_data.locale["Update"],
                                                        css: "webix_primary",
                                                        disabled: true,
                                                        tooltip: au_data.locale["Add/Update the article codes of the selected products"],
                                                        click: function () {
                                                            webix.confirm({
                                                                    title: au_data.locale["Update/Add a SKU for %d!<br>You sure?"].replace('%d', products.count + ' ' + au_data.locale["prod."]),
                                                                    type: "confirm-success",
                                                                    ok: au_data.locale["To perform"],
                                                                    cancel: au_data.locale["Cancel"],
                                                                }
                                                            ).then(function () {
                                                                au_params.update = true;
                                                                var form = $$('au_windowForm'),
                                                                    values = form.getValues(),
                                                                    table = $$('au_windowTable'),
                                                                    order = Object.values(table.data.order),
                                                                    pull = [];
                                                                for (let i = 0; i < order.length; i++) {
                                                                    if (typeof table.data.pull[order[i]] !== 'undefined') {
                                                                        pull.push(table.data.pull[order[i]]);
                                                                    }
                                                                }
                                                                values['settings[elements]'] = pull;//Object.values(table.data.pull);
                                                                au_window.showProgress({type: "icon", delay: 500});
                                                                webix.ajax().post('?plugin=articleupdater', Object.assign(au_params, values)).then(function (data) {
                                                                    var r = data.json();
                                                                    if (!newVer) {
                                                                        $.products.dispatch();
                                                                    }
                                                                    au_window.hideProgress();
                                                                    au_window.close();
                                                                });
                                                            });
                                                        }
                                                    },
                                                    {},
                                                    {
                                                        view: "button",
                                                        value: au_data.locale["Delete"],
                                                        css: "webix_danger",
                                                        tooltip: au_data.locale["Delete article codes of selected products"],
                                                        click: function () {
                                                            webix.confirm({
                                                                    title: au_data.locale["The SKU codes are %d will be removed!<br>You sure?"].replace('%d', products.count + ' ' + au_data.locale["prod."]),
                                                                    type: "confirm-warning",
                                                                    ok: au_data.locale["Delete"],
                                                                    cancel: au_data.locale["Cancel"],
                                                                }
                                                            ).then(function () {
                                                                au_window.showProgress({type: "icon", delay: 500});
                                                                au_params.clear = true;
                                                                var form = $$('au_windowForm');
                                                                webix.ajax().post('?plugin=articleupdater', Object.assign(au_params, form.getValues())).then(function (data) {
                                                                    au_window.hideProgress();
                                                                    au_window.close();
                                                                });
                                                            });
                                                        }
                                                    },
                                                    {},
                                                    {
                                                        view: "button",
                                                        value: au_data.locale["Close"],
                                                        click: function () {
                                                            au_window.close();
                                                        }
                                                    },
                                                    {},
                                                ]
                                            }
                                        ]
                                    }
                                ],
                                on: {
                                    onAfterLoad: function () {
                                        var values = this.getValues();
                                        setTimeout(function () {
                                            for (id in values) {
                                                if (!$$(id)) {
                                                    continue;
                                                }
                                                if (typeof $$(id).config.type !== 'undefined' && $$(id).config.type === 'fields') {
                                                    $$(id).getParentView().getChildViews()[2].hide();
                                                    if (values[id] === 'text') {
                                                        $$(id).getParentView().getChildViews()[2].show();
                                                    }
                                                }
                                            }
                                        }, 100);
                                    },
                                    onChange: function () {
                                        this.callEvent("onAfterLoad")
                                    },
                                }
                            }
                        ]
                    },
                    on: {
                        onBeforeShow: function () {
                            webix.extend(this, webix.ProgressBar);
                            var form = $$('au_windowForm'),
                                au_param = products.serialized,
                                is_hash = false;
                            for (id in au_param) {
                                if (au_param[id].name == 'hash') {
                                    is_hash = true;
                                }
                                form.addView({
                                    hidden: true,
                                    view: "text",
                                    name: au_param[id].name == 'hash' ? au_param[id].name : au_param[id].name.replace('[]', '') + '[' + au_param[id].value + ']',
                                    value: au_param[id].value,
                                });
                            }
                        },
                        onHide: function () {
                            if (newVer) {
                                $.wa_shop_products.router.reload().done(function () {
                                    if ($("#js-products-set-templates-dialog").length) {
                                        $("#js-products-set-templates-dialog").data("dialog").close();
                                    } else {
                                        articleupdaterSkusStart();
                                    }
                                });
                            } else {
                                $.products.dispatch();
                            }
                        },
                    },
                });
                au_window.show();
            });
        });
    },
    articleupdaterToClipboard = function (text, au_data) {
        if (text) {
            navigator.clipboard.writeText(`${text}`)
            webix.message({
                text: au_data.locale["The text has been copied to the clipboard"],
                type: "success",
            });
        }
    }