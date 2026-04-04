<?php

class shopSeofilterGenerateCatalogCacheCli extends waCliController
{
    private $cache_interactor;
    private $logger;

    public function __construct()
    {
        $this->logger = shopSeofilterLoggerFactory::getCatalogCacheLogger();
        $this->cache_interactor = new shopSeofilterCatalogCacheGenerationInteractor();
    }

    public function execute()
    {
        $action = waRequest::param(0);

        $this->tryRunAction($action);
    }

    private function tryRunAction($action)
    {
        try {
            $this->runAction($action);
        } catch (shopSeofilterCliTaskIsLocked $e) {
            $this->logger->warning($e->getMessage());
        } catch (Exception $e) {
            $this->logger->error($e->getMessage());
        }
    }

    /**
     * @param $action
     * @throws shopSeofilterCliTaskIsLocked
     */
    private function runAction($action)
    {
        if ($action === 'clearQueue') {
            $this->cache_interactor->emptyAllQueues();
        } else {
            $this->cache_interactor->generateCache();
        }
    }
}
