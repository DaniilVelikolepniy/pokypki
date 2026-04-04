<?php

class shopSeofilterCliTaskLock
{
    private $ttl;
    private $lock_info_path;

    private $resent_write_threshold;
    private $is_free = false;
    private $resent_write_time;

    public function __construct($ttl, $lock_info_path)
    {
        $this->ttl = $ttl;
        $this->lock_info_path = $lock_info_path;

        $this->resent_write_threshold = intval($ttl * 0.1);
    }

    public function prolong()
    {
        if ($this->is_free) {
            return;
        }

        if ($this->isLastTimeWriteThresholdPassed()) {
            $this->writeLockInfo();
        }
    }

    private function isLastTimeWriteThresholdPassed()
    {
        if (!$this->resent_write_time) {
            return true;
        }

        return time() - $this->resent_write_time > $this->resent_write_threshold;
    }

    private function writeLockInfo()
    {
        $lock_info = new shopSeofilterCliTaskLockInfo($this->ttl);

        file_put_contents($this->lock_info_path, serialize($lock_info), LOCK_EX);

        $this->resent_write_time = time();
    }

    public function free()
    {
        if ($this->is_free) {
            return;
        }

        $this->deleteLockInfo();

        $this->is_free = true;
    }

    private function deleteLockInfo()
    {
        if (file_exists($this->lock_info_path)) {
            @unlink($this->lock_info_path);
        }
    }
}
