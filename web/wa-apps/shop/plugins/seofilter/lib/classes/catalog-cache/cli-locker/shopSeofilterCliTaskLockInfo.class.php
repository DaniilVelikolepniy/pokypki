<?php

class shopSeofilterCliTaskLockInfo implements Serializable
{
    private $lock_timestamp;
    private $ttl;

    public function __construct($ttl)
    {
        $this->lock_timestamp = time();
        $this->ttl = $ttl;
    }

    public function isLocked()
    {
        return time() - $this->lock_timestamp <= $this->ttl;
    }

    public function serialize()
    {
        return serialize([
            'lock_timestamp' => $this->lock_timestamp,
            'ttl' => $this->ttl,
        ]);
    }

    /**
     * @inheritDoc
     */
    public function unserialize($serialized)
    {
        $data = unserialize($serialized);

        $this->lock_timestamp = $data['lock_timestamp'];
        $this->ttl = $data['ttl'];
    }
}
