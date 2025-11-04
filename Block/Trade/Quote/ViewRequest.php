<?php
/**
 * Copyright © 2016 Magento. All rights reserved.
 * See COPYING.txt for license details.
 */
namespace Razecode\SimpleQuote\Block\Trade\Quote;

/**
 * Sales order history block
 */
class ViewRequest extends \Magento\Framework\View\Element\Template
{
    /**
     * @var \Magento\Sales\Model\ResourceModel\Order\CollectionFactory
     */
    protected $tradeQuoteCollectionFactory;

    protected $customerSession;
    protected $countryFactory;
    protected $quoteStatus;
    protected $priceHelper;

    /**
     * @param \Magento\Framework\View\Element\Template\Context $context
     * @param \Magento\Sales\Model\ResourceModel\Order\CollectionFactory $orderCollectionFactory
     * @param \Magento\Customer\Model\Session $customerSession
     * @param \Magento\Sales\Model\Order\Config $orderConfig
     * @param array $data
     */
    public function __construct(
        \Magento\Framework\View\Element\Template\Context $context,
        \Razecode\SimpleQuote\Model\TradeQuoteFactory $tradeQuoteFactory,
        \Razecode\SimpleQuote\Model\ResourceModel\TradeQuote\CollectionFactory $tradeQuoteCollectionFactory,
        \Razecode\SimpleQuote\Model\ResourceModel\TradeQuoteItem\CollectionFactory $tradeQuoteItemCollectionFactory,
        \Magento\Customer\Model\Session $customerSession,
        \Magento\Directory\Model\CountryFactory $countryFactory,
        \Razecode\SimpleQuote\Model\Source\QuoteStatus $quoteStatus,
        \Razecode\SimpleQuote\Helper\Data $helper,
        \Magento\Framework\Pricing\Helper\Data $priceHelper,
        \Magento\Framework\Registry $coreRegistry,
        array $data = []
    ) {
        $this->tradeQuoteFactory = $tradeQuoteFactory;
        $this->tradeQuoteCollectionFactory = $tradeQuoteCollectionFactory;
        $this->tradeQuoteItemCollectionFactory = $tradeQuoteItemCollectionFactory;
        $this->customerSession = $customerSession;
        $this->countryFactory = $countryFactory;
        $this->quoteStatus = $quoteStatus;
        $this->helper = $helper;
        $this->priceHelper = $priceHelper;
        $this->coreRegistry = $coreRegistry;
        parent::__construct($context, $data);
    }

    /**
     * @return void
     */
    public function _construct()
    {
        parent::_construct();
        $this->pageConfig->getTitle()->set(__('Quote'));
    }
    

    public function getQuote()
    {
        if (!($customerId = $this->customerSession->getCustomerId())) {
            return false;
        }
        $quote = '';
        if ($quoteId = $this->getRequest()->getParam('quote_id')) {
            $quote = $this->tradeQuoteFactory->create()->load($quoteId);
        }
        return $quote;
    }

    /**
     * @return bool|\Magento\Sales\Model\ResourceModel\Order\Collection
     */
    public function getQuoteAddress()
    {
        if (!($customerId = $this->customerSession->getCustomerId())) {
            return false;
        }
        $collection = '';
        if ($quoteId = $this->getRequest()->getParam('quote_id')) {
            $collection = $this->tradeQuoteCollectionFactory->create();
            $collection->addFieldToFilter('main_table.entity_id', ['eq' => $quoteId]);
            $collection->getSelect()->joinLeft(
                ['address' => 'trade_quote_address'],
                'address.quote_id = main_table.entity_id'
            );
            $collection->getSelect()->order('address.address_id DESC');
            $collection->getSelect()->limit(1);
        }
        return $collection;
    }

    public function getQuoteItems()
    {
        if (!($customerId = $this->customerSession->getCustomerId())) {
            return false;
        }
        $collection = '';
        if ($quoteId = $this->getRequest()->getParam('quote_id')) {
            $collection = $this->tradeQuoteItemCollectionFactory->create();
            $collection->addFieldToFilter('main_table.quote_id', ['eq' => $quoteId]);
        }
        return $collection;
    }

    public function getQuoteComment()
    {
        if (!($customerId = $this->customerSession->getCustomerId())) {
            return false;
        }
        $quote = '';
        if ($quoteId = $this->getRequest()->getParam('quote_id')) {
            $quote = $this->tradeQuoteFactory->create()->load($quoteId);
        }
        return $quote->getQuoteComment();
    }

    public function getCountryname($countryCode)
    {
        $country = $this->countryFactory->create()->loadByCode($countryCode);
        return $country->getName();
    }

    public function getQuoteId()
    {
        if ($this->coreRegistry->registry('current_quote_id')) {
            return $this->coreRegistry->registry('current_quote_id');
        }
    }

    public function formatPrice($price)
    {
        return $this->priceHelper->currency($price, true, false);
    }

    public function getQuoteStatus($status)
    {
        return $this->quoteStatus->getOptionArray()[$status];
    }
    
    /**
     * @return $this
     */
    protected function _prepareLayout()
    {
        parent::_prepareLayout();
        
        return $this;
    }
   

    /**
     * @return string
     */
    public function getBackUrl()
    {
        return $this->getUrl('trade/quote/requests/');
    }

    public function getBackTitle()
    {
        $title = __('Back');
        return $title;
    }

    /**
     * Get quote view URL.
     *
     * @param int $quoteId
     * @return string
     */
    public function getViewUrl($quoteId)
    {
        return $this->getUrl('trade/quote/viewrequest', ['quote_id' => $quoteId]);
    }
}
