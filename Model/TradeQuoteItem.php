<?php

namespace Razecode\SimpleQuote\Model;

use Magento\Framework\Model\AbstractModel;

class TradeQuoteItem extends AbstractModel
{
    protected $apiAllowedFields = [
        'item_id',
        'quote_id',
        'sku',
        'name',
        'qty_ordered',
        'unit_price',
        'line_price',
        'customer_reference'
    ];

    /**
     * CMS page cache tag.
     */
    const CACHE_TAG = 'trade_quote_item';

    /**
     * @var string
     */
    protected $_cacheTag = 'trade_quote_item';

    /**
     * Prefix of model events names.
     *
     * @var string
     */
    protected $_eventPrefix = 'trade_quote_item';

    /**
     * Initialize resource model.
     */
    protected function _construct()
    {
        $this->_init(\Razecode\SimpleQuote\Model\ResourceModel\TradeQuoteItem::class);
    }

    /**
     * @param array $keys
     * @return array
     */
    public function getApiData(array $keys = [])
    {
        return $this->toArray(!empty($keys) ? $keys : $this->apiAllowedFields);
    }
}
