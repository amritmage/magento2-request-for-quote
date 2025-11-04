<?php

namespace Razecode\SimpleQuote\Model\ResourceModel\TradeQuoteAddress;

class Collection extends \Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection
{
    /**
     * @var string
     */
    protected $_idFieldName = 'address_id';
    /**
     * Define resource model.
     */
    protected function _construct()
    {
        $this->_init(
            'Razecode\SimpleQuote\Model\TradeQuoteAddress',
            'Razecode\SimpleQuote\Model\ResourceModel\TradeQuoteAddress'
        );
    }
}
