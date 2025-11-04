<?php

namespace Razecode\SimpleQuote\Block\Adminhtml\Quote;

use Magento\Framework\View\Element\UiComponent\Control\ButtonProviderInterface;
use Magento\Customer\Controller\RegistryConstants;

class LinkQuotes implements ButtonProviderInterface
{
    public function __construct(
        \Magento\Framework\Registry $registry,
        \Magento\Backend\Helper\Data $backendHelper
    ) {
        $this->_coreRegistry = $registry;
        $this->backendHelper = $backendHelper;
    }

    /**
     * @return array
     */
    public function getButtonData()
    {
        $customerId = $this->getCustomerId();
        $data = [];
        
        if ($customerId) {
            $url = $this->backendHelper->getUrl('trade/quote/linkquotes', ['customer_id' => $customerId]);

            $data = [
                'label' => __('Link'),
                'on_click' => "confirm('Are you sure?')?location.href='" . $url . "':false",
                'class' => 'add',
                'sort_order' => 40,
                'title' => __('Link Quotes/Invoices')
            ];
        }

        return $data;
    }

    /**
     * Return the customer Id.
     *
     * @return int|null
     */
    public function getCustomerId()
    {
        $customerId = $this->_coreRegistry->registry(RegistryConstants::CURRENT_CUSTOMER_ID);
        return $customerId;
    }
}
