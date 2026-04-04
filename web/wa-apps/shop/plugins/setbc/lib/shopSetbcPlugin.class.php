<?php

class shopSetbcPlugin extends shopPlugin
{

    public function handlerBackendSettings()
    {
        if (wa()->whichUI('shop') !== '1.3') return;
        $this->addJs('js/setbc.settings.js');
        $this->addCss('css/setbc.css');
        return array(
            'sidebar_middle_li' => '<li><a href="?action=settings#/setbc/"><i class="icon16 setbc shuffle"></i>Управление товарами</a></li>'
        );
    }

    public static function settingsCronCommand()
    {
        $apps = wa()->getApps(true);
        if (isset($apps['hosting']) || isset($apps['cloud'])) {
            $html = 'Для автоматического запуска всех правил укажите в приложении <i>Облако</i> команду для приложения <i>ShopScript</i>:&nbsp;&nbsp; <code>setbcPlugin</code>
<br><span>Подробную информацию <a class="inline-link setbc-rules-runner" href="https://support.webasyst.ru/8372/webasyst-cloud-cron/" target="_blank">см. в статье</a></span>';
        } else {
            $html = 'Для автоматического запуска всех правил используйте команду в вашем планировщике заданий:<br><br><i>[путь до интерпретатора PHP]<strong>/php &nbsp;&nbsp;' . wa()->getConfig()->getRootPath() . '/cli.php shop setbcPlugin</strong></i><br>
		<br><br>Путь до интерпретатора php, а так же информацию о том, как создавать задания для cron, вы можете уточнить у своего хостинг-провайдера<br><br><br>';
        }
        return $html;
    }

    public function handlerReset()
    {
        $tables = include($this->path . ('lib/config/db.php'));
        $model = new waModel();
        foreach ($tables as $table => $data) {
            try {
                $model->exec('TRUNCATE ' . $table);
            } catch (Exception $e) {
                continue;
            }
        }
    }

    public function getPath()
    {
        return $this->path;
    }
}
