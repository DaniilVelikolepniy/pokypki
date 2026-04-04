<?php

/**
 * Class shopKmsuppliersPluginUtilsActions
 */
class shopKmsuppliersPluginUtilsActions extends waJsonActions
{
    /**
     * @var shopKmsuppliersPluginSupplierModel
     */
    protected $supplierModel;

    /**
     * @var shopKmsuppliersPluginSkuModel
     */
    protected $skuModel;

    /**
     * @var array
     */
    protected $supplier;

    /**
     * @var array
     */
    protected $supplierSettings;

    /**
     * @throws waException
     * @throws waRightsException
     */
    private function checkRigths()
    {
        if (!wa()->getPlugin('kmsuppliers')->getRights('suppliers')) {
            throw new waRightsException(_ws("Access denied"));
        }
    }

    /**
     * @throws waException
     * @throws waRightsException
     */
    public function preExecute()
    {
        parent::preExecute();

        $this->checkRigths();

        $this->supplierModel = new shopKmsuppliersPluginSupplierModel();
        $supplierId = waRequest::post('id', waRequest::TYPE_INT, 0);

        if (!$supplierId) {
            throw new waException('Не передан идентификтор поставщика');
        }

        $this->supplier = $this->supplierModel->getById($supplierId);

        if (!$this->supplier) {
            throw new waException('Не найден поставщик');
        }

        $this->supplier['settings'] = unserialize($this->supplier['settings'], ['allowed_classes' => false]);

        $this->skuModel = new shopKmsuppliersPluginSkuModel();
    }

    public function addPostAndPreFixAction()
    {
        $this->checkRigths();

        $now = time();
        $prefix = !empty($this->supplier['settings']['advanced']['article_prefix'])
            ? $this->supplier['settings']['advanced']['article_prefix']
            : '';
        $postfix = !empty($this->supplier['settings']['advanced']['article_postfix'])
            ? $this->supplier['settings']['advanced']['article_postfix']
            : '';

        $replaceString = "%REPLACEME{$now}KMSUPPLIERS%";

        $suffixes = [
            $prefix  => $prefix.$replaceString,
            $postfix => $replaceString.$postfix,
        ];

        foreach ($suffixes as $suffix => $sql) {
            if (empty($suffix)) {
                continue;
            }

            $skus = $this->skuModel->query(
                "
                SELECT * FROM shop_kmsuppliers_sku 
                WHERE 
                    supplier_id = i:supplier_id 
                    AND article NOT LIKE s:suffix
                ",
                [
                    'supplier_id' => $this->supplier['id'],
                    'suffix'      => str_replace($replaceString, '%', $sql),
                ]
            )->fetchAll();

            foreach ($skus as $sku) {
                $this->skuModel->updateById(
                    $sku['id'],
                    [
                        'article' => str_replace($replaceString, $sku['article'], $sql),
                    ]
                );
            }
        }
    }

    public function deletePostAndPreFixAction()
    {
        $this->checkRigths();

        $now = time();
        $prefix = !empty($this->supplier['settings']['advanced']['article_prefix'])
            ? $this->supplier['settings']['advanced']['article_prefix']
            : '';
        $postfix = !empty($this->supplier['settings']['advanced']['article_postfix'])
            ? $this->supplier['settings']['advanced']['article_postfix']
            : '';

        $replaceString = "%REPLACEME{$now}KMSUPPLIERS%";

        $suffixes = [
            $prefix  => $prefix.$replaceString,
            $postfix => $replaceString.$postfix,
        ];

        foreach ($suffixes as $suffix => $sql) {
            if (empty($suffix)) {
                continue;
            }

            $skus = $this->skuModel->query(
                "
                SELECT * FROM shop_kmsuppliers_sku 
                WHERE 
                    supplier_id = i:supplier_id 
                    AND article LIKE s:suffix
                ",
                [
                    'supplier_id' => $this->supplier['id'],
                    'suffix'      => str_replace($replaceString, '%', $sql),
                ]
            )->fetchAll();

            foreach ($skus as $sku) {
                $this->skuModel->updateById(
                    $sku['id'],
                    [
                        'article' => str_replace($suffix, '', $sku['article']),
                    ]
                );
            }
        }
    }
}
