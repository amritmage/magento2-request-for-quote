<?php
/**
 * Copyright © 2016 Magento. All rights reserved.
 * See COPYING.txt for license details.
 */
namespace Razecode\SimpleQuote\Block\Trade\Quote;

use Razecode\SimpleQuote\Model\TradeQuote;

/**
 * Quote history block
 */
class Requests extends \Magento\Framework\View\Element\Template
{
    /**
     * @var \Magento\Sales\Model\ResourceModel\Order\CollectionFactory
     */
    protected $tradequoteCollectionFactory;

    /**
     * @var \Magento\Customer\Model\Session
     */
    protected $_customerSession;

    /** @var \Magento\Sales\Model\ResourceModel\Order\Collection */
    protected $tradeQuotes;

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
        \Razecode\SimpleQuote\Model\ResourceModel\TradeQuote\CollectionFactory $tradequoteCollectionFactory,
        \Magento\Customer\Model\Session $customerSession,
        \Razecode\SimpleQuote\Model\Source\QuoteStatus $quoteStatus,
        \Razecode\SimpleQuote\Helper\Data $helper,
        \Magento\Store\Model\StoreManagerInterface $storeManager,
        \Magento\Framework\Pricing\Helper\Data $priceHelper,
        \Magento\Customer\Model\Customer $customer,
        array $data = []
    ) {
        $this->tradequoteCollectionFactory = $tradequoteCollectionFactory;
        $this->_customerSession = $customerSession;
        $this->quoteStatus = $quoteStatus;
        $this->helper = $helper;
        $this->storeManager = $storeManager;
        $this->priceHelper = $priceHelper;
        $this->customer = $customer;
        parent::__construct($context, $data);
    }

    /**
     * @return void
     */
    public function _construct()
    {
        parent::_construct();
        $this->pageConfig->getTitle()->set(__('My Quotes'));
    }
    

    /**
     * @return bool|\Magento\Sales\Model\ResourceModel\Order\Collection
     */
    public function getQuotes()
    {
        if (!($customerId = $this->_customerSession->getCustomerId())) {
            return false;
        }
        if (!$this->tradeQuotes) {
            $this->tradeQuotes = $this->tradequoteCollectionFactory->create()
            ->addFieldToFilter(
                'customer_id',
                $customerId
            )->addFieldToFilter(
                'quote_type',
                TradeQuote::TYPE_REQUEST
            )->addFieldToFilter(
                'status',
                ['nin' => \Razecode\SimpleQuote\Model\TradeQuote::STATUS]
            )->setOrder(
                'entity_id',
                'desc'
            );
        }
        return $this->tradeQuotes;
    }

    public function getStatusLabel($statusId)
    {
        $label = $this->quoteStatus->getOptions()[$statusId];
        return $label['label'];
    }

    public function formatPrice($price)
    {
        return $this->priceHelper->currency($price, true, false);
    }

    public function getCustomerName($customerId)
    {
        $customer = $this->customer->load($customerId);
        return $customer->getFirstname(). ' ' .  $customer->getLastname();
    }
    
    /**
     * @return $this
     */
    protected function _prepareLayout()
    {
        parent::_prepareLayout();
        if ($this->getQuotes()) {
            $pager = $this->getLayout()->createBlock(
                'Magento\Theme\Block\Html\Pager',
                'tradequotes.pager'
            )->setCollection(
                $this->getQuotes()
            );
            $this->setChild('pager', $pager);
            $this->getQuotes()->load();
        }
        return $this;
    }

    /**
     * @return string
     */
    public function getPagerHtml()
    {
        return $this->getChildHtml('pager');
    }

    /**
     * @return string
     */
    public function getBackUrl()
    {
        return $this->getUrl('customer/account/');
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
