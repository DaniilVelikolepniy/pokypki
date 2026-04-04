<?php

/*
//Сopyright "WA-Master ©"
//Plugin for framework "Webasyst Shop Script"
//The author of the plugin 'Snooper'- "snooper@ylig.ru"
*/

class shopArticleupdaterPluginBackendWindowAction extends waViewAction
{

    protected $plugin;

    public function execute()
    {
        $this->plugin = wa()->getPlugin('articleupdater');
        $is_premium = shopArticleupdaterLicensing::checkIsPremium();
        if ($product_id = waRequest::post('product_id', 0, waRequest::TYPE_INT)) {
            $hash = 'id/' . $product_id;
            $skus = waRequest::post('skus', null, waRequest::TYPE_STRING_TRIM);
            if (shopProductlabelsPlugin::isJSON($skus)) {
                $skus = json_decode($skus, true);
            }
        } else {
            $product_ids = waRequest::post('product_ids', [], waRequest::TYPE_ARRAY_INT);
            $presentation_id = waRequest::post('presentation_id', null, waRequest::TYPE_INT);
            $hash = '';
            if (!$presentation_id) {
                $hash = 'id/' . join(',', $product_ids);
            } else {
                $presentation = new shopPresentation($presentation_id, true);
                if ($presentation->getFilterId() > 0) {
                    $hash = 'filter/' . $presentation->getFilterId();
                }
            }
        }
        $collection = new shopProductsCollection($hash);
        $total_count = $collection->count();
        $serialized = [];
        foreach (ifempty($product_ids, []) as $id) {
            $serialized[] = [
                "name" => "product_id[]",
                "value" => $id
            ];
        }
        $bounce = [
            'ru_RU' => '<span>В</span><span>&nbsp;</span><span>п</span><span>р</span><span>е</span><span>м</span><span>и</span><span>у</span><span>м</span><span>&nbsp;</span><span>б</span><span>о</span><span>л</span><span>ь</span><span>ш</span><span>е</span>',
            'en_US' => '<span>P</span><span>r</span><span>e</span><span>m</span><span>i</span><span>u</span><span>m</span><span>&nbsp;</span><span>i</span><span>s</span><span>&nbsp;</span><span>m</span><span>o</span><span>r</span><span>e</span>',
        ];
        $this->view->assign('articleupdater_window', [
            'whichUI' => wa()->whichUI(),
            'plugin_name' => $this->plugin->getName(),
            'debug' => waSystemConfig::isDebug(),
            'version' => '?' . (waSystemConfig::isDebug() ? time() : $this->plugin->getVersion()),
            'serialized' => $serialized,
            'count' => $total_count,
            'showList' => $this->plugin->getSettings('showList'),
            'locale' => shopArticleupdaterPlugin::langJS(),
            'cli' => $this->plugin->getCli(),
            'premium' => $is_premium,
            'admin' => wa()->getUser()->isAdmin('shop') || wa()->getUser()->getRights('shop', "articleupdater.settings"),
            'v2' => $is_premium ? '' : '<a href="' . wa_backend_url() . 'installer/store/plugin/shop/articleupdater/" target="_blank">' . _wp('Premium version') . ': ' . _wp('More features') . '</a>',
            'v2bounce' => '<a href="' . wa_backend_url() . 'installer/store/plugin/shop/articleupdater/" target="_blank"><div class="bounce_text">'.$bounce[wa()->getUser()->getLocale()].'</div></a>',

            'webix_css_url' => $this->plugin->getPluginStaticUrl() . 'js/webix-' . shopArticleupdaterPlugin::webix() . '/skins/dark.' . (!waSystemConfig::isDebug() ? 'min.' : null) . 'css?' . (waSystemConfig::isDebug() ? time() : $this->plugin->getVersion()),        ]);
    }
}
