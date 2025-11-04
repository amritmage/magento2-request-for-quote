<?php

namespace Razecode\SimpleQuote\Controller\Adminhtml\Customer;

class Quote extends \Magento\Customer\Controller\Adminhtml\Index
{
   
    public function execute()
    {
       
        $this->initCurrentCustomer();
        $resultLayout = $this->resultLayoutFactory->create();
        return $resultLayout;
    }
}
