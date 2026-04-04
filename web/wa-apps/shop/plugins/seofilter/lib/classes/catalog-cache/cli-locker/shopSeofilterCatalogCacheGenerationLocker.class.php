<?php

class shopSeofilterCatalogCacheGenerationLocker
{
    const SHORT_LOCK_TTL = 5 * 60;
    const LONG_LOCK_TTL = 15 * 60;

    /**
     * @return shopSeofilterCliTaskLock
     * @throws shopSeofilterCliTaskIsLocked
     */
    public function obtainShortLock()
    {
        return $this->obtainLock(self::SHORT_LOCK_TTL);
    }

    /**
     * @return shopSeofilterCliTaskLock
     * @throws shopSeofilterCliTaskIsLocked
     */
    public function obtainLongLock()
    {
        return $this->obtainLock(self::LONG_LOCK_TTL);
    }

    /**
     * @param int $ttl
     * @return shopSeofilterCliTaskLock
     * @throws shopSeofilterCliTaskIsLocked
     */
    public function obtainLock($ttl)
    {
        $current_lock_info = $this->readLockInfo();

        if ($current_lock_info && $current_lock_info->isLocked()) {
            throw new shopSeofilterCliTaskIsLocked('Не удалось запустить: команда уже выполняется');
        }

        $lock = $this->buildLock($ttl);
        $lock->prolong();

        return $lock;
    }

    /**
     * @return shopSeofilterCliTaskLockInfo|null
     */
    private function readLockInfo()
    {
        $lock_info_path = $this->getLockInfoPath();
        if (!file_exists($lock_info_path)) {
            return null;
        }

        $lock_info_serialized = file_get_contents($lock_info_path);

        return unserialize($lock_info_serialized);
    }

    /**
     * @param int $ttl
     * @return shopSeofilterCliTaskLock
     */
    private function buildLock($ttl)
    {
        return new shopSeofilterCliTaskLock($ttl, $this->getLockInfoPath());
    }

    private function getLockInfoPath()
    {
        return wa()->getDataPath('plugins/seofilter/command_lock/', false, 'shop', true) . 'generate_catalog_cache.ser';
    }
}
