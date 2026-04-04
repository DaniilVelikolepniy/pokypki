<?php

/**
 * Class shopKmsuppliersPluginSupplierSettings
 */
class shopKmsuppliersPluginSupplierSettings extends shopKmsuppliersPluginStorage
{
    const FILE_TYPE_XML = 'xml';
    const FILE_TYPE_XLS = 'xls';

    const ROUND_UP = 1;
    const ROUND_DOWN = 2;

    const STOCKS_DISTRIBUTION_EQUAL = 0;
    const STOCKS_DISTRIBUTION_DISTRIBUTE = 1;

    const ARTICLE_DELIMITER = '||';
    const DESCRIPTION_DELIMITER = ' || ';

    /**
     * @var null|array
     */
    protected $count_cut_words;

    /**
     * @var null|array
     */
    protected $words_as_count;

    /**
     * shopKmsuppliersPluginSupplierSettings constructor.
     *
     * @param array|string $data
     */
    public function __construct($data)
    {
        if (!is_array($data)) {
            $data = unserialize($data, ['allowed_classes' => false]);
        }

        parent::__construct($data);
    }

    /**
     * @return string
     */
    public function getFiletype()
    {
        return $this->storage['file_type'];
    }

    /**
     * @param string $fileType
     *
     * @return $this
     */
    public function setFiletype($fileType)
    {
        $this->storage['file_type'] = $fileType;

        return $this;
    }

    /**
     * @return string
     */
    public function getSheet()
    {
        return $this->storage['sheet'];
    }

    /**
     * @param string $sheetName
     *
     * @return $this
     */
    public function setSheet($sheetName)
    {
        $this->storage['sheet'] = $sheetName;

        return $this;
    }

    /**
     * @return string
     */
    public function getUrl()
    {
        return $this->storage['url'];
    }

    /**
     * @param string $url
     *
     * @return $this
     */
    public function setUrl($url)
    {
        $this->storage['url'] = $url;

        return $this;
    }

    /**
     * @return string
     */
    public function getUsername()
    {
        return $this->storage['username'];
    }

    /**
     * @param string $username
     *
     * @return $this
     */
    public function setUsername($username)
    {
        $this->storage['username'] = $username;

        return $this;
    }

    /**
     * @return string
     */
    public function getPassword()
    {
        return $this->storage['password'];
    }

    /**
     * @param string $password
     *
     * @return $this
     */
    public function setPassword($password)
    {
        $this->storage['password'] = $password;

        return $this;
    }

    /**
     * @return string
     */
    public function getRowStart()
    {
        return $this->storage['row_start'];
    }

    /**
     * @param string $row_start
     *
     * @return $this
     */
    public function setRowStart($row_start)
    {
        $this->storage['row_start'] = $row_start;

        return $this;
    }

    /**
     * @return string
     */
    public function getRowEnd()
    {
        return $this->storage['row_end'];
    }

    /**
     * @param string $row_end
     *
     * @return $this
     */
    public function setRowEnd($row_end)
    {
        $this->storage['row_end'] = $row_end;

        return $this;
    }

    /**
     * @return string
     */
    public function getTagArticle()
    {
        return $this->storage['tag_article'];
    }

    /**
     * @param string $tag_article
     *
     * @return $this
     */
    public function setTagArticle($tag_article)
    {
        $this->storage['tag_article'] = $tag_article;

        return $this;
    }

    /**
     * @return string
     */
    public function getColumnDiscount()
    {
        return $this->storage['column_discount'];
    }

    /**
     * @param string $column_discount
     *
     * @return $this
     */
    public function setColumnDiscount($column_discount)
    {
        $this->storage['column_discount'] = $column_discount;

        return $this;
    }

    /**
     * @return string
     */
    public function getColumnArticle()
    {
        return $this->storage['column_article'];
    }

    /**
     * @param string $column_article
     *
     * @return $this
     */
    public function setColumnArticle($column_article)
    {
        $this->storage['column_article'] = $column_article;

        return $this;
    }

    /**
     * @return array
     */
    public function getAdvanced()
    {
        return $this->storage['advanced'];
    }

    /**
     * @param array $advanced
     *
     * @return $this
     */
    public function setAdvanced(array $advanced)
    {
        $this->storage['advanced'] = $advanced;

        return $this;
    }

    /**
     * @return string
     */
    public function getArticlePrefix()
    {
        return $this->storage['advanced']['article_prefix'];
    }

    /**
     * @param string $article_prefix
     *
     * @return $this
     */
    public function setArticlePrefix($article_prefix)
    {
        $this->storage['advanced']['article_prefix'] = $article_prefix;

        return $this;
    }

    /**
     * @return string
     */
    public function getArticlePostfix()
    {
        return $this->storage['advanced']['article_postfix'];
    }

    /**
     * @param string $article_postfix
     *
     * @return $this
     */
    public function setArticlePostfix($article_postfix)
    {
        $this->storage['advanced']['article_postfix'] = $article_postfix;

        return $this;
    }

    /**
     * @param string $article_trim
     *
     * @return $this
     */
    public function setArticleTrim($article_trim)
    {
        $this->storage['advanced']['article_trim'] = $article_trim;

        return $this;
    }

    /**
     * @return string
     */
    public function getCsvEncoding()
    {
        return $this->storage['advanced']['csv']['encoding'];
    }

    /**
     * @param string $encoding
     *
     * @return $this
     */
    public function setCsvEncoding($encoding)
    {
        $this->storage['advanced']['csv']['encoding'] = $encoding;

        return $this;
    }

    /**
     * @return string
     */
    public function getCsvDelimiter()
    {
        return $this->storage['advanced']['csv']['delimiter'];
    }

    /**
     * @param string $delimiter
     *
     * @return $this
     */
    public function setCsvDelimiter($delimiter)
    {
        $this->storage['advanced']['csv']['delimiter'] = $delimiter;

        return $this;
    }

    /**
     * @return string
     */
    public function getCsvEnclosure()
    {
        return $this->storage['advanced']['csv']['enclosure'];
    }

    /**
     * @param string $enclosure
     *
     * @return $this
     */
    public function setCsvEnclosure($enclosure)
    {
        $this->storage['advanced']['csv']['enclosure'] = $enclosure;

        return $this;
    }

    /**
     * @return string
     */
    public function getEmptyRows()
    {
        return $this->storage['advanced']['empty_rows'];
    }

    /**
     * @param string $empty_rows
     *
     * @return $this
     */
    public function setEmptyRows($empty_rows)
    {
        $this->storage['advanced']['empty_rows'] = $empty_rows;

        return $this;
    }

    /**
     * @param bool $as_array
     *
     * @return string|array
     */
    public function getCountCutWords($as_array = true)
    {
        $count_cut_words = $this->storage['advanced']['count_cut_words'];

        if ($as_array) {
            if ($this->count_cut_words === null) {
                $cut = explode(PHP_EOL, $count_cut_words);
                $this->count_cut_words = array_unique($cut);
            }

            return $this->count_cut_words;
        }

        return $count_cut_words;
    }

    /**
     * @param string $count_cut_words
     *
     * @return $this
     */
    public function setCountCutWords($count_cut_words)
    {
        $this->storage['advanced']['count_cut_words'] = $count_cut_words;

        return $this;
    }

    /**
     * @param bool $as_array
     *
     * @return array|string
     */
    public function getWordsAsCount($as_array = true)
    {
        $words_as_count = $this->storage['advanced']['words_as_count'];

        if ($as_array) {
            if ($this->words_as_count === null) {
                $this->words_as_count = [];
                $words = explode(PHP_EOL, $words_as_count);
                foreach ($words as $w) {
                    $word_count = explode(':', $w);
                    $count_value = trim($word_count[count($word_count) - 1]);
                    unset($word_count[count($word_count) - 1]);

                    $key = preg_replace('/\x{00a0}|\s/siu', '', implode(':', $word_count));
                    $this->words_as_count[$key] = $count_value !== '' ? $count_value : null;
                }
            }

            return $this->words_as_count;
        }

        return $words_as_count;
    }

    /**
     * @param string $words_as_count
     *
     * @return $this
     */
    public function setWordsAsCount($words_as_count)
    {
        $this->storage['advanced']['words_as_count'] = $words_as_count;

        return $this;
    }

    /**
     * @return string
     */
    public function getExpireIn()
    {
        return $this->storage['advanced']['expire_in'];
    }

    /**
     * @param string $expire_in
     *
     * @return $this
     */
    public function setExpireIn($expire_in)
    {
        $this->storage['advanced']['expire_in'] = $expire_in;

        return $this;
    }

    /**
     * @return string
     */
    public function getExcelClass()
    {
        return $this->storage['advanced']['excel_class'];
    }

    /**
     * @param string $excel_class
     *
     * @return $this
     */
    public function setExcelClass($excel_class)
    {
        $this->storage['advanced']['excel_class'] = $excel_class;

        return $this;
    }

    /**
     * @return string
     */
    public function getColumnPrice()
    {
        return $this->storage['column_price'];
    }

    /**
     * @param string $column_price
     *
     * @return $this
     */
    public function setColumnPrice($column_price)
    {
        $this->storage['column_price'] = $column_price;

        return $this;
    }

    /**
     * @return string
     */
    public function getColumnPrimaryPrice()
    {
        return $this->storage['column_primary_price'];
    }

    /**
     * @param string $column_primary_price
     *
     * @return $this
     */
    public function setColumnPrimaryPrice($column_primary_price)
    {
        $this->storage['column_primary_price'] = $column_primary_price;

        return $this;
    }

    /**
     * @return string
     */
    public function getColumnOldPrice()
    {
        return $this->storage['column_old_price'];
    }

    /**
     * @return string
     */
    public function getColumnPriceOrder()
    {
        return $this->storage['price_order'];
    }

    /**
     * @param string $column_old_price
     *
     * @return $this
     */
    public function setColumnOldPrice($column_old_price)
    {
        $this->storage['column_old_price'] = $column_old_price;

        return $this;
    }

    /**
     * @param string $price_order
     *
     * @return $this
     */
    public function setColumnPriceOrder($price_order)
    {
        $this->storage['price_order'] = $price_order;

        return $this;
    }

    /**
     * @return string
     */
    public function getColumnDescription()
    {
        return $this->storage['column_description'];
    }

    /**
     * @param string $column_description
     *
     * @return $this
     */
    public function setColumnDescription($column_description)
    {
        $this->storage['column_description'] = $column_description;

        return $this;
    }

    /**
     * @return string
     */
    public function getColumnCount()
    {
        return $this->storage['column_count'];
    }

    /**
     * @param string $column_count
     *
     * @return $this
     */
    public function setColumnCount($column_count)
    {
        $this->storage['column_count'] = $column_count;

        return $this;
    }

    /**
     * @return string
     */
    public function getCurrency()
    {
        return $this->storage['currency'];
    }

    /**
     * @param string $currency
     *
     * @return $this
     */
    public function setCurrency($currency)
    {
        $this->storage['currency'] = $currency;

        return $this;
    }

    /**
     * @return string
     */
    public function getCurrencyManual()
    {
        return $this->storage['currency_manual'];
    }

    /**
     * @param string $currency_manual
     *
     * @return $this
     */
    public function setCurrencyManual($currency_manual)
    {
        $this->storage['currency_manual'] = $currency_manual;

        return $this;
    }

    /**
     * @return string
     */
    public function getColumnCurrencies()
    {
        return $this->storage['column_currencies'];
    }

    /**
     * @param string $column_currencies
     *
     * @return $this
     */
    public function setColumnCurrencies($column_currencies)
    {
        $this->storage['column_currencies'] = $column_currencies;

        return $this;
    }

    /**
     * @return array
     */
    public function getCurrencies()
    {
        return $this->storage['currencies'];
    }

    /**
     * @param array $currencies
     *
     * @return $this
     */
    public function setCurrencies(array $currencies)
    {
        $this->storage['currencies'] = $currencies;

        return $this;
    }

    /**
     * @return array
     */
    public function getStockIds()
    {
        return $this->storage['stock_ids'];
    }

    /**
     * @param array $stock_ids
     *
     * @return $this
     */
    public function setStockIds(array $stock_ids)
    {
        $this->storage['stock_ids'] = $stock_ids;

        return $this;
    }

    /**
     * @return int
     */
    public function getStockDistribution()
    {
        return $this->storage['stock_distribution'] ?? 0;
    }

    /**
     * @param int $stock_distribution
     *
     * @return $this
     */
    public function setStockDistribution($stock_distribution)
    {
        $this->storage['stock_distribution'] = $stock_distribution;

        return $this;
    }

    /**
     * @return int
     */
    public function getMinMarkupPercent()
    {
        return $this->storage['min_markup_percent'];
    }

    /**
     * @param int $min_markup_percent
     *
     * @return $this
     */
    public function setMminMarkupPercent($min_markup_percent)
    {
        $this->storage['min_markup_percent'] = $min_markup_percent;

        return $this;
    }

    /**
     * @return int|float
     */
    public function getMinMarkupRub()
    {
        return $this->storage['min_markup_rub'];
    }

    /**
     * @param int|float $min_markup_rub
     *
     * @return $this
     */
    public function setMinMarkupRub($min_markup_rub)
    {
        $this->storage['min_markup_rub'] = $min_markup_rub;

        return $this;
    }

    /**
     * @return int|float
     */
    public function getMarkupRound()
    {
        return $this->storage['round'];
    }

    /**
     * @param int|float $round
     *
     * @return $this
     */
    public function setMarkupRound($round)
    {
        $this->storage['round'] = $round;

        return $this;
    }

    /**
     * @return int|float
     */
    public function getMarkupRoundTo()
    {
        return $this->storage['round_to'];
    }

    /**
     * @param int|float $round_to
     *
     * @return $this
     */
    public function setMarkupRoundTo($round_to)
    {
        $this->storage['round_to'] = $round_to;

        return $this;
    }

    /**
     * @return int|float
     */
    public function getDiscount()
    {
        return $this->storage['discount'];
    }

    /**
     * @param int|float $discount
     *
     * @return $this
     */
    public function setDiscount($discount)
    {
        $this->storage['discount'] = $discount;

        return $this;
    }

    /**
     * @return int|float
     */
    public function getPurchaseMarkup()
    {
        return $this->storage['purchase_markup'];
    }

    /**
     * @param int|float $purchase_markup
     *
     * @return $this
     */
    public function setPurchaseMarkup($purchase_markup)
    {
        $this->storage['purchase_markup'] = $purchase_markup;

        return $this;
    }

    /**
     * @return bool
     */
    public function getStockNull()
    {
        return !empty($this->storage['stock_null']);
    }

    /**
     * @param string $stock_null
     *
     * @return $this
     */
    public function setStockNull($stock_null)
    {
        $this->storage['stock_null'] = $stock_null;

        return $this;
    }

    /**
     * @return bool
     */
    public function getStockNotSum()
    {
        return !empty($this->storage['stock_not_sum']);
    }

    /**
     * @param string $stock_null
     *
     * @return $this
     */
    public function setStockNotSum($stock_not_sum)
    {
        $this->storage['stock_not_sum'] = $stock_not_sum;

        return $this;
    }

    /**
     * @return bool
     */
    public function getStockAddCount()
    {
        return !empty($this->storage['stock_add_count']);
    }

    /**
     * @param $stock_add_count
     *
     * @return $this
     */
    public function setStockAddCount($stock_add_count)
    {
        $this->storage['stock_add_count'] = $stock_add_count;

        return $this;
    }

    /**
     * @return string
     */
    public function getArticleDelimiter()
    {
        return ifset($this->storage, 'advanced', 'article_delimiter', self::ARTICLE_DELIMITER);
    }

    /**
     * @return string
     */
    public function getDescriptionDelimiter()
    {
        return ifset($this->storage, 'advanced', 'description_delimiter', self::DESCRIPTION_DELIMITER);
    }

    /**
     * @return string
     */
    public function __toString()
    {
        return serialize($this->storage);
    }
}
