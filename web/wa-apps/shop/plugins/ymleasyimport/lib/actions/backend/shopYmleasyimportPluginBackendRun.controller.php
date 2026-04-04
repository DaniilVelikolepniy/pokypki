<?php

class shopYmleasyimportPluginBackendRunController extends waLongActionController
{
    private $transport;
    protected $importsettings;

    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    // обработка ошибок
    function log_error($errno, $errmsg, $filename, $linenum) { shopYmleasyimportLog::log_error( waRequest::post('id', 0) , $errno, $errmsg, $filename, $linenum); }
    function log_info($text, $caption='') { shopYmleasyimportLog::log_info( waRequest::post('id', 0) , $text, $caption); }
    function log_debug($text, $caption='debug') { if ($this->importsettings['debug'] == 1) { shopYmleasyimportLog::log_info( waRequest::post('id', 0), $text, $caption); } }
    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////    

    protected function init()
    {
        try {
            $id = waRequest::post('id', 0); 
            $model = new shopYmleasyimportYmlModel;
            $options = $model->getById($id);
            $this->importsettings = $options;
            
            if ($transport = waRequest::post('transport')) {
                unset($options['transport']);
            }
            
            $this->data['transport'] = shopYmleasyimportTransport::getTransport('Yml', $options, $this->processId);
            $this->transport = $this->data['transport'];
            $this->transport->init($options);

            $this->data['timestamp'] = time();
            $this->data['count'] = $this->transport->count();
            $stages = array_keys($this->data['count']);
            
            $this->data['current'] = array_fill_keys($stages, 0);
            $this->data['processed_count'] = array_fill_keys($stages, 0);
            $this->data['stage'] = reset($stages);
            $this->data['error'] = null;
            $this->data['memory'] = memory_get_peak_usage();
            $this->data['memory_avg'] = memory_get_usage();

        } catch (waException $ex) {
            echo json_encode(array('error' => $ex->getMessage(),));
        }
    }

    public function execute()
    {
        try {
            parent::execute();
        } catch (waException $ex) {
            echo json_encode(array('error'=>$ex->getMessage()));
        }
    }

    protected function isDone()
    {
        return ($this->data['current'] >= $this->data['count']) || $this->isUserBreak();
    }

    protected function step()
    {
        $step = $this->transport->step($this->data['current'], $this->data['count'], $this->data['processed_count'], $this->data['stage'], $this->data['error']);
        $this->data['memory'] = memory_get_peak_usage();
        $this->data['memory_avg'] = memory_get_usage();
        
        return !$this->isDone() && $step && !$this->isSystemBreak();
    }
    
    public function isUserBreak()
    {
        $model = new shopYmleasyimportYmlModel;
        $yml = $model->getById(waRequest::post('id', 0));
        return ( in_array($yml['ready'], array(1, 2)) );
    }      

    public function isSystemBreak()
    {
        static $runtime;
        static $limit;
        $time = time();
        if (!$runtime) {
            $runtime = $time;
            $limit = $this->max_exec_time ? min(20, max(5, $this->max_exec_time / 2)) : 20;
        }
        return (($time - $runtime) > $limit);
    }    
    
    protected function finish($filename)
    {
        $this->info();
        $result = false;
        
        $model = new shopYmleasyimportYmlModel;
        $yml = $model->getById(waRequest::post('id', 0));
        $result = in_array($yml['ready'], array(1, 2));
        
        if ($result) {
            $this->log_info('Остановка парсера...');
            $this->log_info("Удаляем файл с yml данными ...");
            waFiles::delete($filename, true);
            $this->log_info('<<<<<<<<<<<<<< Стоп импорта '.$yml['url']);
        }
        
        return $result;
    }

    protected function info()
    {
        $model = new shopYmleasyimportYmlModel;
        $yml = $model->getById(waRequest::post('id', 0));
        
        $interval = 0;
        if (!empty($this->data['timestamp'])) {
            $interval = time() - $this->data['timestamp'];
        }
        
        $response = array(
            'time'       => sprintf(
                '%d:%02d:%02d',
                floor($interval / 3600),
                floor($interval / 60) % 60,
                $interval % 60
            ),
            'processId'  => $this->processId,
            'stage'      => false,
            'progress'   => $yml['progress'],
            'ready'      => $this->isDone(),
            'report'     => (string)$yml['report'],
            'count'      => empty($this->data['count']) ? false : $this->data['count'],
            'memory'     => sprintf('%0.2fMByte', $this->data['memory'] / 1048576),
            'memory_avg' => sprintf('%0.2fMByte', $this->data['memory_avg'] / 1048576),
            'name'       => $yml['name'],
        );
        
        $stage_num = 0;
        $stage_count = count($this->data['current']);

        foreach ($this->data['current'] as $stage => $current) {
            if ($current < $this->data['count'][$stage]) {
                $response['stage'] = $stage;
                $response['progress'] = $yml['progress']; 
                break;
            }
            ++$stage_num;
        }
        
        $response['stage_num'] = $stage_num;
        $response['stage_count'] = $stage_count;
        $response['current_count'] = $this->data['current'];
        $response['processed_count'] = $this->data['processed_count'];

        echo json_encode($response);
    }
    
    protected function report()
    {
        //
    }

    protected function restore()
    {
        $this->transport = &$this->data['transport'];
        $this->transport->restore();
    }
    

}

