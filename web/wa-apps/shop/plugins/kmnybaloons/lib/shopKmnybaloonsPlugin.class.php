<?php

class shopKmnybaloonsPlugin extends shopPlugin
{
    public function frontendHeaderHanfler()
    {
        $settings = $this->getSettings();
        if (!empty($settings['enable'])) {
            $is_mobile = false;
            if (empty($settings['mobile']) && ($is_mobile = waRequest::isMobile())) {
                return false;
            }
            $this->addCss('css/kmnybaloons.min.css');

            $urls = !empty($settings['urls']) ? explode("\n", $settings['urls']) : array();
            array_walk($urls, 'trim');

            $view = wa()->getView();
            $view->assign('margin', !empty($settings['margin']) ? (int)$settings['margin'] : 0);
            $view->assign('real_margin', !empty($settings['real_margin']) ? (int)$settings['real_margin'] : 0);
            $view->assign('color', !empty($settings['color']) ? $settings['color'] : '#000000');
            $view->assign('assets_path', $this->getPluginStaticUrl());
            $view->assign('sound', !empty($settings['enable_sound']));
            $view->assign('mobile', !empty($settings['mobile']) && $is_mobile);
            $view->assign('keys', !empty($settings['enable_keys']));
            $view->assign('bounce_random', !empty($settings['bounce_random']));
            $view->assign('kmnybaloons_urls', json_encode($urls));

            return $view->fetch($this->path . '/templates/baloons.html');
        }

        return false;
    }

    public static function colorControl($name, $params)
    {
        $wa_url = wa()->getRootUrl();
        $version = wa()->getVersion();
        $html = <<<HTML
 <div data-kmnybaloons-color>
    <input id="kmnybaloons_shop_kmnybaloons_color" type="text" name="{$name}" class="input" value="{$params['value']}">
    <i class="icon16 color" style="cursor:pointer;"></i>
    <div class="js-colorpicker"></div>
    <br><a href="javascript:void(null);" class="small">прозрачный</a>
    <br><span class="hint">Цвет в шестнадцатиричном виде #000000</span>
</div>
<link rel="stylesheet" href="{$wa_url}wa-content/js/farbtastic/farbtastic.css" type="text/css" />
<script>
(function() {
    $.ajax({
        dataType: "script",
        url: "{$wa_url}wa-content/js/farbtastic/farbtastic.js?v={$version}",
        cache: true
    }).done(function() {
        var f = $('[data-kmnybaloons-color]'),
            input = f.find('[name="shop_kmnybaloons[color]"]'),
            colorpicker_wrapper = f.find('.js-colorpicker').hide(),
            icon = f.find('i.icon16.color');

        f.on('click', 'a.small', function(e) {
           input.val('transparent').trigger('change');  
        });
        
        var farbtastic = $.farbtastic(colorpicker_wrapper, setColor);
        farbtastic.widgetCoords = function (event) {
            var offset = $(farbtastic.wheel).offset();
            return { x: (event.pageX - offset.left) - farbtastic.width / 2, y: (event.pageY - offset.top) - farbtastic.width / 2 };
        };

        icon.css('cursor', 'pointer').click(function() {
            colorpicker_wrapper.slideToggle();
        });

        setColor(input.val() || '#000000');

        input.on('change keyup', function() {
            icon.css('background', input.val());
            farbtastic.setColor(input.val());
        });

        function setColor(color) {
            icon.css('background', color);
            farbtastic.setColor(color);
            input.val(color);
        }
    });
}());
</script>
HTML;

        return $html;
    }
}
