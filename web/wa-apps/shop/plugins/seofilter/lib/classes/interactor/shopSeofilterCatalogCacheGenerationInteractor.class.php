<?php

class shopSeofilterCatalogCacheGenerationInteractor
{
    private $wa_app_settings_model;
    private $locker;
    private $logger;

    public function __construct()
    {
        $this->wa_app_settings_model = new waAppSettingsModel();
        $this->locker = new shopSeofilterCatalogCacheGenerationLocker();
        $this->logger = shopSeofilterLoggerFactory::getCatalogCacheLogger();
    }

    /**
     * @throws shopSeofilterCliTaskIsLocked
     */
    public function generateCache()
    {
        $this->logGenerationStart();

        if ($this->isVeryFirstRun()) {
            $this->logOldCacheTransferStart();

            $long_lock = $this->locker->obtainLongLock();

            $old_cache_repository = $this->buildOldCacheRepository();
            $old_cache_repository->transferToNewCache();
            $old_cache_repository->deleteOldCache();

            $long_lock->free();
            $this->logOldCacheTransferEnd();
        }

        $short_lock = $this->locker->obtainShortLock();

        $this->generateNewCache($short_lock);
        $this->storeFinishTime();

        $short_lock->free();

        $this->logGenerationEnd();
    }

    private function isVeryFirstRun()
    {
        $time = $this->wa_app_settings_model->get('shop.seofilter', 'new_catalog_cache_generated');

        return $time === '';
    }

    private function buildOldCacheRepository()
    {
        return new shopSeofilterOldSeofilterCacheRepository($this->logger);
    }

    private function generateNewCache(shopSeofilterCliTaskLock $lock)
    {
        $all_queues = $this->buildAllQueues();
        if (count($all_queues) === 0) {
            return;
        }

        $lock->prolong();

        if (shopSeofilterProfilerManager::isProfilingEnabled()) {
            $this->profiledRun($lock);
        } else {
            $this->normalRun($lock);
        }
    }

    private function profiledRun(shopSeofilterCliTaskLock $lock)
    {
        $all_queues = $this->buildAllQueues();

        $to_profile = array_slice($all_queues, 2, 3);
        foreach ($to_profile as $q) {
            $q->deleteAll();
        }

        $queue_profiler = shopSeofilterProfilerManager::getProfiler('seofilter_generate_queue');
        $cache_profiler = shopSeofilterProfilerManager::getProfiler('seofilter_generate_cache');

        $queue_profiler->start();
        $this->fillQueues($to_profile);
        $queue_profiler->end();

        $cache_profiler->start();
        $this->generateCacheByQueues($to_profile, $lock);
        $cache_profiler->end();
    }

    private function normalRun(shopSeofilterCliTaskLock $lock)
    {
        $all_queues = $this->buildAllQueues();
        $not_finished_queues = $this->selectNotFinishedQueues($all_queues);

        if (count($not_finished_queues) === 0) {
            $this->fillQueues($all_queues);
            $this->generateCacheByQueues($all_queues, $lock);
        } else {
            $this->generateCacheByQueues($not_finished_queues, $lock);
        }
    }

    /**
     * @return shopSeofilterCatalogCacheQueue[]
     */
    private function buildAllQueues()
    {
        $product_type_ids_sets = $this->getProductTypeIdsSets();
        $category_ids = $this->fetchCategoryIds();

        $queues = [];

        foreach ($category_ids as $category_id) {
            foreach ($product_type_ids_sets as $product_type_ids) {
                $queues[] = new shopSeofilterCatalogCacheQueue($product_type_ids, $category_id);
            }
        }

        return $queues;
    }

    /**
     * @return int[][]
     */
    private function getProductTypeIdsSets()
    {
        $routing = wa('shop')->getRouting();

        $ids_sets = [];

        foreach ($routing->getByApp('shop') as $domain => $routes) {
            foreach ($routes as $route) {
                $ids = ifset($route, 'type_id', '0');
                if (!is_array($ids)) {
                    $ids = [];
                }

                sort($ids);
                $key = implode(',', $ids);

                $ids_sets[$key] = $ids;
            }
        }

        return array_values($ids_sets);
    }

    private function fetchCategoryIds()
    {
        $category_model = new shopCategoryModel();
        $query = $category_model
            ->select('id')
            ->where('status = 1')
            ->query();

        $category_ids = [];
        foreach ($query as $row) {
            $category_ids[] = $row['id'];
        }

        return $category_ids;
    }

    /**
     * @param shopSeofilterCatalogCacheQueue[] $queues
     * @return shopSeofilterCatalogCacheQueue[]
     */
    private function selectNotFinishedQueues($queues)
    {
        $not_finished_queues = [];

        foreach ($queues as $q) {
            if (!$q->isFinished()) {
                $not_finished_queues[] = $q;
            }
        }

        return $not_finished_queues;
    }

    /**
     * @param shopSeofilterCatalogCacheQueue[] $queues
     */
    private function fillQueues($queues)
    {
        $this->logQueuesFillingStart($queues);

        foreach ($queues as $q) {
            $generator = new shopSeofilterCatalogCacheQueueGenerator($q);
            $generator->generate();
        }

        $this->logQueuesFillingEnd();
    }

    /**
     * @param shopSeofilterCatalogCacheQueue[] $queues
     * @param shopSeofilterCliTaskLock $lock
     * @throws shopSeofilterFailedQueueItemDeletion
     */
    private function generateCacheByQueues($queues, shopSeofilterCliTaskLock $lock)
    {
        $this->logQueuesProcessingStart($queues);

        foreach ($queues as $q) {
            $generator = new shopSeofilterCatalogCacheGenerator($q);

            while (!$generator->isFinished()) {
                $generator->step();

                $lock->prolong();
            }
//            $q->deleteAll();
        }

        $model = new waModel();
        $model->query('OPTIMIZE TABLE `shop_seofilter_catalog_cache_queue`, `shop_seofilter_catalog_cache`');

        $this->logQueuesProcessingEnd();
    }

    private function storeFinishTime()
    {
        $this->wa_app_settings_model->set('shop.seofilter', 'new_catalog_cache_generated', time());
    }

    /**
     * @throws shopSeofilterCliTaskIsLocked
     */
    public function emptyAllQueues()
    {
        $this->logQueuesDeletionStart();

        $lock = $this->locker->obtainShortLock();

        $cache_queue_repository = new shopSeofilterCatalogCacheQueueRepository();
        $cache_queue_repository->deleteAll();

        $lock->free();

        $this->logQueuesDeletionEnd();
    }

    private function logGenerationStart()
    {
        $this->logger->info('[НАЧАТ] процесс генерации');
    }

    private function logGenerationEnd()
    {
        $this->logger->info('[ЗАВЕРШЕН] процесс генерации');
    }

    private function logOldCacheTransferStart()
    {
        $this->logger->info('[НАЧАТ] перенос старого кеша');
    }

    private function logOldCacheTransferEnd()
    {
        $this->logger->info('[ЗАВЕРШЕН] перенос старого кеша');
    }

    /**
     * @param shopSeofilterCatalogCacheQueue[] $queues
     */
    private function logQueuesFillingStart(array $queues)
    {
        $count = count($queues);

        $this->logger->info("[НАЧАТО] заполнение [{$count}] очереди(ей)");
    }

    private function logQueuesFillingEnd()
    {
        $this->logger->info("[ЗАВЕРШЕНО] заполнение очереди(ей)");
    }

    /**
     * @param shopSeofilterCatalogCacheQueue[] $queues
     */
    private function logQueuesProcessingStart(array $queues)
    {
        $count = count($queues);

        $this->logger->info("[НАЧАТО] вычисление/заполнение кеша по [{$count}] очереди(ям)");
    }

    private function logQueuesProcessingEnd()
    {
        $this->logger->info("[ЗАВЕРШЕНО] вычисление/заполнение кеша");
    }

    private function logQueuesDeletionStart()
    {
        $this->logger->info('[НАЧАТА] очистка очередей');
    }

    private function logQueuesDeletionEnd()
    {
        $this->logger->info('[ЗАВЕРШЕНА] очистка очередей');
    }
}
