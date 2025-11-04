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
        'customer_reference'/*,
        'net_cost'*/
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
        $this->_init('Razecode\SimpleQuote\Model\ResourceModel\TradeQuoteItem');
    }

    /**
     * Get EntityId.
     *
     * @return int
     */
    public function getEntityId()
    {
        return $this->getData(self::ENTITY_ID);
    }

    /**
     * Set EntityId.
     */
    public function setEntityId($entityId)
    {
        return $this->setData(self::ENTITY_ID, $entityId);
    }

    /**
     * Get UpdateTime.
     *
     * @return varchar
     */
    public function getUpdateTime()
    {
        return $this->getData(self::UPDATE_TIME);
    }

    /**
     * Set UpdateTime.
     */
    public function setUpdateTime($updateTime)
    {
        return $this->setData(self::UPDATE_TIME, $updateTime);
    }

    /**
     * Get CreatedAt.
     *
     * @return varchar
     */
    public function getCreatedAt()
    {
        return $this->getData(self::CREATED_AT);
    }

    /**
     * Set CreatedAt.
     */
    public function setCreatedAt($createdAt)
    {
        return $this->setData(self::CREATED_AT, $createdAt);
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
