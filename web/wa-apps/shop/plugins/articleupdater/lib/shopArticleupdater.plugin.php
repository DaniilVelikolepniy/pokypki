<?php

/**
 *Сopyright "WA-Master ©"
 *Plugin for framework "Webasyst Shop Script"
 *The author of the plugin 'Snooper'- "snooper@ylig.ru"
 */
class shopArticleupdaterPlugin extends shopPlugin
{
    protected $product_skus_model;

    public static function webix()
    {
        $plugin = wa()->getPlugin('articleupdater');
        $config = include($plugin->path . '/lib/config/plugin.php');
        return ifempty($config['webix']);
    }

    public static function isCronOk()
    {
        return wa()->getSetting('last_cron_time', null, 'shop.articleupdater') + 3600 * 2 > time();
    }

    public static function getCli()
    {
        if ($status = shopArticleupdaterPlugin::isCronOk()) {
            $description = '<div style="color: green;">' . _wp('<b>Cron</b> job is set up properly.') . ' ' . _wp('Last execution time: ') . '<b>' . waDateTime::format('humandatetime', wa()->getPlugin('articleupdater')->getSettings('last_cron_time')) . '</b></div>';
        } else {
            $description = '<div style="color: red;">' . _wp('You do not have cron jobs configured, which are necessary for automatic actions!') . '<br>' .
                _wp('Set up the cron task (<a href="https://developers.webasyst.com/docs/tips/cron/" target="_blank">setup instructions</a>) with the following command in the control panel of your hosting.') . '</div>';
        }
        return [
            'status' => $status,
            'description' => $description,
            'task' => 'php ' . wa()->getConfig()->getRootPath() . '/cli.php shop articleupdaterUpdate',
        ];
    }

    public function backendMenu($order)
    {
        if (wa()->getUser()->isAdmin('shop') || wa()->getUser()->getRights('shop', "articleupdater.%")) {
            $this->addCss('css/flaticon/flaticon.css');
            $this->addCss('css/webix/materialdesignicons.min.css');
            $this->addCss('js/webix-' . self::webix() . '/webix.' . (!waSystemConfig::isDebug() ? 'min.' : null) . 'css');
            $this->addCss('css/articleupdater.' . (!waSystemConfig::isDebug() ? 'min.' : null) . 'css');
            $this->addJs('js/articleupdater.' . (!waSystemConfig::isDebug() ? 'min.' : null) . 'js');
            $is_premium = shopArticleupdaterLicensing::checkIsPremium();
            $bounce = [
                'ru_RU' => '<span>В</span><span>П</span><span>р</span><span>е</span><span>м</span><span>и</span><span>у</span><span>м</span><span>Б</span><span>о</span><span>л</span><span>ь</span><span>ш</span><span>е</span>',
                'en_US' => '<span>P</span><span>r</span><span>e</span><span>m</span><span>i</span><span>u</span><span>m</span><span>I</span><span>s</span><span>M</span><span>o</span><span>r</span><span>e</span>',
            ];
            $params = [
                'cli' => self::getCli(),
                'premium' => $is_premium,
                'admin' => wa()->getUser()->isAdmin('shop') || wa()->getUser()->getRights('shop', "articleupdater.settings"),
                'v2' => $is_premium ? '' : '<a href="' . wa_backend_url() . 'installer/store/plugin/shop/articleupdater/" target="_blank">' . _wp('Premium version') . ': ' . _wp('More features') . '</a>',
                'v2bounce' => '<a href="' . wa_backend_url() . 'installer/store/plugin/shop/articleupdater/" target="_blank"><div class="bounce_text">' . $bounce[wa()->getUser()->getLocale()] . '</div></a>',
                'webix_url' => '/wa-apps/shop/plugins/articleupdater/js/webix-' . self::webix() . '/webix.' . (!waSystemConfig::isDebug() ? 'min.' : null) . 'js',
            ];
            return [
                'aux_li' => '<script>var articleupdater_windowOld = ' . json_encode($params) . ';</script>',
            ];
        }
    }

    public function backendProducts()
    {
        if (wa()->getUser()->isAdmin('shop') || wa()->getUser()->getRights('shop', "articleupdater.products")) {
            return array(
                'toolbar_section' => '<div id="articleupdater-sidebar-block"><ul class="menu-v with-icons compact"><li onclick="articleupdaterStart()"><a href="#" style="display: inline-flex;"><i class="icon16 icon16-articleupdater"></i>' . $this->getName() . '<span class="au_iconAuto" title="' . _wp('Auto generation when saving if empty') . '"' . (!$this->getSettings('auto') ? ' style="display: none;"' : null) . '>(' . _wp('auto') . ')</span></a></li></ul></div>'
            );
        }
    }

    public function productPresave($params)
    {
        if ($this->getSettings('auto')) {
            foreach ($params['new_data']['skus'] as $id => $sku) {
                if ($id < 0) {
                    $sku['sku'] = '';
                    $params['new_data']['skus'][$id] = $sku;
                }
            }
        }
    }

    public function productSave(&$params)
    {
        if ($this->getSettings('auto')) {
            $artUpdate = new shopArticleupdaterPluginBackendController(['product_id' => [$params['data']['id']], 'update' => true, 'productSave' => true]);
            $artUpdate->update();
        }
    }

    public function backendProdMassActions(&$params)
    {
        if (wa()->getUser()->isAdmin('shop') || wa()->getUser()->getRights('shop', "articleupdater.products")) {
            $params['actions']['organize']['actions'][] = [
                'id' => 'articleupdater',
                'pinned' => true,
                'name' => $this->getName(),
                'icon' => '<i class="fas ' . ($this->getSettings('auto') ? 'fa-bolt text-red' : 'fa-hashtag') . ' au_iconAuto"></i>',
                'dialog_url' => wa_backend_url() . 'shop/?plugin=articleupdater&action=window',
            ];
        }
    }

    public function backendProdLayout($params)
    {
        if (wa()->getUser()->isAdmin('shop') || wa()->getUser()->getRights('shop', "articleupdater.product")) {
            $is_premium = shopArticleupdaterLicensing::checkIsPremium();
            if (!$is_premium) {
                $app_settings_model = new waAppSettingsModel();
                $app_settings_model->set(array('shop', 'articleupdater'), 'showList', 0);
            }
            $this->addCss('css/flaticon/flaticon.css');
            $this->addCss('css/webix/materialdesignicons.min.css');
            $this->addCss('js/webix-' . self::webix() . '/webix.' . (!waSystemConfig::isDebug() ? 'min.' : null) . 'css');
            //$this->addCss('js/webix-' . self::webix() . '/skins/dark.' . (!waSystemConfig::isDebug() ? 'min.' : null) . 'css');
            $this->addCss('css/articleupdater.' . (!waSystemConfig::isDebug() ? 'min.' : null) . 'css');
            $this->addJs('js/webix-' . self::webix() . '/webix.' . (!waSystemConfig::isDebug() ? 'min.' : null) . 'js');
            $this->addJs('js/articleupdater.' . (!waSystemConfig::isDebug() ? 'min.' : null) . 'js');
            $product = $params['product'];
            $serialized[] = [
                "name" => "product_id[]",
                "value" => $product['id']
            ];
            $articleupdater_window = [
                'webix_css_url' => $this->getPluginStaticUrl() . 'js/webix-' . self::webix() . '/skins/dark.' . (!waSystemConfig::isDebug() ? 'min.' : null) . 'css?' . (waSystemConfig::isDebug() ? time() : $this->getVersion()),
                'plugin_name' => $this->getName(),
                'debug' => waSystemConfig::isDebug(),
                'version' => '?' . (waSystemConfig::isDebug() ? time() : $this->getVersion()),
                'serialized' => $serialized,
                'count' => 1,
                'showList' => $this->getSettings('showList'),
                'locale' => shopArticleupdaterPlugin::langJS(),
                'premium' => $is_premium,
                'cli' => $this->getCli(),
                'admin' => wa()->getUser()->isAdmin('shop') || wa()->getUser()->getRights('shop', "articleupdater.settings"),
                'v2' => $is_premium ? '' : '<a href="' . wa_backend_url() . 'installer/store/plugin/shop/articleupdater/" target="_blank">' . _wp('Premium version') . ': ' . _wp('More features') . '</a>',
            ];
            return [
                'top' => '<script>
                            var articleupdater_window = ' . json_encode($articleupdater_window) . ';
                            $(function () {
                                $("#wa-app").on("wa_loaded", function (event, params) {
                                    articleupdaterSkusStart(this, event, params);
                                });
                            });
                        </script>',
            ];
        }
    }

    public function rightsConfig(waRightConfig $config)
    {
        $config->addItem('articleupdater', $this->getName(), 'list', array(
            'items' => [
                'products' => _wp('Products list'),
                'product' => _wp('Product') . ' (' . _wp('Only UI mode >= 2') . ')',
                'settings' => _wp('Settings'),
            ],
            'position' => 'right',
            'hint1' => 'all_checkbox',
        ));
    }

    public static function langJS()
    {
        $locale = [];
        foreach ([
                     'Field',
                     'prod.',
                     'Off',
                     'On',
                     'Add',
                     'Close',
                     'Delete',
                     'Update',
                     'Cancel',
                     'To perform',
                     'Translate',
                     'in Latin',
                     'Upper register',
                     'Up.Reg',
                     'Short.',
                     'Text',
                     'Translat.',
                     'Not specified',
                     'List of codes',
                     'Reduce to N characters',
                     'missing characters',
                     'Min. number of characters',
                     'Add data to generate',
                     'Autogeneration %d',
                     'Update codes articles %d',
                     'Please select at least one product',
                     'The name of the current category',
                     'The name of the root product category',
                     'Auto generation when saving if empty',
                     'Delete article codes of selected products',
                     'Add/Update the article codes of the selected products',
                     'To use the desired category, go to it and perform the update!',
                     'Show the list of items in the product table',
                     //Показать список арт. в таблице товаров
                     'Select text or separator',
                     'Text or separator',
                     'The text has been copied to the clipboard',
                     'Update/Add a SKU for %d!<br>You sure?',
                     'The SKU codes are %d products will be removed!<br>You sure?',
                     'The SKU codes are %d will be removed!<br>You sure?',
                 ] as $l) {
            $locale[$l] = _wp($l);
        }
        return $locale;
    }
}




























