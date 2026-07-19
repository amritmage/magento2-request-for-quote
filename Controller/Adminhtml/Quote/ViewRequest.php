<?php

namespace Razecode\SimpleQuote\Controller\Adminhtml\Quote;

use Magento\Backend\App\Action;

class ViewRequest extends \Razecode\SimpleQuote\Controller\Adminhtml\Quote
{
    /**
     * View quote detail
     *
     * @return \Magento\Backend\Model\View\Result\Page|\Magento\Backend\Model\View\Result\Redirect
     */
    public function execute()
    {
        $quote = $this->_initQuote();
        $resultRedirect = $this->resultRedirectFactory->create();
        if ($quote) {
            try {
                $resultPage = $this->_initAction();
                $resultPage->getConfig()->getTitle()->prepend(__('Quotes'));
                
            } catch (\Exception $e) {
                $this->logger->critical($e);
                $this->messageManager->addErrorMessage(__('Exception occurred during trade quote load'));
                $resultRedirect->setPath('trade/quote/index');
                return $resultRedirect;
            }
            $resultPage->getConfig()->getTitle()->prepend(sprintf("Quote Request #%s", $quote->getEntityId()));
            return $resultPage;
        }
        $resultRedirect->setPath('trade/*/');
        return $resultRedirect;
    }

    protected function _isAllowed()
    {
        return $this->_authorization->isAllowed('Razecode_SimpleQuote::trade_quote_requests');
    }
}
