<?php

/**
 * Created by PhpStorm.
 * User: kirillmaramygin
 * Date: 25/02/15
 * Time: 15:26
 */
class shopKmsuppliersPluginSupplierEditAction extends waViewAction
{
    public function execute()
    {
        if (!wa()->getPlugin('kmsuppliers')->getRights('suppliers')) {
            throw new waRightsException(_ws("Access denied"));
        }

        $this->prepareData();

        $id = waRequest::post('id', false, 'int');
        if ($id) {
            $sm = new shopKmsuppliersPluginSupplierModel();

            $supplier = $sm->getById($id);
            if ($supplier) {
                $supplier['settings'] = unserialize($supplier['settings'], ['allowed_classes' => false]);
                //todo: add new discounts (based on category, product name or some flag) + proirity
                $currency_model = new shopCurrencyModel();
                $shop_currency_code = $currency_model->getPrimaryCurrency();

                $this->view->assign(
                    'currency',
                    !empty($supplier['settings']['currency'])
                        ? $supplier['settings']['currency']
                        : $shop_currency_code
                );
                $supplier['discounts'] = unserialize($supplier['discounts'], ['allowed_classes' => false]);

                $supplier['contact'] = null;
                if (!empty($supplier['contact_id'])) {
                    $contact = new waContact($supplier['contact_id']);
                    if ($contact->exists()) {
                        $supplier['contact'] = $contact;
                    }
                }

                $this->view->assign('supplier', $supplier);

                $skum = new shopKmsuppliersPluginSkuModel();
                $count = $skum->countByField('supplier_id', $supplier['id']);
                $this->view->assign('has_articles', $count);
            } else {
                $this->view->assign('errors', 'Поставщик не найден');
            }
        }
    }

    private function prepareData()
    {
        $currency_model = new shopCurrencyModel();
        $shop_currency_code = $currency_model->getPrimaryCurrency();
        $currencies = $currency_model->getCurrencies();
        $this->view->assign('shop_currency', $currencies[$shop_currency_code]);
        $this->view->assign('currencies', $currencies);

        $this->view->assign('zip_exist', extension_loaded('zip'));

        $stock_model = new shopStockModel();
        $stocks = $stock_model->getAll();
        $this->view->assign('stocks', $stocks);

        $csv_settings = [
            'encodings'  => [
                'UTF-8',
                'Windows-1251',
//                    'ISO-8859-1',
//                    'ASCII',
//                    'ArmSCII-8',
//                    'BIG-5',
//                    'CP50220',
//                    'CP50220raw',
//                    'CP50221',
//                    'CP50222',
//                    'CP51932',
//                    'CP850',
//                    'CP866',
//                    'CP932',
//                    'CP936',
//                    'CP950',
//                    'EUC-CN',
//                    'EUC-JP',
//                    'EUC-JP-2004',
//                    'EUC-KR',
//                    'EUC-TW',
//                    'GB18030',
//                    'HZ',
//                    'ISO-2022-JP',
//                    'ISO-2022-JP-2004',
//                    'ISO-2022-JP-MOBILE#KDDI',
//                    'ISO-2022-JP-MS',
//                    'ISO-2022-KR',
//                    'ISO-8859-10',
//                    'ISO-8859-13',
//                    'ISO-8859-14',
//                    'ISO-8859-15',
//                    'ISO-8859-16',
//                    'ISO-8859-2',
//                    'ISO-8859-3',
//                    'ISO-8859-4',
//                    'ISO-8859-5',
//                    'ISO-8859-6',
//                    'ISO-8859-7',
//                    'ISO-8859-8',
//                    'ISO-8859-9',
//                    'JIS',
//                    'JIS-ms',
//                    'KOI8-R',
//                    'KOI8-U',
//                    'SJIS',
//                    'SJIS-2004',
//                    'SJIS-Mobile#DOCOMO',
//                    'SJIS-Mobile#KDDI',
//                    'SJIS-Mobile#SOFTBANK',
//                    'SJIS-mac',
//                    'SJIS-win',
//                    'UCS-2',
//                    'UCS-2BE',
//                    'UCS-2LE',
//                    'UCS-4',
//                    'UCS-4BE',
//                    'UCS-4LE',
//                    'UHC',
//                    'UTF-16',
//                    'UTF-16BE',
//                    'UTF-16LE',
//                    'UTF-32',
//                    'UTF-32BE',
//                    'UTF-32LE',
//                    'UTF-7',
//                    'UTF-8-Mobile#DOCOMO',
//                    'UTF-8-Mobile#KDDI-A',
//                    'UTF-8-Mobile#KDDI-B',
//                    'UTF-8-Mobile#SOFTBANK',
//                    'UTF7-IMAP',
//                    'Windows-1252',
//                    'Windows-1254',
//                    'eucJP-win',
            ],
            'delimiters' => [
                'semicolon' => 'Точка с запятой (;)',
                'comma'     => 'Запятая (,)',
                'tab'       => 'Табуляция',
                'pipe'      => 'Вертикальная черта (|)',
                'colon'     => 'Двоеточие (:)',
            ],
            'enclosures' => [
                'double' => 'Двойные кавычки (")',
                'single' => 'Одинарные кавычки (\')',
            ],
        ];
        $xls_settings = [
            'encodings' => [
                'CP1252',
                'CP1251',
                'CP1250',
                'KOI8-R',
                'UTF-8',
            ],
        ];
        $this->view->assign(compact('csv_settings', 'xls_settings'));

        $this->view->assign('php_ftp', function_exists('ftp_connect'));
    }
}
