<?php

/**
 * Class shopKmsuppliersPluginAutobind
 */
class shopKmsuppliersPluginAutobind
{
    const CSVBIND_TYPE_SKU_ID = 1;
    const CSVBIND_TYPE_PRODUCT_ID = 2;
    const CSVBIND_TYPE_SKU_SKU = 3;
    const CSVBIND_TYPE_SKU_NAME = 4;
    const CSVBIND_TYPE_PRODUCT_NAME = 5;

    /**
     * @var shopKmsuppliersPluginSkuModel
     */
    protected $model;

    /**
     * @var array
     */
    protected $supplier;

    /**
     * @var array
     */
    protected $params;

    /**
     * @var string
     */
    protected $error = '';

    /**
     * shopKmsuppliersPluginAutobind constructor.
     *
     * @param       $supplier
     * @param array $params
     */
    public function __construct($supplier, $params = [])
    {
        $supplier_model = new shopKmsuppliersPluginSupplierModel();
        $this->supplier = is_array($supplier) ? $supplier : $supplier_model->getById($supplier);
        $this->model = new shopKmsuppliersPluginSkuModel();
        $this->params = $params;
    }

    public function __destruct()
    {
        $this->dropIndexes(['kmsuppliersname', 'kmsupplierssku'], true);
    }

    /**
     * @return string
     */
    public function getError()
    {
        return $this->error;
    }

    /**
     * @param $rule
     *
     * @return array|bool
     */
    public function getAutobind($rule)
    {
        if ($rule) {
            $method = 'getAutobind'.ucfirst($rule);
            if (method_exists($this, $method)) {
                if (empty($this->params['articles_count'])) {
                    $this->params['articles_count'] = 300;
                }

                $this->dropIndexes(['kmsuppliersname', 'kmsupplierssku'], true);

                $skus = $this->$method();

                $result = [];
                foreach ($skus as $sku) {
                    if (!isset($result[$sku['article_id']])) {
                        $result[$sku['article_id']] = [
                            'article'                => $sku['article'],
                            'article_id'             => $sku['article_id'],
                            'supplier_id'            => $sku['supplier_id'],
                            'supplier_name'          => $sku['supplier_name'],
                            'description'            => $sku['description'],
                            'exclude'                => $sku['exclude'],
                            'product_articles_count' => 0,
                        ];
                    }
                    $result[$sku['article_id']]['product_articles'][] = [
                        'product_id'       => $sku['product_id'],
                        'product_name'     => $sku['product_name'],
                        'product_sku_id'   => $sku['product_sku_id'],
                        'product_sku_name' => $sku['product_sku_name'],
                        'product_sku_sku'  => $sku['product_sku_sku'],
                        'exclude'          => $sku['exclude'],
                    ];
                    $result[$sku['article_id']]['product_articles_count']++;
                }

                return $result;
            }

            $this->error = 'wrong method';
        }

        return false;
    }

    /**
     * Код артикула магазина полностью совпадает с артикулом поставщика
     *
     * @param $supplier_id
     * @param $params
     *
     * @return array
     */
    private function getAutobindArticle()
    {
        $result = [];

        try {
            $this->addIndexes(['kmsupplierssku' => 'sku']);

            $result = $this->model->query(
                "SELECT 
              skus.article article,
              skus.id article_id,
              sss.id supplier_id,
              sss.name supplier_name,
              skus.description description,
              skus.exclude exclude,
              pdcts.id product_id,
              pdcts.name product_name,
              pskus.id product_sku_id,
              pskus.name product_sku_name,
              pskus.sku product_sku_sku
            FROM {$this->model->getTableName()} skus
            LEFT JOIN shop_kmsuppliers_supplier sss ON sss.id = skus.supplier_id
            RIGHT JOIN shop_product_skus pskus ON pskus.sku = skus.article
            LEFT JOIN shop_product pdcts ON pskus.product_id = pdcts.id
            WHERE 
              skus.exclude = 0 AND 
              skus.product_sku_id = 0 AND 
              skus.supplier_id = i:id AND 
              pskus.id NOT IN (SELECT product_sku_id FROM {$this->model->getTableName()} WHERE supplier_id = i:id AND product_sku_id > 0)
            LIMIT i:limit",
                [
                    'id'    => $this->supplier['id'],
                    'limit' => $this->params['articles_count'],
                ]
            )->fetchAll();
        } catch (waException $exception) {
            shopKmsuppliersPluginHelper::log($exception->getMessage(), '-db');
            $this->error = $exception->getMessage();
        } finally {
            $this->dropIndexes(['kmsupplierssku']);
        }

        return $result;
    }

    /**
     * Наименование артикула магазина полностью совпадает с артикулом поставщика
     *
     * @param $supplier_id
     * @param $params
     *
     * @return array
     */
    private function getAutobindArticlename()
    {
        $result = [];

        try {
            $this->addIndexes(['kmsuppliersname' => 'name']);

            $result = $this->model->query(
                "SELECT 
              skus.article article,
              skus.id article_id,
              sss.id supplier_id,
              sss.name supplier_name,
              skus.description description,
              skus.exclude exclude,
              pdcts.id product_id,
              pdcts.name product_name,
              pskus.id product_sku_id,
              pskus.name product_sku_name,
              pskus.sku product_sku_sku
            FROM {$this->model->getTableName()} skus
            LEFT JOIN shop_kmsuppliers_supplier sss ON sss.id = skus.supplier_id
            RIGHT JOIN shop_product_skus pskus ON pskus.name = skus.article
            LEFT JOIN shop_product pdcts ON pskus.product_id = pdcts.id
            WHERE 
              skus.exclude = 0 AND 
              skus.product_sku_id = 0 AND 
              skus.supplier_id = i:id AND 
              pskus.id NOT IN (SELECT product_sku_id FROM {$this->model->getTableName()} WHERE supplier_id = i:id AND product_sku_id > 0)
            LIMIT i:limit",
                [
                    'id'    => $this->supplier['id'],
                    'limit' => $this->params['articles_count'],
                ]
            )->fetchAll();
        } catch (waException $exception) {
            shopKmsuppliersPluginHelper::log($exception->getMessage(), '-db');
            $this->error = $exception->getMessage();
        } finally {
            $this->dropIndexes(['kmsuppliersname']);
        }

        return $result;
    }

    /**
     * Артикулы совпадают учитывая префикс и/или постфикс
     *
     * @param $supplier_id
     * @param $params
     *
     * @return array
     */
    private function getAutobindPartlyarticle()
    {
        $result = [];

        if (isset($this->params['prefix'], $this->params['postfix'])) {
            try {
                $this->addIndexes(['kmsupplierssku' => 'sku']);

                $result = $this->model->query(
                    "(
                    SELECT 
                      skus.article article,
                      skus.id article_id,
                      sss.id supplier_id,
                      sss.name supplier_name,
                      skus.description description,
                      skus.exclude exclude,
                      pdcts.id product_id,
                      pdcts.name product_name,
                      pskus.id product_sku_id,
                      pskus.name product_sku_name,
                      pskus.sku product_sku_sku
                    FROM {$this->model->getTableName()} skus
                    LEFT JOIN shop_kmsuppliers_supplier sss ON sss.id = skus.supplier_id
                    RIGHT JOIN shop_product_skus pskus ON pskus.sku = CONCAT(s:prefix, skus.article, s:postfix)
                    LEFT JOIN shop_product pdcts ON pskus.product_id = pdcts.id
                    WHERE 
                      skus.exclude = 0 AND 
                      skus.product_sku_id = 0 AND 
                      skus.supplier_id = i:id AND pskus.id NOT IN (SELECT product_sku_id FROM {$this->model->getTableName()} WHERE supplier_id = i:id AND product_sku_id > 0)
                    LIMIT i:limit
                ) UNION DISTINCT (
                    SELECT 
                      skus.article article,
                      skus.id article_id,
                      sss.id supplier_id,
                      sss.name supplier_name,
                      skus.description description,
                      skus.exclude exclude,
                      pdcts.id product_id,
                      pdcts.name product_name,
                      pskus.id product_sku_id,
                      pskus.name product_sku_name,
                      pskus.sku product_sku_sku
                    FROM {$this->model->getTableName()} skus
                    LEFT JOIN shop_kmsuppliers_supplier sss ON sss.id = skus.supplier_id
                    RIGHT JOIN shop_product_skus pskus ON skus.article = CONCAT(s:prefix, pskus.sku, s:postfix) 
                    LEFT JOIN shop_product pdcts ON pskus.product_id = pdcts.id
                    WHERE 
                      skus.exclude = 0 AND 
                      skus.product_sku_id = 0 AND 
                      skus.supplier_id = i:id AND pskus.id NOT IN (SELECT product_sku_id FROM {$this->model->getTableName()} WHERE supplier_id = i:id AND product_sku_id > 0)
                    LIMIT i:limit
                )
                ",
                    [
                        'id'      => $this->supplier['id'],
                        'prefix'  => $this->params['prefix'],
                        'postfix' => $this->params['postfix'],
                        'limit'   => $this->params['articles_count'],
                    ]
                )->fetchAll();
            } catch (waException $exception) {
                shopKmsuppliersPluginHelper::log($exception->getMessage(), '-db');
                $this->error = $exception->getMessage();
            } finally {
                $this->dropIndexes(['kmsupplierssku']);
            }
        }

        return $result;
    }

    /**
     * Артикулы совпадают учитывая префикс и/или постфикс
     *
     * @param $supplier_id
     * @param $params
     *
     * @return array
     */
    private function getAutobindPartlyarticlename()
    {
        $result = [];

        if (isset($this->params['prefix'], $this->params['postfix'])) {
            try {
                $this->addIndexes(['kmsuppliersname' => 'name']);

                $result = $this->model->query(
                    "(
                    SELECT 
                      skus.article article,
                      skus.id article_id,
                      sss.id supplier_id,
                      sss.name supplier_name,
                      skus.description description,
                      skus.exclude exclude,
                      pdcts.id product_id,
                      pdcts.name product_name,
                      pskus.id product_sku_id,
                      pskus.name product_sku_name,
                      pskus.sku product_sku_sku
                    FROM {$this->model->getTableName()} skus
                    LEFT JOIN shop_kmsuppliers_supplier sss ON sss.id = skus.supplier_id
                    RIGHT JOIN shop_product_skus pskus ON pskus.name = CONCAT(s:prefix, skus.article, s:postfix)
                    LEFT JOIN shop_product pdcts ON pskus.product_id = pdcts.id
                    WHERE 
                      skus.exclude = 0 
                      AND skus.product_sku_id = 0 
                      AND skus.supplier_id = i:id 
                      AND pskus.id NOT IN (SELECT product_sku_id FROM {$this->model->getTableName()} WHERE supplier_id = i:id AND product_sku_id > 0)
                    LIMIT i:limit
                ) UNION DISTINCT (
                    SELECT 
                      skus.article article,
                      skus.id article_id,
                      sss.id supplier_id,
                      sss.name supplier_name,
                      skus.description description,
                      skus.exclude exclude,
                      pdcts.id product_id,
                      pdcts.name product_name,
                      pskus.id product_sku_id,
                      pskus.name product_sku_name,
                      pskus.sku product_sku_sku
                    FROM {$this->model->getTableName()} skus
                    LEFT JOIN shop_kmsuppliers_supplier sss ON sss.id = skus.supplier_id
                    RIGHT JOIN shop_product_skus pskus ON skus.article = CONCAT(s:prefix, pskus.name, s:postfix) 
                    LEFT JOIN shop_product pdcts ON pskus.product_id = pdcts.id
                    WHERE 
                      skus.exclude = 0 
                      AND skus.product_sku_id = 0 
                      AND skus.supplier_id = i:id 
                      AND pskus.id NOT IN (SELECT product_sku_id FROM {$this->model->getTableName()} WHERE supplier_id = i:id AND product_sku_id > 0)
                    LIMIT i:limit
                )",
                    [
                        'id'      => $this->supplier['id'],
                        'prefix'  => $this->params['prefix_name'],
                        'postfix' => $this->params['postfix_name'],
                        'limit'   => $this->params['articles_count'],
                    ]
                )->fetchAll();

            } catch (waException $exception) {
                shopKmsuppliersPluginHelper::log($exception->getMessage(), '-db');
                $this->error = $exception->getMessage();
            } finally {
                $this->dropIndexes(['kmsuppliersname']);
            }

            return $result;
        }
    }

    /**
     * Наименование артикула магазина содержит артикул поставщика
     *
     * @param $supplier_id
     * @param $params
     *
     * @return array
     */
    private function getAutobindContainssupplierarticlename()
    {
        $result = [];

        try {
            $this->addIndexes(['kmsuppliersname' => 'name']);

            $result = $this->model->query(
                "SELECT 
              skus.article article,
              skus.id article_id,
              sss.id supplier_id,
              sss.name supplier_name,
              skus.description description,
              skus.exclude exclude,
              pdcts.id product_id,
              pdcts.name product_name,
              pskus.id product_sku_id,
              pskus.name product_sku_name,
              pskus.sku product_sku_sku
            FROM {$this->model->getTableName()} skus
            LEFT JOIN shop_kmsuppliers_supplier sss ON sss.id = skus.supplier_id
            RIGHT JOIN shop_product_skus pskus ON (pskus.name LIKE CONCAT('%', skus.article, '%') ) 
            LEFT JOIN shop_product pdcts ON pskus.product_id = pdcts.id
            WHERE 
              skus.exclude = 0 AND 
              skus.product_sku_id = 0 AND 
              skus.supplier_id = i:id AND 
              pskus.id NOT IN (SELECT product_sku_id FROM {$this->model->getTableName()} WHERE supplier_id = i:id AND product_sku_id > 0)
            LIMIT i:limit",
                [
                    'id'    => $this->supplier['id'],
                    'limit' => $this->params['articles_count'],
                ]
            )->fetchAll();
        } catch (waException $exception) {
            shopKmsuppliersPluginHelper::log($exception->getMessage(), '-db');
            $this->error = $exception->getMessage();
        } finally {
            $this->dropIndexes(['kmsuppliersname']);
        }

        return $result;
    }

    /**
     * Код артикула магазина содержит артикул поставщика
     *
     * @param $supplier_id
     * @param $params
     *
     * @return array
     */
    private function getAutobindContainssupplierarticle()
    {
        $result = [];

        try {
            $this->addIndexes(['kmsupplierssku' => 'sku']);

            $result = $this->model->query(
                "SELECT 
              skus.article article,
              skus.id article_id,
              sss.id supplier_id,
              sss.name supplier_name,
              skus.description description,
              skus.exclude exclude,
              pdcts.id product_id,
              pdcts.name product_name,
              pskus.id product_sku_id,
              pskus.name product_sku_name,
              pskus.sku product_sku_sku
            FROM {$this->model->getTableName()} skus
            LEFT JOIN shop_kmsuppliers_supplier sss ON sss.id = skus.supplier_id
            RIGHT JOIN shop_product_skus pskus ON (pskus.sku LIKE CONCAT('%', skus.article, '%') ) 
            LEFT JOIN shop_product pdcts ON pskus.product_id = pdcts.id
            WHERE 
              skus.exclude = 0 AND 
              skus.product_sku_id = 0 AND 
              skus.supplier_id = i:id AND 
              pskus.id NOT IN (SELECT product_sku_id FROM {$this->model->getTableName()} WHERE supplier_id = i:id AND product_sku_id > 0)
            LIMIT i:limit",
                [
                    'id'    => $this->supplier['id'],
                    'limit' => $this->params['articles_count'],
                ]
            )->fetchAll();
        } catch (waException $exception) {
            shopKmsuppliersPluginHelper::log($exception->getMessage(), '-db');
            $this->error = $exception->getMessage();
        } finally {
            $this->dropIndexes(['kmsupplierssku']);
        }

        return $result;
    }

    /**
     * Артикул поставщика содержит код артикула магазина
     *
     * @param $supplier_id
     * @param $params
     *
     * @return array
     */
    private function getAutobindContainsshoparticle()
    {
        $result = [];

        try {
            $this->addIndexes(['kmsupplierssku' => 'sku']);

            $result = $this->model->query(
                "SELECT 
              skus.article article,
              skus.id article_id,
              sss.id supplier_id,
              sss.name supplier_name,
              skus.description description,
              skus.exclude exclude,
              pdcts.id product_id,
              pdcts.name product_name,
              pskus.id product_sku_id,
              pskus.name product_sku_name,
              pskus.sku product_sku_sku
            FROM {$this->model->getTableName()} skus
            LEFT JOIN shop_kmsuppliers_supplier sss ON sss.id = skus.supplier_id
            RIGHT JOIN shop_product_skus pskus ON IF(pskus.sku, (skus.article LIKE CONCAT('%', pskus.sku, '%')), skus.article IS NULL) 
            LEFT JOIN shop_product pdcts ON pskus.product_id = pdcts.id
            WHERE 
              skus.exclude = 0 AND 
              skus.product_sku_id = 0 AND 
              skus.supplier_id = i:id AND 
              pskus.id NOT IN (SELECT product_sku_id FROM {$this->model->getTableName()} WHERE supplier_id = i:id AND product_sku_id > 0)

            LIMIT i:limit",
                [
                    'id'    => $this->supplier['id'],
                    'limit' => $this->params['articles_count'],
                ]
            )->fetchAll();
        } catch (waException $exception) {
            shopKmsuppliersPluginHelper::log($exception->getMessage(), '-db');
            $this->error = $exception->getMessage();
        } finally {
            $this->dropIndexes(['kmsupplierssku']);
        }

        return $result;
    }

    /**
     * Артикул поставщика содержит наименование артикула магазина
     *
     * @param $supplier_id
     * @param $params
     *
     * @return array
     */
    private function getAutobindContainsshoparticlename()
    {
        $result = [];

        try {
            $this->addIndexes(['kmsuppliersname' => 'name']);

            $result = $this->model->query(
                "SELECT 
              skus.article article,
              skus.id article_id,
              sss.id supplier_id,
              sss.name supplier_name,
              skus.description description,
              skus.exclude exclude,
              pdcts.id product_id,
              pdcts.name product_name,
              pskus.id product_sku_id,
              pskus.name product_sku_name,
              pskus.sku product_sku_sku
            FROM {$this->model->getTableName()} skus
            LEFT JOIN shop_kmsuppliers_supplier sss ON sss.id = skus.supplier_id
            RIGHT JOIN shop_product_skus pskus ON IF(pskus.name, (skus.article LIKE CONCAT('%', pskus.name, '%')), skus.article IS NULL) 
            LEFT JOIN shop_product pdcts ON pskus.product_id = pdcts.id
            WHERE 
              skus.exclude = 0 AND 
              skus.product_sku_id = 0 AND 
              skus.supplier_id = i:id AND 
              pskus.id NOT IN (SELECT product_sku_id FROM {$this->model->getTableName()} WHERE supplier_id = i:id AND product_sku_id > 0)

            LIMIT i:limit",
                [
                    'id'    => $this->supplier['id'],
                    'limit' => $this->params['articles_count'],
                ]
            )->fetchAll();
        } catch (waException $exception) {
            shopKmsuppliersPluginHelper::log($exception->getMessage(), '-db');
            $this->error = $exception->getMessage();
        } finally {
            $this->dropIndexes(['kmsuppliersname']);
        }

        return $result;
    }

    /**
     * В описании артикула поставщика присутствует наименование артикула магазина
     *
     * @param $supplier_id
     * @param $params
     *
     * @return array
     */
    private function getAutobindContainsnamearticle()
    {
        $result = [];

        try {
            $this->addIndexes(['kmsuppliersname' => 'name']);

            $result = $this->model->query(
                "SELECT 
              skus.article article,
              skus.id article_id,
              sss.id supplier_id,
              sss.name supplier_name,
              skus.description description,
              skus.exclude exclude,
              pdcts.id product_id,
              pdcts.name product_name,
              pskus.id product_sku_id,
              pskus.name product_sku_name,
              pskus.sku product_sku_sku
            FROM {$this->model->getTableName()} skus
            LEFT JOIN shop_kmsuppliers_supplier sss ON sss.id = skus.supplier_id
            RIGHT JOIN shop_product_skus pskus ON IF(length(pskus.name), LOCATE(pskus.name, skus.description), skus.article IS NULL) 
            LEFT JOIN shop_product pdcts ON pskus.product_id = pdcts.id
            WHERE 
              skus.exclude = 0 AND 
              skus.product_sku_id = 0 AND 
              skus.supplier_id = i:id AND 
              pskus.id NOT IN (SELECT product_sku_id FROM {$this->model->getTableName()} WHERE supplier_id = i:id AND product_sku_id > 0)

            LIMIT i:limit",
                [
                    'id'    => $this->supplier['id'],
                    'limit' => $this->params['articles_count'],
                ]
            )->fetchAll();
        } catch (waException $exception) {
            shopKmsuppliersPluginHelper::log($exception->getMessage(), '-db');
            $this->error = $exception->getMessage();
        } finally {
            $this->dropIndexes(['kmsuppliersname']);
        }

        return $result;
    }

    private function getAutobindFeature()
    {
        $result = $this->model->query(
            "SELECT 
              skus.article article,
              skus.id article_id,
              sss.id supplier_id,
              sss.name supplier_name,
              skus.description description,
              skus.exclude exclude,
              pdcts.id product_id,
              pdcts.name product_name,
              pskus.id product_sku_id,
              pskus.name product_sku_name,
              pskus.sku product_sku_sku
            FROM shop_product pdcts
            LEFT JOIN shop_product_skus pskus ON pskus.product_id = pdcts.id
            JOIN shop_product_features spf ON spf.product_id = pdcts.id AND spf.feature_id = i:feature_id
            JOIN shop_feature_values_varchar sfvv ON sfvv.id =  spf.feature_value_id
            LEFT JOIN shop_kmsuppliers_sku skus ON skus.supplier_id = i:id AND skus.article = sfvv.value
            JOIN shop_kmsuppliers_supplier sss ON sss.id = i:id 
            WHERE
              skus.product_sku_id = 0 
              AND pskus.id NOT IN (SELECT product_sku_id FROM {$this->model->getTableName()} WHERE supplier_id = i:id AND product_sku_id > 0)
            LIMIT i:limit",
            [
                'id'         => $this->supplier['id'],
                'limit'      => $this->params['articles_count'],
                'feature_id' => $this->params['feature_id'],
            ]
        )->fetchAll();

        return $result;
    }

    private function getAutobindCsvfile()
    {
        $param = waRequest::request('autobindrule_params');

        switch ($param['csvfile_shop_id']) {
            case self::CSVBIND_TYPE_PRODUCT_ID:
                $join = 'JOIN shop_kmsuppliers_csvbind skc ON skc.shop_id = pdcts.id';
                break;
            case self::CSVBIND_TYPE_PRODUCT_NAME:
                $join = 'JOIN shop_kmsuppliers_csvbind skc ON skc.shop_id = pdcts.name';
                break;
            case self::CSVBIND_TYPE_SKU_SKU:
                $join = 'JOIN shop_kmsuppliers_csvbind skc ON skc.shop_id = pskus.sku';
                break;
            case self::CSVBIND_TYPE_SKU_NAME:
                $join = 'JOIN shop_kmsuppliers_csvbind skc ON skc.shop_id = pskus.name';
                break;
            case self::CSVBIND_TYPE_SKU_ID:
            default:
                $join = 'JOIN shop_kmsuppliers_csvbind skc ON skc.shop_id = pskus.id';
                break;
        }

        $result = [];

        try {
            $this->addIndexes(
                [
                    'kmsuppliersname' => 'name',
                    'kmsupplierssku'  => 'sku',
                ]
            );

            $query = "SELECT
              skus.article article,
              skus.id article_id,
              sss.id supplier_id,
              sss.name supplier_name,
              skus.description description,
              skus.exclude exclude,
              pdcts.id product_id,
              pdcts.name product_name,
              pskus.id product_sku_id,
              pskus.name product_sku_name,
              pskus.sku product_sku_sku
            FROM shop_product pdcts
            LEFT JOIN shop_product_skus pskus ON pskus.product_id = pdcts.id
            {$join}
            LEFT JOIN shop_kmsuppliers_sku skus ON skus.supplier_id = i:id AND skus.article = skc.article
            JOIN shop_kmsuppliers_supplier sss ON sss.id = i:id
            WHERE
              skus.product_sku_id = 0
              AND pskus.id NOT IN (SELECT product_sku_id FROM {$this->model->getTableName()} WHERE supplier_id = i:id AND product_sku_id > 0)
            LIMIT i:limit";

            $result = $this->model->query(
                $query,
                [
                    'id'         => $this->supplier['id'],
                    'limit'      => $this->params['articles_count'],
                    'feature_id' => $this->params['feature_id'],
                ]
            )->fetchAll();
        } catch (waException $exception) {
            shopKmsuppliersPluginHelper::log($exception->getMessage(), '-db');
            $this->error = $exception->getMessage();
        } finally {
            $this->dropIndexes(['kmsuppliersname', 'kmsupplierssku']);
        }

        return $result;
    }

    /**
     * @param array $indexes
     * @param bool  $silence
     */
    private function addIndexes(array $indexes, $silence = false)
    {
        if (!$this->useIndesex()) {
            return;
        }

        try {
            foreach ($indexes as $name => $column) {
                $this->model->exec("ALTER TABLE `shop_product_skus` ADD INDEX `{$name}` (`{$column}`)");
            }
        } catch (waException $exception) {
            if (!$silence) {
                shopKmsuppliersPluginHelper::log($exception->getMessage(), '-db');
            }
        }
    }

    /**
     * @param array $names
     * @param bool  $silence
     */
    private function dropIndexes(array $names, $silence = false)
    {
        if (!$this->useIndesex()) {
            return;
        }

        try {
            foreach ($names as $name) {
                $this->model->exec("ALTER TABLE `shop_product_skus` DROP INDEX `{$name}`");
            }
        } catch (waException $exception) {
            if (!$silence) {
                shopKmsuppliersPluginHelper::log($exception->getMessage(), '-db');
            }
        }
    }

    /**
     * @return bool
     */
    private function useIndesex()
    {
        return !empty($this->params['use_indesex']);
    }
}
