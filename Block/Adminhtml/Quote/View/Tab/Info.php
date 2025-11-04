<?php
/**
 * Copyright © Magento, Inc. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Razecode\SimpleQuote\Block\Adminhtml\Quote\View\Tab;

/**
 * Order information tab
 *
 * @api
 * @author      Magento Core Team <core@magentocommerce.com>
 * @since 100.0.2
 */
class Info extends \Magento\Backend\Block\Widget\Grid\Extended implements
    \Magento\Backend\Block\Widget\Tab\TabInterface
{

    protected $tradeQuoteItemCollectionFactory;
    protected $tradeQuoteAddressCollectionFactory;
    /**
     * @var \Magento\Directory\Api\CountryInformationAcquirerInterface
     */
    private $countryInformationAcquirer;

    public function __construct(
        \Magento\Backend\Block\Template\Context $context,
        \Magento\Backend\Helper\Data $backendHelper,
        \Magento\Review\Helper\Action\Pager $reviewActionPager,
        \Magento\Framework\Registry $coreRegistry,
        \Magento\Framework\Pricing\Helper\Data $priceHelper,
        \Razecode\SimpleQuote\Model\Source\QuoteStatus $quoteStatus,
        \Magento\Customer\Model\Customer $customer,
        \Razecode\SimpleQuote\Model\ResourceModel\TradeQuoteItem\CollectionFactory $tradeQuoteItemCollectionFactory,
        \Razecode\SimpleQuote\Model\ResourceModel\TradeQuoteAddress\CollectionFactory $tradeQuoteAddressCollectionFactory,
        \Magento\Framework\Stdlib\DateTime\TimezoneInterface $timezoneInterface,
        \Magento\Directory\Api\CountryInformationAcquirerInterface $countryInformationAcquirer
    ) {
        $this->_coreRegistry = $coreRegistry;
        $this->priceHelper = $priceHelper;
        $this->quoteStatus = $quoteStatus;
        $this->customer = $customer;
        $this->tradeQuoteItemCollectionFactory = $tradeQuoteItemCollectionFactory;
        $this->tradeQuoteAddressCollectionFactory = $tradeQuoteAddressCollectionFactory;
        $this->timezoneInterface = $timezoneInterface;
        $this->backendHelper = $backendHelper;
        parent::__construct($context, $backendHelper);
        $this->countryInformationAcquirer = $countryInformationAcquirer;
    }

    protected function _construct()
    {
        parent::_construct();
        $this->setId('quote_section');
        $this->setUseAjax(true);
    }

    /**
     * Retrieve order model instance
     *
     * @return \Magento\Sales\Model\Order
     */
    public function getQuote()
    {
        return $this->_coreRegistry->registry('current_quote');
    }

    /**
     * Retrieve source model instance
     *
     * @return \Magento\Sales\Model\Order
     */
    public function getSource()
    {
        return $this->getQuote();
    }


    /**
     * Get order info data
     *
     * @return array
     */
    public function getOrderInfoData()
    {
        return ['no_use_order_link' => true];
    }

    /**
     * Get items html
     *
     * @return string
     */
    public function getQuoteItems($quoteId)
    {
        $quoteItems = '';
        $quoteItems = $this->tradeQuoteItemCollectionFactory->create();
        $quoteItems->addFieldToFilter('main_table.quote_id', ['eq' => $quoteId]);
        return $quoteItems;
    }

    public function getQuoteBillingAddress($quoteId)
    {
        $quoteBillAddress = $this->tradeQuoteAddressCollectionFactory->create();
        $quoteBillAddress->addFieldToFilter('main_table.quote_id', ['eq' => $quoteId]);
        $quoteBillAddress->addFieldToFilter('main_table.address_type', ['eq' => 'billing']);
        $quoteBillAddress->setPageSize(1);
        return $quoteBillAddress;
    }

    public function getQuoteShippingAddress($quoteId)
    {
        $quoteShipAddress = $this->tradeQuoteAddressCollectionFactory->create();
        $quoteShipAddress->addFieldToFilter('main_table.quote_id', ['eq' => $quoteId]);
        $quoteShipAddress->addFieldToFilter('main_table.address_type', ['eq' => 'shipping']);
        $quoteShipAddress->setPageSize(1);
        return $quoteShipAddress;
    }

    public function formatPrice($price)
    {
        return $this->priceHelper->currency($price, true, false);
    }

    public function getQuoteStatus($status)
    {
        return $this->quoteStatus->getOptionArray()[$status];
    }

    public function getCustomerName($customerId)
    {
        $customer = $this->customer->load($customerId);
        return $customer->getFirstname() . ' ' . $customer->getLastname();
    }

    public function getCustomerLink($customerId)
    {
        return $this->backendHelper->getUrl('customer/index/edit', ['id' => $customerId]);
    }

    /**
     * @param $countryCode
     * @return string
     */
    public function getCountryNameByCode($countryCode)
    {
        try {
            $countryInfo = $this->countryInformationAcquirer->getCountryInfo($countryCode);
            return $countryInfo->getFullNameLocale();
        } catch (\Exception $e) {
            return $countryCode;
        }
    }

    /**
     * View URL getter
     *
     * @param int $orderId
     * @return string
     */
    public function getViewUrl($quoteId)
    {
        return $this->getUrl('trade/*/*', ['id' => $quoteId]);
    }

    /**
     * ######################## TAB settings #################################
     */

    /**
     * {@inheritdoc}
     */
    public function getTabLabel()
    {
        return __('Information');
    }

    /**
     * {@inheritdoc}
     */
    public function getTabTitle()
    {
        return __('Quote Information');
    }

    /**
     * {@inheritdoc}
     */
    public function canShowTab()
    {
        return true;
    }

    /**
     * {@inheritdoc}
     */
    public function isHidden()
    {
        return false;
    }
}
