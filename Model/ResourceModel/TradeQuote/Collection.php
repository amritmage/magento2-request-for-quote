<?php

namespace Razecode\SimpleQuote\Model\ResourceModel\TradeQuote;

class Collection extends \Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection
{
    /**
     * @var string
     */
    protected $_idFieldName = 'entity_id';
    /**
     * Define resource model.
     */
    protected function _construct()
    {
        $this->_init(
            'Razecode\SimpleQuote\Model\TradeQuote',
            'Razecode\SimpleQuote\Model\ResourceModel\TradeQuote'
        );
    }
}
