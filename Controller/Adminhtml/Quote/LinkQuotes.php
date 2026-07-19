<?php

namespace Razecode\SimpleQuote\Controller\Adminhtml\Quote;

use Magento\Backend\App\Action\Context;
use Magento\Backend\Model\View\Result\ForwardFactory;
use Magento\Customer\Model\AddressFactory;
use Magento\Customer\Model\CustomerFactory;
use Magento\Customer\Model\Metadata\FormFactory;
use Magento\Framework\Api\ExtensibleDataObjectConverter;
use Magento\Framework\App\Response\Http\FileFactory;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Math\Random;
use Magento\Framework\Reflection\DataObjectProcessor;
use Magento\Framework\Registry;
use Magento\Framework\View\Result\LayoutFactory;
use Magento\Framework\View\Result\PageFactory;
use Magento\Integration\Api\CustomerTokenServiceInterface;
use Magento\Customer\Api\AccountManagementInterface;
use Magento\Customer\Api\AddressRepositoryInterface;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Api\Data\AddressInterfaceFactory;
use Magento\Customer\Api\Data\CustomerInterfaceFactory;
use Magento\Customer\Model\Address\Mapper;
use Magento\Framework\DataObjectFactory;
use Magento\Framework\Api\DataObjectHelper;
use Magento\Newsletter\Model\SubscriberFactory;
use Razecode\SimpleQuote\Model\TradeQuoteFactory;

class LinkQuotes extends \Magento\Customer\Controller\Adminhtml\Index
{
    /**
     * LinkQuotes constructor.
     * @param Context $context
     * @param Registry $coreRegistry
     * @param FileFactory $fileFactory
     * @param CustomerFactory $customerFactory
     * @param AddressFactory $addressFactory
     * @param FormFactory $formFactory
     * @param SubscriberFactory $subscriberFactory
     * @param \Magento\Customer\Helper\View $viewHelper
     * @param Random $random
     * @param CustomerRepositoryInterface $customerRepository
     * @param ExtensibleDataObjectConverter $extensibleDataObjectConverter
     * @param Mapper $addressMapper
     * @param AccountManagementInterface $customerAccountManagement
     * @param AddressRepositoryInterface $addressRepository
     * @param CustomerInterfaceFactory $customerDataFactory
     * @param AddressInterfaceFactory $addressDataFactory
     * @param \Magento\Customer\Model\Customer\Mapper $customerMapper
     * @param DataObjectProcessor $dataObjectProcessor
     * @param DataObjectHelper $dataObjectHelper
     * @param DataObjectFactory $objectFactory
     * @param \Magento\Framework\View\LayoutFactory $layoutFactory
     * @param LayoutFactory $resultLayoutFactory
     * @param PageFactory $resultPageFactory
     * @param ForwardFactory $resultForwardFactory
     * @param JsonFactory $resultJsonFactory
     * @param TradeQuoteFactory $tradeQuoteFactory
     * @param \Razecode\SimpleQuote\Model\ResourceModel\TradeQuote\CollectionFactory $tradeQuoteCollection
     */
    public function __construct(
        Context $context,
        Registry $coreRegistry,
        FileFactory $fileFactory,
        CustomerFactory $customerFactory,
        AddressFactory $addressFactory,
        FormFactory $formFactory,
        SubscriberFactory $subscriberFactory,
        \Magento\Customer\Helper\View $viewHelper,
        Random $random,
        CustomerRepositoryInterface $customerRepository,
        ExtensibleDataObjectConverter $extensibleDataObjectConverter,
        Mapper $addressMapper,
        AccountManagementInterface $customerAccountManagement,
        AddressRepositoryInterface $addressRepository,
        CustomerInterfaceFactory $customerDataFactory,
        AddressInterfaceFactory $addressDataFactory,
        \Magento\Customer\Model\Customer\Mapper $customerMapper,
        DataObjectProcessor $dataObjectProcessor,
        DataObjectHelper $dataObjectHelper,
        DataObjectFactory $objectFactory,
        \Magento\Framework\View\LayoutFactory $layoutFactory,
        LayoutFactory $resultLayoutFactory,
        PageFactory $resultPageFactory,
        ForwardFactory $resultForwardFactory,
        JsonFactory $resultJsonFactory,
        TradeQuoteFactory $tradeQuoteFactory,
        \Razecode\SimpleQuote\Model\ResourceModel\TradeQuote\CollectionFactory $tradeQuoteCollection
    ) {
        $this->tradeQuoteFactory = $tradeQuoteFactory;
        $this->tradeQuoteCollection = $tradeQuoteCollection;
        parent::__construct(
            $context,
            $coreRegistry,
            $fileFactory,
            $customerFactory,
            $addressFactory,
            $formFactory,
            $subscriberFactory,
            $viewHelper,
            $random,
            $customerRepository,
            $extensibleDataObjectConverter,
            $addressMapper,
            $customerAccountManagement,
            $addressRepository,
            $customerDataFactory,
            $addressDataFactory,
            $customerMapper,
            $dataObjectProcessor,
            $dataObjectHelper,
            $objectFactory,
            $layoutFactory,
            $resultLayoutFactory,
            $resultPageFactory,
            $resultForwardFactory,
            $resultJsonFactory
        );
    }


    /**
     * @return \Magento\Framework\App\ResponseInterface|\Magento\Framework\Controller\Result\Redirect|\Magento\Framework\Controller\ResultInterface
     */
    public function execute()
    {
        $resultRedirect = $this->resultRedirectFactory->create();
        if ($customerId = $this->getRequest()->getParam('customer_id')) {
            try {
                $linkedQuotes = $this->linkCustomerToQuotes($customerId);

                if ($linkedQuotes === true) {
                    $this->messageManager->addSuccessMessage(__('You have successfully linked Quotes related to this Customer.'));
                }
                
                $resultRedirect->setPath('customer/index/edit', ['id' => $customerId, '_current' => true]);
            } catch (\Exception $e) {
                $this->messageManager->addErrorMessage($e->getMessage());
                $resultRedirect->setPath('customer/index/edit', ['id' => $customerId, '_current' => true]);
            }
        } else {
            $this->messageManager->addErrorMessage(__('We can\'t find a customer.'));
            $resultRedirect->setPath('customer/index/index');
        }
        return $resultRedirect;
    }

    /**
     * @param $customerId
     * @return bool
     */
    private function linkCustomerToQuotes($customerId)
    {
        if ($this->getAccountNumberUsingId($customerId)) {

            $quoteCollection = $this->getQuotesUsingAccountNumber($this->getAccountNumberUsingId($customerId));
            
            if ($quoteCollection->getSize() > 0) {
                foreach ($quoteCollection as $quote) {
                    $quote->setCustomerId($customerId);
                    $quote->save();
                }
                return true;
            }
        }
    }

    /**
     * @param $customerId
     * @return \Magento\Framework\Api\AttributeInterface|null
     * @throws \Magento\Framework\Exception\LocalizedException
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     */
    public function getAccountNumberUsingId($customerId)
    {
        $customer = $this->_customerRepository->getById($customerId);
        $accountNumber = $customer->getCustomAttribute('account_number');
        return $accountNumber ? $accountNumber->getValue() : null;
    }

    public function getQuotesUsingAccountNumber($accountNumber)
    {
        $collection = $this->tradeQuoteCollection->create();
        $collection->addFieldToFilter('main_table.customer_number', ['eq' => $accountNumber]);
        $collection->addFieldToSelect('entity_id');
        return $collection;
    }

    protected function _isAllowed()
    {
        return $this->_authorization->isAllowed('Razecode_SimpleQuote::trade_quotes');
    }
}
