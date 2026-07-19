<?php
/**
 *
 * Copyright © 2016 Magento. All rights reserved.
 * See COPYING.txt for license details.
 */
namespace Razecode\SimpleQuote\Controller\Quote;

use Magento\Framework\Api\DataObjectHelper;
use Magento\Customer\Model\Session;
use Magento\Framework\View\Result\PageFactory;
use Magento\Framework\App\Action\Context;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Exception\InputException;

class ViewRequest extends \Magento\Customer\Controller\AbstractAccount
{
    /** @var DataObjectHelper */
    protected $dataObjectHelper;

    /**
     * @var Session
     */
    protected $session;

    /**
     * @var PageFactory
     */
    protected $resultPageFactory;

    /**
     * @param Context $context
     * @param Session $customerSession
     * @param PageFactory $resultPageFactory
     * @param CustomerRepositoryInterface $customerRepository
     * @param DataObjectHelper $dataObjectHelper
     */
    public function __construct(
        Context $context,
        Session $customerSession,
        PageFactory $resultPageFactory,
        DataObjectHelper $dataObjectHelper,
        \Razecode\SimpleQuote\Model\TradeQuoteFactory $tradeQuoteFactory,
        \Razecode\SimpleQuote\Model\ResourceModel\TradeQuote\CollectionFactory $tradeQuoteCollectionFactory,
        \Magento\Customer\Model\SessionFactory $sessionFactory,
        \Magento\Framework\Registry $coreRegistry
    ) {
        $this->session = $customerSession;
        $this->resultPageFactory = $resultPageFactory;
        $this->dataObjectHelper = $dataObjectHelper;
        $this->tradeQuoteFactory = $tradeQuoteFactory;
        $this->tradeQuoteCollectionFactory = $tradeQuoteCollectionFactory;
        $this->customerSession = $sessionFactory->create();
        $this->coreRegistry = $coreRegistry;
        parent::__construct($context);
    }

    /**
     * Forgot customer account information page
     *
     * @return \Magento\Framework\View\Result\Page
     */
    public function execute()
    {
        $quoteId = (int)$this->getRequest()->getParam('quote_id');

        try {
            $quote = $this->tradeQuoteFactory->create()->load($quoteId);
            
            if (!$quote->getId()) {
                $this->messageManager->addErrorMessage(__('This quote no longer exists.'));
                $this->_redirect('trade/quote/requests/');
                return;
            }

            if ((int)$quote->getCustomerId() !== (int)$this->getLoggedinCustomerId()) {
                $this->messageManager->addErrorMessage(__('Please select appropriate quote.'));
                $this->_redirect('trade/quote/requests/');
                return false;
            }
        } catch (NoSuchEntityException $e) {
            $this->messageManager->addErrorMessage(__('This quote no longer exists.'));
            return false;
        } catch (InputException $e) {
            $this->messageManager->addErrorMessage(__('This quote no longer exists.'));
            return false;
        }

        $this->coreRegistry->register('current_quote_id', $quoteId);

        /** @var \Magento\Framework\View\Result\Page $resultPage */
        $resultPage = $this->resultPageFactory->create();

        $resultPage->getConfig()->getTitle()->set(__('Quote Request #%1', $quoteId));
        return $resultPage;
    }

    public function getLoggedinCustomerId()
    {
        if ($this->customerSession->isLoggedIn()) {
            return $this->customerSession->getId();
        }
        return false;
    }
}
