<?php

namespace Razecode\SimpleQuote\Block\Adminhtml\Quote;

use Razecode\SimpleQuote\Model\TradeQuote;

class AbstractQuote extends \Magento\Backend\Block\Widget
{
   
    public function __construct(
        \Magento\Backend\Block\Template\Context $context,
        \Magento\Framework\Registry $registry,
        \Magento\Sales\Helper\Admin $adminHelper,
        array $data = []
    ) {
        $this->_adminHelper = $adminHelper;
        $this->_coreRegistry = $registry;
        parent::__construct($context, $data);
    }

    /**
     * Retrieve available order
     *
     * @return Order
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function getQuote()
    {
        
        if ($this->_coreRegistry->registry('current_quote')) {
            return $this->_coreRegistry->registry('current_quote');
        }
        
        throw new \Magento\Framework\Exception\LocalizedException(__('We can\'t get the quote instance right now.'));
    }
}
