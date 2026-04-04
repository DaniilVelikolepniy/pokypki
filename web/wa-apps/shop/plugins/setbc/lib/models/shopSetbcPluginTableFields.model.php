<?php
/*
 * @link https://warslab.ru/
 * @author waResearchLab
 * @Copyright (c) 2021 waResearchLab
 */

class shopSetbcPluginTableFieldsModel extends waModel
{
    protected $table;

    public function __construct($type = null, $writable = false, $table)
    {
        $this->table = $table;
        parent::__construct($type, $writable);
    }

    public function getTableFields()
    {
        return $this->fields;
    }
}