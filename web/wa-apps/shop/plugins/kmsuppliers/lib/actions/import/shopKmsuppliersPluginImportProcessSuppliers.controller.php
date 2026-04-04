<?php

/**
 * Class shopKmsuppliersPluginImportProcessSuppliersController
 */
class shopKmsuppliersPluginImportProcessSuppliersController extends waLongActionController
{
    /**
     * @var int
     */
    private $timeStart = 0;

    /**
     * @var shopKmsuppliersPluginImportService
     */
    private $process;

    /**
     * @return shopKmsuppliersPluginImportService
     */
    public function getProcess()
    {
        if ($this->process === null) {
            $this->process = new shopKmsuppliersPluginImportService(
                new shopKmsuppliersPluginImportStorage($this->data)
            );
        }

        return $this->process;
    }

    /**
     * @param null $import
     */
    public function createProcess($import = null)
    {
        $this->process = new shopKmsuppliersPluginImportService(
            new shopKmsuppliersPluginImportStorage(
                $this->data + ($import ? array(
                    'import' => $import,
                ) : array())
            )
        );
    }

    public function execute()
    {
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

    public function init()
    {
        // thanks to crm
        $this->timeStart = explode(' ', microtime());

        $this->data['memory_a'] = memory_get_usage(false);
        $this->data['time_a'] = time();

        $import_id = waRequest::post('import_id', false, waRequest::TYPE_INT);
        $im = new shopKmsuppliersPluginImportModel();
        $import = $im->getById($import_id);

        if ($import) {
            $this->createProcess($import);

            $this->data = $this->getProcess()->getStorage()->data;

            shopKmsuppliersPluginHelper::log("Import #{$this->data['import_id']}. Start products generating", false);
        }

        if ($this->getProcess()->getStorage()->settings->use_custom_events) {
            $dataEvent = [
                'process' => $this->getProcess()
            ];
            wa()->event('kmsuppliers.import_init', $dataEvent);
        }
    }

    protected function uncleanShutdown()
    {
        $this->info();
    }

    /**
     * @return bool
     */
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

    /**
     * @return bool
     * @throws waException
     */
    protected function step()
    {
        $volTimeLimit = $this->getProcess()->getStorage()->step_max_time;

        shopKmsuppliersPlugin::printPerformanceLog(__METHOD__);

        // запустим процессс с переданными даннвми
        if (!$this->getProcess()->start()) {
            $this->_cleanup();
            throw new waException('Ошибка в процессе импорта. Смотрите логи.' . $this->getProcess()->getStorage()->errors);
        }
        // обновим хранилище
        $this->data = $this->getProcess()->getStorage()->data;

        shopKmsuppliersPlugin::printPerformanceLog(__METHOD__);

        $timeEnd = explode(' ', microtime());
        // Check if this Runner is about to exceed its time limit
        return !($volTimeLimit < ($timeEnd[0] + $timeEnd[1] - $this->timeStart[0] - $this->timeStart[1]) || $this->getProcess()->isNeedBreak());
    }

    protected function restore()
    {
        $this->timeStart = explode(' ', microtime());
        $this->createProcess();
    }

    /**
     * @param string $filename
     *
     * @return bool
     */
    public function finish($filename)
    {
        $this->getProcess()->finish();
        
        $this->info();
        
        return true;
    }

    protected function info()
    {
        $interval = 0;
        if (!empty($this->data['timestamp'])) {
            $interval = time() - $this->data['timestamp'];
        }
        $response = array(
            'time'           => sprintf(
                '%d:%02d:%02d',
                floor($interval / 3600),
                floor($interval / 60) % 60,
                $interval % 60
            ),
            'processId'      => $this->processId,
            'progress'       => 0.0,
            'ready'          => $this->isDone(),
            'offset'         => $this->data['offset'],
            'offset_out_sku' => $this->data['out_sku_offset'],
            'total_out_sku'  => (int)$this->data['out_sku_total_count'],
            'total_products' => (int)$this->data['products_total_count'],
            'total_articles' => (int)$this->data['articles_total_count'],
            'import_id'      => $this->data['import_id'],
            'finish_step'    => $this->data['finish_step'],
        );
        $response['progress'] = $this->data['products_total_count']
            ? min(($this->data['offset'] / $this->data['products_total_count']) * 100, 100)
            : 0;
        $response['progress'] = sprintf('%0.1f%%', $response['progress']);
        $response['progress_out_sku'] = $this->data['out_sku_total_count']
            ? min(($this->data['out_sku_offset'] / $this->data['out_sku_total_count']) * 100, 100)
            : 0;
        $response['progress_out_sku'] = sprintf('%0.1f%%', $response['progress_out_sku']);

        wa()->getResponse()
            ->addHeader('content-type', 'application/json; charset=utf-8')
            ->sendHeaders();

        echo json_encode($response, JSON_UNESCAPED_UNICODE);
    }
}
