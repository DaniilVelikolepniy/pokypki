<?php

/**
 * @author Nikolay Ivanov <megazubr@gmail.com>
 */

/**
 * класс для эмуляции экшена alaali в бэкэнде(редактирование продукта)
 */
class shopProductAlaaliAction extends waViewAction {
    public function execute() {
        $this->setTemplate(wa('shop')->getAppPath().'/plugins/alaali/templates/actions/backend/autoclick.html');
    }
}
