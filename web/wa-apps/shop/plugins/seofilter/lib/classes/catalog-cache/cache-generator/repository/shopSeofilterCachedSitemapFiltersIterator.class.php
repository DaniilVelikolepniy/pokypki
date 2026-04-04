<?php

class shopSeofilterCachedSitemapFiltersIterator implements Iterator
{
    private $select_iterator;

    public function __construct(waDbResultSelect $select)
    {
        $this->select_iterator = $select->getIterator();
    }

    /**
     * @return shopSeofilterCachedSitemapFilter
     */
    public function current()
    {
        $row = $this->select_iterator->current();

        return $row
            ? shopSeofilterCachedSitemapFilter::createByRow($row)
            : null;
    }

    public function next()
    {
        $this->select_iterator->next();
    }

    public function key()
    {
        return $this->select_iterator->key();
    }

    public function valid()
    {
        return $this->select_iterator->valid();
    }

    #[\ReturnTypeWillChange]
    public function rewind()
    {
        $this->select_iterator->rewind();
    }
}
