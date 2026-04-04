<?php

class shopSeofilterCachedExtendedFilter
{
    private $id;
    private $url;
    private $feature_id;
    private $value_id;

    public function __construct(
        $id,
        $url,
        $feature_id,
        $value_id
    ) {
        $this->id = $id;
        $this->url = $url;
        $this->feature_id = $feature_id;
        $this->value_id = $value_id;
    }

    public static function createByRow($row)
    {
        return new self(
            $row['id'],
            $row['url'],
            ifset($row, 'feature_id', null),
            ifset($row, 'value_id', null)
        );
    }

    public function getId()
    {
        return $this->id;
    }

    public function getUrl()
    {
        return $this->url;
    }

    public function getFeatureId()
    {
        return $this->feature_id;
    }

    public function getValueId()
    {
        return $this->value_id;
    }
}
