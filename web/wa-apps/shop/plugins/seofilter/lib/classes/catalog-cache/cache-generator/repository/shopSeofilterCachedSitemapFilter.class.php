<?php

class shopSeofilterCachedSitemapFilter
{
    private $id;
    private $seo_name;
    private $url;
    private $category_id;

    public function __construct(
        $id,
        $seo_name,
        $url,
        $category_id
    ) {
        $this->id = $id;
        $this->seo_name = $seo_name;
        $this->url = $url;
        $this->category_id = $category_id;
    }

    public static function createByRow($row)
    {
        return new self(
            $row['id'],
            $row['seo_name'],
            $row['url'],
            $row['category_id']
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

    public function getCategoryId()
    {
        return $this->category_id;
    }

    public function getSeoName()
    {
        return $this->seo_name;
    }
}
