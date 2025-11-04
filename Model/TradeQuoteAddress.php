<?php

namespace Razecode\SimpleQuote\Model;

class TradeQuoteAddress extends \Magento\Framework\Model\AbstractModel
{

    const TYPE_SHIPPING = 'shipping';
    const TYPE_BILLING = 'billing';

    protected $apiAllowedFields = [
        'address_id',
        'quote_id',
        'email',
        'firstname',
        'lastname',
        'street',
        'city',
        'region',
        'region_id',
        'postcode',
        'telephone',
        'country_id'
    ];

    /**
     * CMS page cache tag.
     */
    const CACHE_TAG = 'trade_quote_address';

    /**
     * @var string
     */
    protected $_cacheTag = 'trade_quote_address';

    /**
     * Prefix of model events names.
     *
     * @var string
     */
    protected $_eventPrefix = 'trade_quote_address';

    /**
     * Initialize resource model.
     */
    protected function _construct()
    {
        $this->_init('Razecode\SimpleQuote\Model\ResourceModel\TradeQuoteAddress');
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
