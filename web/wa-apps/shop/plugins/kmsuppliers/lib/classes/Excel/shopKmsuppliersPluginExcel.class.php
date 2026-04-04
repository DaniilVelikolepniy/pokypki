<?php

/**
 * Created by PhpStorm.
 * User: kirillmaramygin
 * Date: 5/27/16
 * Time: 12:41 PM
 */
abstract class shopKmsuppliersPluginExcel
{
    const DBCHUNK         = 401;
    const ENCODING_UTF8   = 'UTF8';
    const ENCODING_CP1251 = 'CP1251';

    protected $detailed_log;
    protected $letters = [];
    protected $nums    = [];

    protected $settings;
    protected $filename;
    protected $current_row;
    protected $row        = 0;
    protected $empty_rows = 50;
    protected $supplier_article;
    protected $articles_count;
    protected $chunked    = false;
    /**
     * @var  shopKmsuppliersPluginImportCurrentModel
     */
    protected $model;
    protected $user_id;
    protected $error;
    protected $use_row_index = false;
    protected $sheet_name;
    /**
     * @var PHPExcel|SpreadsheetReader|Box\Spout\Reader\ReaderInterface|XMLReader|SimpleXLSX
     */
    protected $reader;
    /**
     * @var array
     */
    protected $additional_fields;
    protected $currencies = [];

    public function __construct($settings)
    {
        $this->letters = range('a', 'z');
        $this->nums = array_flip($this->letters);

        $this->settings = $settings;
        $this->settings['empty_rows'] = !empty($this->settings['advanced']['empty_rows']) ? $this->settings['advanced']['empty_rows'] : 50;

        $this->setConversionSettings();

//        $this->settings['encoding'] = empty($this->settings['encoding']) ? self::ENCODING_UTF8 : $this->settings['encoding'];

        $this->filename = $this->settings['filename'];
        $this->additional_fields = $this->settings['additional_fields'];
        $this->supplier_article = [];
        $this->detailed_log = $this->settings['detailed_log'];

        $this->model = $this->settings['model'];
        $this->user_id = wa()->getEnv() === 'cli' ? -1 : wa()->getUser()->getId();

        $this->setCountSettings();

//        $this->log_detailed_filename = shopKmsuppliersPluginHelper::getLogFilename($this->detailed_log);
//        $this->log_filename = shopKmsuppliersPluginHelper::getLogFilename();
        if ($this->detailed_log) {
            waLog::delete(shopKmsuppliersPluginHelper::getLogFilename($this->detailed_log));
        }

        $this->setCsvSettings();

        $this->setArticleSettings();

        $this->log('using ' . get_class($this));

        $this->autoloadClasses();

        $this->log("\tsettings: " . print_r($this->settings, 1));
    }

    protected function setArticleSettings()
    {
        $this->settings['advanced']['article_prefix'] = !empty($this->settings['advanced']['article_prefix']) ? $this->settings['advanced']['article_prefix'] : '';
        $this->settings['advanced']['article_postfix'] = !empty($this->settings['advanced']['article_postfix']) ? $this->settings['advanced']['article_postfix'] : '';
        $this->settings['advanced']['article_trim'] = !empty($this->settings['advanced']['article_trim']) ? $this->settings['advanced']['article_trim'] : '';

        if (!empty($this->settings['advanced']['article_cut_symbols'])) {
            $this->settings['advanced']['article_cut_symbols'] = array_unique(
                array_map(
                    function ($el) {
                        return trim($el, "\r");
                    },
                    explode("\n", $this->settings['advanced']['article_cut_symbols'])
                )
            );
        }
    }

    protected function setCountSettings()
    {
        if (!empty($this->settings['advanced']['words_as_count'])) {
            $words = array_unique(
                array_map(
                    function ($el) {
                        return trim($el, "\r");
                    },
                    explode("\n", $this->settings['advanced']['words_as_count'])
                )
            );
            foreach ($words as $w) {
                $word_count = explode(':', $w);
                if (count($word_count) == 2) {
                    $count_value = trim($word_count[1]);
                    $this->settings['advanced']['words_as_count_parsed'][$this->cutSpace(
                        trim($word_count[0])
                    )] = ($count_value !== '' ? $count_value : null);
                }
            }
        }

        if (!empty($this->settings['advanced']['count_cut_words'])) {
            $this->settings['advanced']['count_cut_words'] = array_unique(
                array_map(
                    function ($el) {
                        return trim($el, "\r");
                    },
                    explode("\n", $this->settings['advanced']['count_cut_words'])
                )
            );
        }
    }

    protected function setConversionSettings()
    {
        // валюты и конвертация
        $this->settings['conversion'] = 1; // чтобы ничего не поменялось по-умолчанию
        $currency_model = new shopCurrencyModel();
        $shop_currency = $currency_model->getPrimaryCurrency();
        $this->settings['currency'] = isset($this->settings['currency']) ? $this->settings['currency'] : $shop_currency;
        // валюта по-дефолту
        if ($this->settings['currency'] != $shop_currency) {
            $this->currencies[0] = [
                'rate' => shopKmsuppliersPluginHelper::floatVal(
                    !empty($this->settings['currency_manual'])
                        ? shopKmsuppliersPluginHelper::floatVal($this->settings['currency_manual'])
                        : $currency_model->getRate($this->settings['currency'])
                ),
                'code' => $this->settings['currency'],
            ];
        } else {
            $this->currencies[0] = [
                'rate' => 1.0,
                'code' => $this->settings['currency'],
            ];
        }
        // у нас есть данные по валютам
        if (!empty($this->settings['currencies'])) {
            foreach ($this->settings['currencies'] as $currency) {
                $this->currencies[$currency['id']] = [
                    'rate' => !empty($currency['manual'])
                        ? shopKmsuppliersPluginHelper::floatVal($currency['manual'])
                        : shopKmsuppliersPluginHelper::floatVal($currency_model->getRate($currency['shop'])),
                    'code' => $currency['shop'],
                ];
            }
        }
    }

    protected function setCsvSettings()
    {
        if (!empty($this->settings['advanced']['csv']['delimiter'])) {
            switch ($this->settings['advanced']['csv']['delimiter']) {
                case 'comma':
                    $this->settings['advanced']['csv']['delimiter'] = ",";
                    break;
                case 'semicolon':
                    $this->settings['advanced']['csv']['delimiter'] = ";";
                    break;
                case 'tab':
                    $this->settings['advanced']['csv']['delimiter'] = "\t";
                    break;
                case 'pipe':
                    $this->settings['advanced']['csv']['delimiter'] = "|";
                    break;
                case 'colon':
                    $this->settings['advanced']['csv']['delimiter'] = ":";
                    break;
            }
        } else {
            $this->settings['advanced']['csv']['delimiter'] = ",";
        }
        if (!empty($this->settings['advanced']['csv']['enclosure'])) {
            switch ($this->settings['advanced']['csv']['enclosure']) {
                case 'single':
                    $this->settings['advanced']['csv']['enclosure'] = "'";
                    break;
                case 'double':
                    $this->settings['advanced']['csv']['enclosure'] = '"';
                    break;
            }
        } else {
            $this->settings['advanced']['csv']['enclosure'] = '"';
        }
        $this->settings['advanced']['csv']['encoding'] = !empty($this->settings['advanced']['csv']['encoding']) ? $this->settings['advanced']['csv']['encoding'] : 'UTF-8';
    }

    abstract protected function autoloadClasses();

    /**
     * @return array|bool parsed articles or false
     */
    abstract public function read();

    abstract protected function readPrice();

    abstract protected function readSheet();

    protected function letterToNumber($letter)
    {
        if (is_numeric($letter)) {
            return $letter;
        }
        $length = strlen($letter);
        $num = ($length - 1) * 26;
        $letter = substr($letter, -1);
        if ($letter && isset($this->nums[strtolower($letter)])) {
            return $num + $this->nums[strtolower($letter)];
        }

        return '';
    }

    /**
     * @param array $additional_fields
     */
    public function setAdditionalFields($additional_fields)
    {
        $this->additional_fields = $additional_fields;
    }

    public function setFilename($filename)
    {
        $this->filename = $filename;
    }

    protected function setEncoding()
    {
    }

    public function getPrice($price)
    {
        $price = $this->cutWords($price);
        $price = $this->cutSpace($price);
        $price = shopKmsuppliersPluginHelper::floatVal($price);
        $price = $this->calculatePriceWithConversion($price);

        return $price;
    }

    protected function calculatePriceWithConversion($price)
    {
        if ($this->settings['conversion'] === 1) {
            return $price;
        }

        return $price * $this->settings['conversion'];
    }

    /**
     * Берем курс для текущей строки
     *
     * @param $value
     *
     * @return array
     */
    protected function getConversionRate($value)
    {
        return $value && array_key_exists($value, $this->currencies)
            ? $this->currencies[$value]
            : $this->currencies[0];
    }

    protected function log($msg)
    {
        shopKmsuppliersPluginHelper::log($msg, $this->detailed_log);
    }

    protected function getCellValue($cell)
    {
        $cell = $this->letterToNumber($cell);

        if (isset($this->current_row[$cell])) {
            return trim($this->current_row[$cell]);
        }

        return '';
    }

    /**
     * @return int|string|null
     */
    protected function getCleanCount()
    {
        $countSum = $this->settings['column_count'] ? 0 : '';

        foreach ($this->settings['column_count'] as $cell) {
            $count = $this->getCellValue($cell);

            // cut trash words
            $count = $this->cutWords($count);

            // cut spaces
            $count = $this->cutSpace($count);

            // word -> count
            if (isset($this->settings['advanced']['words_as_count_parsed'])
                && array_key_exists($count, $this->settings['advanced']['words_as_count_parsed'])
            ) {
                $count = $this->settings['advanced']['words_as_count_parsed'][$count];
            }

            if ($count === null) {
                $countSum = null;
                break;
            }

            $countSum += (int) $count;
        }

        return $countSum;
    }

    protected function cutWords($value)
    {
        // cut trash words
        if (!empty($this->settings['advanced']['count_cut_words'])) {
            $value = str_replace($this->settings['advanced']['count_cut_words'], '', $value);
        }

        return $value;
    }

    protected function cutSpace($value)
    {
        return preg_replace('/\x{00a0}|\s/siu', '', $value);
    }

    public function isChunked()
    {
        return $this->chunked;
    }

    /**
     * @return mixed
     */
    public function getArticlesCount()
    {
        return $this->articles_count;
    }

    /**
     * @return mixed
     */
    public function getError()
    {
        return $this->error;
    }

    protected function getCurrenciesColumnValue()
    {
        if (!empty($this->settings['column_currencies'])
            && ($value = $this->getCellValue($this->settings['column_currencies']))
        ) {
            return $value;
        }

        return false;
    }

    protected function getPrimaryPriceColumnValue()
    {
        if (!empty($this->settings['column_primary_price'])
            && ($value = $this->getPrice($this->getCellValue($this->settings['column_primary_price'])))
        ) {
            return $value;
        };

        return false;
    }

    protected function hasOldPriceColumn()
    {
        if (!empty($this->settings['column_old_price'])
            && ($value = $this->getPrice($this->getCellValue($this->settings['column_old_price'])))
        ) {
            return $value;
        }

        return false;
    }

    protected function getRowData($article, $other = [])
    {
        // задаем конвертацию для всей строки
        $currency = $this->getCurrenciesColumnValue();
        if ($currency) {
            $other['currency'] = $currency;
        }
        $conversion = $this->getConversionRate($currency);
        $this->settings['conversion'] = $conversion['rate'];
//        $other['shop_currency'] = $conversion['code'];

        if ($value = $this->getPrimaryPriceColumnValue()) {
            $other['primary_price'] = $value;
        }

        // зачеркнутая цена
        if ($value = $this->hasOldPriceColumn()) {
            $other['old_price'] = $value;
        }

        $price = '';
        if (!empty($this->settings['column_price'])) {
            $price = $this->getPrice($this->getCellValue($this->settings['column_price']));
            $other['price'] = $price;
        }

        $count = $this->getCleanCount();

        return [
            'row' => $this->row,
            'article' => $article,
            'price' => $price,
            'count' => $count,
            'description' => $this->getDescription(),
            'group' => !empty($this->settings['column_discount'])
                ? strtolower($this->getCellValue($this->letterToNumber($this->settings['column_discount'])))
                : '',
            'other_fields' => !empty($other) ? json_encode($other) : null,
            'last_update' => date('Y-m-d H:i:s'),
            'user_id' => $this->user_id,
        ];
    }

    protected function saveToDataBase()
    {
        if (!$this->model->multipleInsert(
            array_values($this->supplier_article),
            waModel::INSERT_ON_DUPLICATE_KEY_UPDATE
        )) {
            $this->error = 'Ошибка добавления в таблицу ' . $this->model->getTableName();

            return false;
        }
        $this->log(
            'inserted ' . count($this->supplier_article) . '; :memory usage: ' . memory_get_usage(false) / 1024 . 'Kb'
        );
        $this->articles_count += count($this->supplier_article);
        $this->supplier_article = [];

        gc_collect_cycles();

        return true;
    }

    /**
     * @param iterable $rows
     * @param int   $rowEnd
     */
    protected function saveRowsData($rows, $rowEnd = PHP_INT_MAX)
    {
        $this->row = 0;
        $this->empty_rows = $this->settings['empty_rows'];

        $this->log(sprintf('rows loaded! :memory usage: %sKb', memory_get_usage(false) / 1024));

        gc_enable();

        $rowEnd = min($rowEnd, $this->settings['row_end']);

        foreach ($rows as $this->current_row) {
            $this->row++;

            $article = $this->getArticle();
            if ($this->row < $this->settings['row_start']) {
                $this->log(sprintf('skip row with article %s', $article));
                continue;
            }

            if ($this->row > $rowEnd || !$this->empty_rows) {  // end or 50 empty articles
                $this->log('Empty rows limit or rows end reached. Break');
                break;
            }

            if ($article) {
                $this->empty_rows = $this->settings['empty_rows']; //reset empty rows if found article

                $row_data = $this->getRowData($article);

                $this->supplier_article[$article] = $row_data + $this->additional_fields;
            } else {
                $this->empty_rows--;
                $this->log(sprintf('skip row (no article): %s (empty rows: %s)', $this->row, $this->empty_rows));
            }

            if ($this->row % self::DBCHUNK === 0) {
                $this->log(
                    sprintf(
                        'time to save next chunk. (passed: %s) :memory usage: %sKb',
                        $this->row,
                        memory_get_usage(false) / 1024
                    )
                );

                if (!$this->saveToDataBase()) {
                    break;
                }
            }

            if (!$this->empty_rows) { // 50 empty articles = end of price
                break;
            }
        }

        $this->log(
            sprintf(
                'time to save LAST chunk. (passed: %s) :memory usage: %sKb',
                $this->row,
                memory_get_usage(false) / 1024
            )
        );

        $this->saveToDataBase();

        gc_disable();
    }

    protected function processRow()
    {

    }

    /**
     * @return string
     */
    protected function getArticlePrefix()
    {
        return $this->settings['advanced']['article_prefix'];
    }

    /**
     * @return string
     */
    protected function getArticlePostfix()
    {
        return $this->settings['advanced']['article_postfix'];
    }

    /**
     * @return string
     */
    protected function getArticleTrim()
    {
        return $this->settings['advanced']['article_trim'];
    }

    /**
     * @return string
     */
    protected function getArticleDelimiter()
    {
        return ifset(
            $this->settings,
            'advanced',
            'article_delimiter',
            shopKmsuppliersPluginSupplierSettings::ARTICLE_DELIMITER
        );
    }

    /**
     * @return string
     */
    protected function getDescriptionDelimiter()
    {
        return ifset(
            $this->settings,
            'advanced',
            'description_delimiter',
            shopKmsuppliersPluginSupplierSettings::DESCRIPTION_DELIMITER
        );
    }

    /**
     * Получает артикул из прайса, учитывая составной артикул и префикс/постфикс
     *
     * @return string
     */
    protected function getArticle()
    {
        $article = [];
        foreach ($this->settings['column_article'] as $dc) {
            $d = $this->getCellValue($dc);

            // cut trash symbols
            if (!empty($this->settings['advanced']['article_cut_symbols'])) {
                $d = str_replace($this->settings['advanced']['article_cut_symbols'], '', $d);
            }

            if ($this->settings['advanced']['article_trim']) {
                $d = trim($d);
            }

            if ($d) {
                $article[] = $d;
            }
        }

        $combined_article = implode($this->getArticleDelimiter(), $article);
        if ($combined_article) {
            $combined_article = $this->getArticlePrefix() . $combined_article . $this->getArticlePostfix();
        }

        return $combined_article;
    }

    /**
     * @return string
     */
    protected function getDescription()
    {
        $description = [];
        foreach ($this->settings['column_description'] as $dc) {
            $d = $this->getCellValue($this->letterToNumber($dc));
            if ($d) {
                $description[] = $d;
            }
        }

        return implode($this->getDescriptionDelimiter(), $description);
    }

    /**
     * @return string
     */
    protected function getCsvEncoding()
    {
        return $this->settings['advanced']['csv']['encoding'];
    }

    /**
     * @return string
     */
    protected function getXlsEncoding()
    {
        return isset($this->settings['advanced']['xls']['encoding']) ? $this->settings['advanced']['xls']['encoding'] : 'CP1252';
    }

    /**
     * @return string
     */
    protected function getCsvDelimiter()
    {
        return $this->settings['advanced']['csv']['delimiter'];
    }

    /**
     * @return string
     */
    protected function getCsvEnclosure()
    {
        return $this->settings['advanced']['csv']['enclosure'];
    }

    /**
     * @param string $article
     * @param array  $data
     */
    protected function addArticleData($article, $data)
    {
        $this->supplier_article[$article] = $data;
    }
}
