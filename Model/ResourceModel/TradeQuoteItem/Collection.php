<?php

namespace Razecode\SimpleQuote\Model\ResourceModel\TradeQuoteItem;

class Collection extends \Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection
{
    /**
     * @var string
     */
    protected $_idFieldName = 'item_id';
    /**
     * Define resource model.
     */
    protected function _construct()
    {
        $this->_init(
            'Razecode\SimpleQuote\Model\TradeQuoteItem',
            'Razecode\SimpleQuote\Model\ResourceModel\TradeQuoteItem'
        );
    }
}
