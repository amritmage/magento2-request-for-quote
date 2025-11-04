<?php

namespace Razecode\SimpleQuote\Model;

use Magento\Framework\Model\ResourceModel\AbstractResource;
use Magento\Framework\Data\Collection\AbstractDb;
use Magento\Framework\Model\AbstractModel;
use Magento\Framework\Model\Context;
use Magento\Framework\Registry;

class TradeQuote extends AbstractModel
{
    const TYPE_QUOTE = 'quote';

    const TYPE_REQUEST = 'request';

    const CACHE_TAG = 'trade_quote';
    
    const STATUS = 0;

    protected $apiAllowedFields = [
        'entity_id',
        'customer_id',
        'customer_number',
        'company_name',
        'email_address',
        'status',
        'total_qty',
        'ref_no',
        'converted_at'
    ];

    /**
     * @var string
     */
    protected $_cacheTag = 'trade_quote';

    /**
     * Prefix of model events names.
     *
     * @var string
     */
    protected $_eventPrefix = 'trade_quote';

    protected $items = [];
    /**
     * @var ResourceModel\TradeQuoteItem\CollectionFactory
     */
    private $itemCollectionFactory;

    /**
     * Initialize resource model.
     */
    protected function _construct()
    {
        $this->_init('Razecode\SimpleQuote\Model\ResourceModel\TradeQuote');
    }

    public function __construct(
        Context $context,
        Registry $registry,
        ResourceModel\TradeQuoteItem\CollectionFactory $itemCollectionFactory,
        AbstractResource $resource = null,
        AbstractDb $resourceCollection = null,
        array $data = []
    ) {
        parent::__construct($context, $registry, $resource, $resourceCollection, $data);
        $this->itemCollectionFactory = $itemCollectionFactory;
    }

    /**
     * @return int
     */
    public function getItemsCount()
    {
        if (!$this->getId()) {
            return 0;
        }

        if (!empty($this->items)) {
            return count($this->items);
        }

        return $this->getItemsCollection()->getSize();
    }

    /**
     * @return TradeQuoteItem[]|null
     */
    public function getItems()
    {
        $this->loadItems();
        return $this->items;
    }

    /**
     * @param array $items
     * @return $this
     */
    public function setItems(array $items)
    {
        foreach ($items as $item) {
            if ($item instanceof TradeQuoteItem) {
                $this->items[$item->getId()] = $item;
            }
        }
        return $this;
    }

    /**
     * Load child items
     * @return $this
     */
    private function loadItems()
    {
        if (!$this->getId() || $this->getIsItemsLoaded() === true) {
            return $this;
        }

        /** @var ResourceModel\TradeQuoteItem\Collection $itemCollection */
        $itemCollection = $this->getItemsCollection();
        $this->setItems($itemCollection->getItems());
        $this->setIsItemsLoaded(true);
        return $this;
    }

    /**
     * @return ResourceModel\TradeQuoteItem\Collection
     */
    private function getItemsCollection()
    {
        /** @var ResourceModel\TradeQuoteItem\Collection $itemCollection */
        $itemCollection = $this->itemCollectionFactory->create();
        $itemCollection->addFieldToFilter('quote_id', $this->getId());
        return $itemCollection;
    }

    /**
     * @return $this
     */
    public function reset()
    {
        $this->getIsItemsLoaded(false);
        $this->items = [];

        return $this;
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
