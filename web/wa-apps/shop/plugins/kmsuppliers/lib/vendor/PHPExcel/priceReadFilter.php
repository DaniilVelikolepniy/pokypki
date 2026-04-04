<?php
class priceReadFilter implements PHPExcel_Reader_IReadFilter
{
    /**
     * @var array
     */
    private $columns;
    private $sheet_name = 'TDSheet';
    private $start_row;
    private $end_row;

    public function __construct($columns, $sheet_name)
    {
        $this->columns = $columns;
        $this->sheet_name = $sheet_name;
        $this->start_row = 0;
        $this->end_row = 300000;
    }

    public function setRows($startRow, $chunkSize)
    {
        $this->start_row = $startRow;
        $this->end_row   = $startRow + $chunkSize;
    }

    public function readCell($column, $row, $worksheetName = '')
    {
        if ($worksheetName == $this->sheet_name && in_array($column, $this->columns) && ($row >= $this->start_row && $row < $this->end_row)) {
            return true;
        }
        return false;
    }
}