<?php

namespace Razecode\SimpleQuote\Block\Adminhtml\Customer\Edit\Tab;

use Magento\Customer\Controller\RegistryConstants;
use Magento\Ui\Component\Layout\Tabs\TabInterface;
 
class Quote extends \Magento\Framework\View\Element\Template implements TabInterface
{
    protected $_coreRegistry;
    protected $tradequoteCollectionFactory;
 
    public function __construct(
        \Magento\Backend\Block\Template\Context $context,
        \Magento\Framework\Registry $registry,
        \Razecode\SimpleQuote\Model\ResourceModel\TradeQuote\CollectionFactory $tradequoteCollectionFactory,
        array $data = []
    ) {
        $this->_coreRegistry = $registry;
        $this->tradequoteCollectionFactory = $tradequoteCollectionFactory;
        parent::__construct($context, $data);
    }
 
    public function getCustomerId()
    {
        return $this->_coreRegistry->registry(RegistryConstants::CURRENT_CUSTOMER_ID);
    }

    public function getQuotes()
    {
        if (!$this->getCustomerId()) {
            return false;
        }
        
        $tradeQuotes = $this->tradequoteCollectionFactory->create()
        ->addFieldToFilter(
            'customer_id',
            $this->getCustomerId()
        );
        
        return $tradeQuotes;
    }

    public function getTabLabel()
    {
        return __('Quotes');
    }

    public function getTabTitle()
    {
        return __('Quotes');
    }

    public function canShowTab()
    {
        if ($this->getCustomerId() && $this->getQuotes()->getSize() > 0) {
            return true;
        }
        return false;
    }
 
    public function isHidden()
    {
        if ($this->getCustomerId() && $this->getQuotes()->getSize() > 0) {
            return false;
        }
        return true;
    }

    public function getTabClass()
    {
        return '';
    }

    public function getTabUrl()
    {
        return $this->getUrl('trade/customer/quote', ['_current' => true]);
    }

    public function isAjaxLoaded()
    {
        return true;
    }
}
