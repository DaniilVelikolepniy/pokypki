<?php

class shopSeofilterCachedExtendedFiltersIterator implements Iterator
{
    private $select_iterator;

    public function __construct(waDbResultSelect $select)
    {
        $this->select_iterator = $select->getIterator();
    }

    /**
     * @return shopSeofilterCachedExtendedFilter
     */
    #[\ReturnTypeWillChange]
    public function current()
    {
        $row = $this->select_iterator->current();

        return $row
            ? shopSeofilterCachedExtendedFilter::createByRow($row)
            : null;
    }

    #[\ReturnTypeWillChange]
    public function next()
    {
        $this->select_iterator->next();
    }

    #[\ReturnTypeWillChange]
    public function key()
    {
        return $this->select_iterator->key();
    }

    #[\ReturnTypeWillChange]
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
