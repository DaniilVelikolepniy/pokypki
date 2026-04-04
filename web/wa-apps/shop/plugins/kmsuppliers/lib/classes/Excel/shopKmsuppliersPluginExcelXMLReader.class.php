<?php

/**
 * Class shopKmsuppliersPluginExcelXMLReader
 *
 * @property XMLReader $reader
 */
class shopKmsuppliersPluginExcelXMLReader extends shopKmsuppliersPluginExcel
{
    /** @var SimpleXMLElement */
    protected $article;
    protected $data;
    protected $xpath;
    protected $_namespace;

    public function __construct($settings)
    {
        parent::__construct($settings);

        // todo: вынести в отдельный класс список таких колонок
        foreach ([
                     'column_discount',
                     'column_article',
                     'column_price',
                     'column_primary_price',
                     'column_old_price',
                     'column_description',
                     'column_count',
                 ] as $item) {
            if (is_array($this->settings[$item])) {
                foreach ($this->settings[$item] as $i => $v) {
                    $this->settings[$item][$i] = $this->getXPathValue($v);
                }
            } else {
                $this->settings[$item] = $this->getXPathValue($this->settings[$item]);
            }
        }
    }

    public function read()
    {
        $this->log('::START PRICE READING:: '.$this->filename);
        $this->log(':memory usage: '.memory_get_usage(false) / 1024 .'Kb');

        if (empty($this->settings['tag_article'])) {
            return false;
        }

        try {
            $this->readPrice();
        } catch (waException $ex) {
            $this->log('error reading: '.$ex->getMessage());
        }

        $this->log(':peak :memory peak usage:'.memory_get_peak_usage(true) / 1024 .'Kb');
        $this->log('::END PRICE READING::');

        return $this->supplier_article;
    }

    protected function readPrice()
    {
        $this->log('trying to load file '.$this->filename);
        $this->reader = new XMLReader();

        if (strpos($this->filename, 'sitymag.xml')) {
            $xmlFile = fopen($this->filename, 'r+');
            $content = '';
            if (is_resource($xmlFile)) {
                while (!feof($xmlFile)) {
                    $content .= fgets($xmlFile, 4096);
                }
            }
            fclose($xmlFile);
            $content = mb_convert_encoding(
                mb_convert_encoding($content, 'UTF-8', 'Windows-1251'),
                'Windows-1251',
                'UTF-8'
            );

            $xmlOk = $this->reader->XML($content);
        } else {
            $xmlOk = $this->reader->open('file://'.$this->filename);
        }

        if ($xmlOk) {
            $this->log('file loaded! :memory usage: '.memory_get_usage(false) / 1024 .'Kb');
            $this->saveRowsData();
        } else {
            $this->log('file load fail! :memory usage: ' . memory_get_usage(false) / 1024 . 'Kb');
        }
        unset($this->reader);
    }

    /**
     * @param array $rows
     * @param int   $rowEnd
     */
    protected function saveRowsData($rows = [], $rowEnd = PHP_INT_MAX)
    {
        $this->row = 0;

        $this->log('rows loaded! :memory usage: '.memory_get_usage(false) / 1024 .'Kb');

        gc_enable();

        while ($this->reader->read()) {
            // пропускаем теги не товара
            if ($this->reader->name == $this->settings['tag_article'] && $this->reader->nodeType == XMLReader::ELEMENT) {
                // нашли тег, работаем с ним
//            $this->article = new SimpleXMLElement('<kmsuppliersroot>' . $this->reader->readOuterXml() . '</kmsuppliersroot>');
                $this->article = new SimpleXMLElement($this->reader->readOuterXml());
                if (!empty($this->settings['advanced']['kms_namespace'])) {
                    $this->article->registerXPathNamespace('kms', $this->getNamespace());
                }
                $this->row++;

                $article = $this->getArticle();
                if ($article) {
                    $row_data = $this->getRowData($article);
                    $this->supplier_article[$article] = $row_data + $this->additional_fields;
                } else {
                    $this->log("skip row (no article): " . $this->row);
                }

                if ($this->row % self::DBCHUNK == 0) {
                    if (!$this->saveToDataBase()) {
                        break;
                    }
                }
            }
        }
        $this->saveToDataBase();
        gc_disable();
    }

    protected function getDescription()
    {
        $description = [];
        foreach ($this->settings['column_description'] as $dc) {
            $d = $this->getCellValue($dc);
            if ($d) {
                $description[] = $d;
            }
        }

        return implode(' || ', $description);
    }

    protected function letterToNumber($letter)
    {
        return $letter;
    }


    /**
     * @param $xml SimpleXMLElement
     */
    protected function getNamespace()
    {
        if ($this->_namespace === null) {
            $this->_namespace = 'http://www.w3.org/2001/XMLSchema';
            if ($namespace = $this->article->getDocNamespaces()) {
                $this->_namespace = reset($namespace);
            }
        }

        return $this->_namespace;
    }


    protected function getCellValue($cell)
    {
        $return = false;
        if (!$cell) {
            return $return;
        }

        if (is_array($cell)) {
            /** @var SimpleXMLElement[] $cell_value */
            $cell_value = $this->article->xpath($cell['xpath']);
            if ($cell_value) {
                $value = $cell_value[0];
                if ($cell['attribute'] === '') {
                    $return = (string)$value;
                } else {
                    if (isset($value[$cell['attribute']])) {
                        $return = (string)$value[$cell['attribute']];
                    }
                }
            } else {
                $return = false;
            }
        } else {
            $return = (string)$this->article->{$cell};
        }

        return strip_tags($return);
    }

    /**
     * Возвращает xpath по своей нотации, которую я зачем-то ввел...
     *
     * @param $setting
     *
     * @return array|bool
     */
    public function getXPathValue($setting)
    {
        $xpath = '';
        $return = '';
        $xpath_attrs = '';
        $tags = explode('>', $setting);
        $j = 0;
        foreach ($tags as $tag) {
            if (empty($tag)) {
                continue;
            }
            $attrs = explode(':', $tag);
            if (count($attrs) > 1) {
                $xpath_attrs = '';
                $i = 0;
                foreach ($attrs as $attr) {
                    if ($i++ == 0) {
                        $tag = $attr;
                        continue;
                    }
                    @list($a, $v) = explode('=', $attr);
                    if ($v) {
                        $xpath_attrs .= "[@{$a}='{$v}']";
                    } else {
                        $xpath_attrs .= "[@{$a}]";
                        $return = $a;
                    }
                }
//                $xpath .= ($j > 0 ? '/' : '') . $tag . $xpath_attrs;
            }
            $xpath .= ($j++ > 0 ? '/' : '').$tag.$xpath_attrs;
        }

        if (!empty($this->settings['advanced']['kms_namespace'])) {
            $xpath = str_replace('/', '/kms:', $xpath);
        }

        return $xpath ? [
            'xpath'     => (!empty($this->settings['advanced']['kms_namespace']) ? '//kms:' : '//').$xpath,
            'attribute' => $return,
        ] : false;
    }

    protected function autoloadClasses()
    {
    }

    protected function readSheet()
    {
    }
}
