<?php

class shopSeofilterCachedFiltersIterator implements Iterator
{
    private $query_builder;
    private $last_row;
    private $current_iterator;

    public function __construct($query_builder)
    {
        $this->query_builder = $query_builder;
    }

    /**
     * @return shopSeofilterCachedCategoryFilter
     */
    public function current()
    {
        if ($this->current_iterator === null) {
            return null;
        }

        $row = $this->current_iterator->current();

        if ($row) {
            $this->last_row = $row;
        }

        return $row
            ? shopSeofilterCachedCategoryFilter::createByRow([
                'id' => $row['filter_id'],
                'url' => $row['url'],
                'category_id' => $row['category_id']
            ])
            : null;
    }

    public function next()
    {
        if ($this->current_iterator === null) {
            return;
        }

        $this->current_iterator->next();

        if (!$this->current_iterator->valid()) {
            $this->setCurrentIterator();
        }
    }

    public function key()
    {
        if ($this->current_iterator === null) {
            return null;
        }

        return $this->current_iterator->key();
    }

    public function valid()
    {
        return $this->current_iterator !== null && $this->current_iterator->valid();
    }

    public function rewind()
    {
        $this->last_row = null;
        $this->setCurrentIterator();
    }

    private function setCurrentIterator()
    {
        $this->current_iterator = null;
        $iterator = (call_user_func($this->query_builder, $this->last_row))->getIterator();

        if ($iterator->valid()) {
            $this->current_iterator = $iterator;
            $this->current_iterator->rewind();
        }
    }
}
