<?php

abstract class shopKmsuppliersPluginSaveRevert extends waLongActionController
{
    protected $timeStart = 0;
    /**
     * @var array
     */
    protected $skus;
    /**
     * @var shopKmsuppliersPluginImportLogModel()
     */
    protected $sil;
    /**
     * @var shopProductSkusModel
     */
    protected $sskum;
    /**
     * @var shopProductModel
     */
    protected $product_model;
    /**
     * @var shopKmsuppliersPluginApplyService
     */
    protected $process;
    /**
     * @return integer
     */
    protected $import_id;

    abstract protected function initStart();

    abstract  protected function initEnd();

    /**
     * @param shopKmsuppliersPluginApplyStorage $storage
     *
     * @return shopKmsuppliersPluginApplyService
     */
    abstract protected function getProcessService($storage);

    /**
     * @throws waException
     * @throws waRightsException
     */
    public function execute()
    {
        if (!wa()->getPlugin('kmsuppliers')->getRights('suppliers')) {
            throw new waRightsException(_ws("Access denied"));
        }

        try {
            parent::execute();
        } catch (waException $ex) {
            if ($ex->getCode() == '302') {
                echo json_encode(array('warning' => $ex->getMessage()));
            } else {
                echo json_encode(array('error' => $ex->getMessage()));
            }
        }
    }

    /**
     * @return bool
     * @throws waException
     */
    public function init()
    {
        // thanks to crm
        $this->timeStart = explode(' ', microtime());

        $this->import_id = waRequest::post('id', false, 'int');

        if ($this->import_id) {
            shopKmsuppliersPluginHelper::log("Import #{$this->import_id}. ====================", false);

            $this->initStart();

            $this->createProcess($this->import_id);

//            $this->proccess = new shopKmsuppliersPluginImportApplyService(
//                new shopKmsuppliersPluginApplyStorage(
//                    $this->data + array(
//                        'import' => $import,
//                    ))
//            );

            $this->getProcess()->start();

            $this->data = $this->getProcess()->getStorage()->data;

            $this->initEnd();
        } else {
            $this->data['errors'] = array('Нет идентификатора импорта');

            return false;
        }
    }

    /**
     * @return shopKmsuppliersPluginApplyService
     */
    public function getProcess()
    {
        if ($this->process === null) {
            $this->createProcess();
        }

        return $this->process;
    }

    public function createProcess($import = false)
    {
        $this->process = $this->getProcessService(new shopKmsuppliersPluginApplyStorage(
                $this->data + ($import ? array('import_id' => $import) : array())
            )
        );
    }

    public function restore()
    {
        // thanks to crm
        $this->timeStart = explode(' ', microtime());
        $this->createProcess();
    }

    protected function isDone()
    {
        if (waRequest::post('stop') == 1) {
            return true;
        }

        try {
            $done = $this->getProcess()->ready();
        } catch (waException $ex) {
            return true;
        }

        // all saved
        return $done;
    }

    protected function info()
    {
        $interval = 0;
        if (!empty($this->data['timestamp'])) {
            $interval = time() - $this->data['timestamp'];
        }
        $response = array(
            'time'      => sprintf('%d:%02d:%02d', floor($interval / 3600), floor($interval / 60) % 60, $interval % 60),
            'processId' => $this->processId,
            'progress'  => 0.0,
            'ready'     => $this->isDone(),
            'offset'    => $this->data['offset'],
            'count'     => $this->data['count'],
            'total'     => $this->data['total'],
            'chunk'     => $this->data['chunk'],
            'import_id' => $this->data['import']['id'],
        );
        $response['progress'] = $this->data['total']
            ? min(($this->data['offset'] / $this->data['total']) * 100, 100)
            : 0;
        $response['progress'] = sprintf('%0.1f%%', $response['progress']);

        echo json_encode($response);
    }

    /**
     * @return bool
     * @throws waException
     */
    protected function step()
    {
//        if ($this->max_exec_time) {
//            $volTimeLimit = $this->newProcess ? min(10, $this->max_exec_time / 3) : $this->max_exec_time / 2;
//        } else {
            $volTimeLimit = 10;
//        }

        shopKmsuppliersPlugin::printPerformanceLog(__METHOD__);

        if (!$this->getProcess()->step()) {
            $this->_cleanup();
            throw new waException('Ошибка в процессе применения/отмены импорта. Смотрите логи.' . print_r($this->getProcess()->getStorage()->errors,1));
        }
        $this->data = $this->getProcess()->getStorage()->data;

        shopKmsuppliersPlugin::printPerformanceLog(__METHOD__);

        $timeEnd = explode(' ', microtime());
        // Check if this Runner is about to exceed its time limit
        if ($volTimeLimit < ($timeEnd[0] + $timeEnd[1] - $this->timeStart[0] - $this->timeStart[1])) {
            return false;
        }

        return true;
    }

    public function finish($filename)
    {
        $this->info();

        return $this->getProcess()->finish();
    }
}
