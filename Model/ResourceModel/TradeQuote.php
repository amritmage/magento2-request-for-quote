<?php

namespace Razecode\SimpleQuote\Model\ResourceModel;

/**
 * Grid Grid mysql resource.
 */
class TradeQuote extends \Magento\Framework\Model\ResourceModel\Db\AbstractDb
{
    /**
     * @var string
     */
    protected $_idFieldName = 'entity_id';
    /**
     * @var \Magento\Framework\Stdlib\DateTime\DateTime
     */
    protected $_date;

    /**
     * Construct.
     *
     * @param \Magento\Framework\Model\ResourceModel\Db\Context $context
     * @param \Magento\Framework\Stdlib\DateTime\DateTime $date
     * @param string|null $resourcePrefix
     */
    public function __construct(
        \Magento\Framework\Model\ResourceModel\Db\Context $context,
        \Magento\Framework\Stdlib\DateTime\DateTime $date,
        $resourcePrefix = null
    ) {
        parent::__construct($context, $resourcePrefix);
        $this->_date = $date;
    }

    /**
     * Initialize resource model.
     */
    protected function _construct()
    {
        $this->_init('trade_quote', 'entity_id');
    }

    /**
     * Get trade quote identifier by reference number
     *
     * @param string $refNo
     * @return int|false
     */
    public function getIdByReferenceNumber($refNo)
    {
        $connection = $this->getConnection();

        $select = $connection->select()->from($this->getMainTable(), 'entity_id')->where('ref_no = :ref_no');

        $bind = [':ref_no' => (string)$refNo];

        return $connection->fetchOne($select, $bind);
    }
}
