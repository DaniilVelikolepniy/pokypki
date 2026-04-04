<?php

/**
 * Class shopKmsuppliersPluginBaseJsonController
 */
class shopKmsuppliersPluginBaseJsonController extends waJsonController
{
    /**
     * @var shopKmsuppliersPlugin
     */
    protected static $plugin;

    /**
     * @var string
     */
    protected $modelClass = 'waModel';

    /**
     * @var waModel
     */
    protected $model;

    /**
     * @return shopKmsuppliersPlugin
     * @throws waException
     */
    protected function getPlugin()
    {
        if (self::$plugin === null) {
            self::$plugin = wa('shop')->getPlugin(shopKmsuppliersPlugin::ID);
        }

        return self::$plugin;
    }

    /**
     * @throws waException
     * @throws waRightsException
     */
    public function preExecute()
    {
        if (!$this->getPlugin()->getRights('suppliers')) {
            throw new waRightsException(_ws('Access denied'));
        }
    }

    /**
     * @return waModel
     */
    protected function getModel()
    {
        if ($this->model === null) {
            $this->model = new $this->modelClass();
        }

        return $this->model;
    }

    /**
     * @param $id
     *
     * @return array
     *
     * @throws waException
     */
    protected function findOr404($id)
    {
        $data = $this->getModel()->getById($id);

        if (!$data) {
            throw new waException('Not found', 404);
        }

        $this->getModel()->getData()->setData($data);

        return $this->getModel();
    }
}