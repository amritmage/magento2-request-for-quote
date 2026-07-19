<?php
namespace Razecode\SimpleQuote\Controller\Quote;

use Razecode\SimpleQuote\Model\TradeQuote;
use Razecode\SimpleQuote\Model\TradeQuoteAddress;
use Razecode\SimpleQuote\Model\Source\QuoteStatus;
use Magento\Customer\Api\Data\CustomerInterface;
use Magento\Framework\App\Request\DataPersistorInterface;
use Magento\Framework\App\ObjectManager;
use Magento\Framework\Exception\LocalizedException;
use Zend_Validate;

class SaveQuote extends \Magento\Framework\App\Action\Action
{
    const XML_PATH_MODULE_ENABLED = 'trade_quote/quote/enable';
    const XML_PATH_SEND_EMAIL_TO = 'trade_quote/quote/send_email_to';
    const XML_PATH_SEND_EMAIL_CC = 'trade_quote/quote/send_email_cc';
    const XML_PATH_ADMIN_TEMPLATE = 'trade_quote/quote/admin_email_template';
    const XML_PATH_USER_TEMPLATE = 'trade_quote/quote/user_email_template';
    const XML_PATH_EMAIL_RECIPIENT = 'trans_email/ident_general/email';
    const XML_PATH_NAME_RECIPIENT = 'trans_email/ident_general/name';

    protected $pageFactory;
    protected $tradeQuoteFactory;
    protected $tradeQuoteAddressFactory;
    protected $tradeQuoteItemFactory;
    protected $tradeQuoteCollection;
    protected $tradeQuoteAddressCollection;
    protected $tradeQuoteItemCollectionFactory;
    protected $transportBuilder;
    protected $inlineTranslation;
    protected $scopeConfig;
    protected $storeManager;
    protected $escaper;
    protected $logger;
    protected $coreRegistry;
    protected $customerSession;
    protected $customerFactory;
    protected $addressFactory;
    protected $timezone;

    /**
     * @var DataPersistorInterface
     */
    private $dataPersistor;

    public function __construct(
        \Magento\Framework\App\Action\Context $context,
        \Magento\Framework\View\Result\PageFactory $pageFactory,
        \Razecode\SimpleQuote\Model\TradeQuoteFactory $tradeQuoteFactory,
        \Razecode\SimpleQuote\Model\TradeQuoteAddressFactory $tradeQuoteAddressFactory,
        \Razecode\SimpleQuote\Model\TradeQuoteItemFactory $tradeQuoteItemFactory,
        \Razecode\SimpleQuote\Model\ResourceModel\TradeQuote\CollectionFactory $tradeQuoteCollection,
        \Razecode\SimpleQuote\Model\ResourceModel\TradeQuoteAddress\CollectionFactory $tradeQuoteAddressCollection,
        \Razecode\SimpleQuote\Model\ResourceModel\TradeQuoteItem\CollectionFactory $tradeQuoteItemCollectionFactory,
        \Magento\Framework\Mail\Template\TransportBuilder $transportBuilder,
        \Magento\Framework\Translate\Inline\StateInterface $inlineTranslation,
        \Magento\Framework\App\Config\ScopeConfigInterface $scopeConfig,
        \Magento\Store\Model\StoreManagerInterface $storeManager,
        \Magento\Framework\Escaper $escaper,
        \Psr\Log\LoggerInterface $logger,
        \Magento\Framework\Registry $coreRegistry,
        \Magento\Customer\Model\SessionFactory $customerSession,
        \Magento\Customer\Model\CustomerFactory $customerFactory,
        \Magento\Customer\Model\AddressFactory $addressFactory,
        \Magento\Customer\Api\CustomerRepositoryInterface $customerRepository,
        \Magento\Customer\Api\AddressRepositoryInterface $addressRepository,
        \Magento\Customer\Model\Address\Config $addressConfig,
        \Magento\Customer\Model\Address\Mapper $addressMapper,
        \Magento\Framework\Stdlib\DateTime\TimezoneInterface $timezone,
        \Magento\Framework\App\ResourceConnection $resourceConnection,
        DataPersistorInterface $dataPersistor
    ) {
        $this->pageFactory = $pageFactory;
        $this->tradeQuoteFactory = $tradeQuoteFactory;
        $this->tradeQuoteAddressFactory = $tradeQuoteAddressFactory;
        $this->tradeQuoteItemFactory = $tradeQuoteItemFactory;
        $this->tradeQuoteCollection = $tradeQuoteCollection;
        $this->tradeQuoteAddressCollection = $tradeQuoteAddressCollection;
        $this->tradeQuoteItemCollectionFactory = $tradeQuoteItemCollectionFactory;
        $this->transportBuilder = $transportBuilder;
        $this->inlineTranslation = $inlineTranslation;
        $this->scopeConfig = $scopeConfig;
        $this->storeManager = $storeManager;
        $this->escaper = $escaper;
        $this->logger = $logger;
        $this->coreRegistry = $coreRegistry;
        $this->customerSession = $customerSession->create();
        $this->customerFactory = $customerFactory;
        $this->addressFactory = $addressFactory;
        $this->customerRepository = $customerRepository;
        $this->addressRepository = $addressRepository;
        $this->addressConfig = $addressConfig;
        $this->addressMapper = $addressMapper;
        $this->timezone = $timezone;
        $this->resourceConnection = $resourceConnection->getConnection();
        $this->dataPersistor = $dataPersistor;
        return parent::__construct($context);
    }

    public function execute()
    {
        $params = $this->getRequest()->getPostValue();
        if (!$params) {
            $this->_redirect('trade/quote');
            return;
        }
    
        try {
            if ($params['update_quote_action'] == 'update_qty') {

                if ($params['quote']) {
                    foreach ($params['quote'] as $key => $value) {
                        $itemId = $key;
                        $qty = $value['qty'];
                        $quotePrice = $value['quote_price'];
                        $netCost = $qty*$quotePrice;
                        try {
                            /****  SAVE QUOTE ITEM DATA ****/
                            if ($qty == 0) {
                                $quoteItemModel = $this->tradeQuoteItemFactory->create();
                                $quoteItemModel->setItemId($itemId);
                                $quoteItemModel->delete();
                            } else {
                                $quoteItemModel = $this->tradeQuoteItemFactory->create();
                                $quoteItemModel->setItemId($itemId);
                                $quoteItemModel->setQtyOrdered($qty);
                                $quoteItemModel->setLinePrice($quotePrice);
                                $quoteItemModel->setNetCost($netCost);
                                $quoteItemModel->save();
                            }
                        } catch (\Exception $e) {
                            $this->dataPersistor->set('trade_quote', $this->getRequest()->getParams());
                            $this->messageManager->addErrorMessage(__('There was an error while updating quote.'));
                        }
                    }
                }

                $this->messageManager->addSuccessMessage(__('Quote has been updated successfully.'));
                $this->_redirect('trade/quote');

            } elseif ($params['update_quote_action'] == 'empty_quote') {
                if ($params['quote']) {
                    foreach ($params['quote'] as $key => $value) {
                        $itemId = $key;
                        try {
                            /****  Delete all Quotes from Quote Item table ****/
                            $quoteItemModel = $this->tradeQuoteItemFactory->create();
                            $quoteItemModel->setItemId($itemId);
                            $quoteItemModel->delete();
                        } catch (\Exception $e) {
                            $this->messageManager->addErrorMessage(__('Something went wrong please try again.'));
                        }
                    }

                    $this->messageManager->addSuccessMessage(__('Quote has been cleared successfully.'));
                    $this->_redirect('trade/quote');
                }
            } elseif ($params['update_quote_action'] == 'submit_quote') {
                
                try {
                    $quoteId = $params['quote_id'];

                    $this->getCustomerSession()->setQuoteId($quoteId);

                    $saveQuoteShippingAddress = $this->saveQuoteShippingAddress($params);

                    $saveQuoteBillingAddress = $this->saveQuoteBillingAddress($params);

                    if ($saveQuoteShippingAddress === true && $saveQuoteBillingAddress === true) {

                        $getQuoteEntityId = $this->getQuoteEntityId($quoteId);
                        $getQuoteTotalQty = $this->getQuoteTotalQty($quoteId);

                        $getQuoteComment = ($params['quote_comment']) ? $params['quote_comment'] : '';
                        $quoteComment = htmlentities($getQuoteComment);

                        $quoteModel = $this->tradeQuoteFactory->create();
                        $quoteModel->setEntityId($getQuoteEntityId);
                        $quoteModel->setTotalQty($getQuoteTotalQty);
                        $quoteModel->setStatus(QuoteStatus::STATE_OUTSTANDING);
                        $quoteModel->setConvertedAt($this->timezone->date());
                        $quoteModel->setQuoteName($params['quote_name']);
                        $quoteModel->setQuoteComment($quoteComment);
                        $quoteModel->setQuoteType(TradeQuote::TYPE_REQUEST);
                        $quoteModel->save();

                        $adminMail = $this->sendMailToAdmin($params);

                        $userMail = $this->sendMailToUser($params);

                        if ($adminMail === true && $userMail === true) {
                            $getQuoteEntityId = $this->getQuoteEntityId($quoteId);
                            $quoteModel = $this->tradeQuoteFactory->create();
                            $quoteModel->setEntityId($getQuoteEntityId);
                            $quoteModel->setEmailStatus(1);
                            $quoteModel->save();
                        }

                        $this->messageManager->addSuccessMessage(__('Quote request has been submitted successfully.'));
                        $this->_redirect('trade/quote/success/');

                    } else {
                        $this->dataPersistor->set('trade_quote', $this->getRequest()->getParams());
                        $this->messageManager->addErrorMessage(__('There was an error while saving quote address.'));
                        $this->_redirect('trade/quote/');
                    }
                    
                } catch (\Exception $e) {
                    $this->messageManager->addErrorMessage(__($e->getMessage()));
                    $this->_redirect('trade/quote');
                }
                
            }
        } catch (\Exception $e) {
            $this->messageManager->addErrorMessage(__($e->getMessage()));
            $this->_redirect('trade/quote');
        }
    }

    public function sendMailToAdmin($params)
    {
        try {
            $error = false;
            $storeScope = \Magento\Store\Model\ScopeInterface::SCOPE_STORE;

            $storeId =  $this->storeManager->getStore()->getId();

            $sender = [
                'name' => $this->scopeConfig->getValue(self::XML_PATH_NAME_RECIPIENT, $storeScope),
                'email' => $this->scopeConfig->getValue(self::XML_PATH_EMAIL_RECIPIENT, $storeScope)
            ];

            $sendEmailTo = '';
            $sendEmailCc = '';

            $sendEmailTo = $this->scopeConfig->getValue(self::XML_PATH_SEND_EMAIL_TO, $storeScope);
            $sendEmailCc = $this->scopeConfig->getValue(self::XML_PATH_SEND_EMAIL_CC, $storeScope);
            $getEmailTemplateId = $this->scopeConfig->getValue(self::XML_PATH_ADMIN_TEMPLATE, $storeScope);

            $vars = [
                'request' => $this,
                'store_id' => $this->storeManager->getStore($storeId)
            ];

            $this->transportBuilder
                    ->setTemplateIdentifier($getEmailTemplateId)
                    ->setTemplateOptions(['area' => 'frontend', 'store' => $storeId])
                    ->setTemplateVars($vars)
                    ->setFrom($sender)
                    ->addTo($this->escaper->escapeHtml($sendEmailTo));

            if (isset($sendEmailCc) && $sendEmailCc != '') {
                $this->transportBuilder
                    ->addCc($this->escaper->escapeHtml($sendEmailCc))
                ;
            }

            $transport = $this->transportBuilder->getTransport();
            $transport->sendMessage();

            return true;

        } catch (\Exception $e) {
            $this->messageManager->addError(__($e->getMessage()));
        }
    }

    public function sendMailToUser($params)
    {
        try {
            $error = false;
            $storeScope = \Magento\Store\Model\ScopeInterface::SCOPE_STORE;

            $storeId =  $this->storeManager->getStore()->getId();

            $sender = [
                'name' => $this->scopeConfig->getValue(self::XML_PATH_NAME_RECIPIENT, $storeScope),
                'email' => $this->scopeConfig->getValue(self::XML_PATH_EMAIL_RECIPIENT, $storeScope)
            ];

            $sendEmailTo = '';
            $sendEmailCc = '';

            $sendEmailTo = $this->getLoggedinCustomerEmail();
            $sendEmailCc = $this->scopeConfig->getValue(self::XML_PATH_SEND_EMAIL_CC, $storeScope);
            $getEmailTemplateId = $this->scopeConfig->getValue(self::XML_PATH_USER_TEMPLATE, $storeScope);

            $vars = [
                'request' => $this,
                'store_id' => $this->storeManager->getStore($storeId)
            ];

            $this->transportBuilder
                    ->setTemplateIdentifier($getEmailTemplateId)
                    ->setTemplateOptions(['area' => 'frontend', 'store' => $storeId])
                    ->setTemplateVars($vars)
                    ->setFrom($sender)
                    ->addTo($this->escaper->escapeHtml($sendEmailTo))
            ;

            if (isset($sendEmailCc) && $sendEmailCc != '') {
                $this->transportBuilder
                    ->addCc($this->escaper->escapeHtml($sendEmailCc))
                ;
            }

            $transport = $this->transportBuilder->getTransport();
            $transport->sendMessage();

            return true;

        } catch (\Exception $e) {
            $this->messageManager->addError(__($e->getMessage()));
        }
    }

    public function saveQuoteShippingAddress($params)
    {
        try {
            /****  SAVE QUOTE ADDRESS DATA ****/
            $quoteAddressModel = $this->tradeQuoteAddressFactory->create();

            $quoteId = $params['quote_id'];
            $quoteAddressID = '';

            if ($params['address_id'] != 'new') {
                $addressDefaultShipping = $this->getDefaultShippingAddress($this->getLoggedinCustomerId());
                $street = $addressDefaultShipping->getStreet();
                $quoteAddressModel->setQuoteId($quoteId);
                $quoteAddressModel->setEmail($this->getCustomerData()->getEmail());
                $quoteAddressModel->setFirstname($addressDefaultShipping->getFirstname());
                $quoteAddressModel->setLastname($addressDefaultShipping->getLastname());
                $quoteAddressModel->setStreet($street[0]);
                if (count($street) > 1) {
                    $quoteAddressModel->setStreet1($street[1]);
                }
                $quoteAddressModel->setCity($addressDefaultShipping->getCity());
                $quoteAddressModel->setPostcode($addressDefaultShipping->getPostcode());
                $quoteAddressModel->setTelephone($addressDefaultShipping->getTelephone());
                $quoteAddressModel->setCountryId($addressDefaultShipping->getCountryId());
                $quoteAddressModel->setCompany($addressDefaultShipping->getCompany());
                $quoteAddressModel->setAddressType(TradeQuoteAddress::TYPE_SHIPPING);
                $quoteAddressModel->setCreatedAt($this->timezone->date());
                $quoteAddressModel->save();
                $quoteAddressID = $quoteAddressModel->getId();
            } elseif ($params['address_id'] == 'new') {
                $quoteAddressModel->setQuoteId($quoteId);
                $quoteAddressModel->setEmail($this->getCustomerData()->getEmail());
                $quoteAddressModel->setFirstname($params['forename']);
                $quoteAddressModel->setLastname($params['surname']);
                $quoteAddressModel->setStreet($params['address_line_1']);
                $quoteAddressModel->setStreet1($params['address_line_2']);
                $quoteAddressModel->setCity($params['city']);
                $quoteAddressModel->setPostcode($params['postcode']);
                $quoteAddressModel->setTelephone($params['telephone']);
                $quoteAddressModel->setCountryId($params['country_id']);
                $quoteAddressModel->setCompany($params['company']);
                $quoteAddressModel->setAddressType(TradeQuoteAddress::TYPE_SHIPPING);
                $quoteAddressModel->setCreatedAt($this->timezone->date());
                $quoteAddressModel->save();
                $quoteAddressID = $quoteAddressModel->getId();
            }

            if ($quoteAddressID) {
                return true;
            } else {
                return false;
            }
        } catch (\Exception $e) {
            return false;
        }
    }

    public function saveQuoteBillingAddress($params)
    {
        try {
            /****  SAVE QUOTE ADDRESS DATA ****/
            $quoteAddressModel = $this->tradeQuoteAddressFactory->create();

            $quoteId = $params['quote_id'];
            $quoteAddressID = '';

            if ($params['address_id'] != 'new') {
                $addressDefaultBilling = $this->getDefaultShippingAddress($this->getLoggedinCustomerId());
                $street = $addressDefaultBilling->getStreet();
                $quoteAddressModel->setQuoteId($quoteId);
                $quoteAddressModel->setEmail($this->getCustomerData()->getEmail());
                $quoteAddressModel->setFirstname($addressDefaultBilling->getFirstname());
                $quoteAddressModel->setLastname($addressDefaultBilling->getLastname());
                $quoteAddressModel->setStreet($street[0]);
                if (count($street) > 1) {
                    $quoteAddressModel->setStreet1($street[1]);
                }
                $quoteAddressModel->setCity($addressDefaultBilling->getCity());
                $quoteAddressModel->setPostcode($addressDefaultBilling->getPostcode());
                $quoteAddressModel->setTelephone($addressDefaultBilling->getTelephone());
                $quoteAddressModel->setCountryId($addressDefaultBilling->getCountryId());
                $quoteAddressModel->setCompany($addressDefaultBilling->getCompany());
                $quoteAddressModel->setAddressType(TradeQuoteAddress::TYPE_BILLING);
                $quoteAddressModel->setCreatedAt($this->timezone->date());
                $quoteAddressModel->save();
                $quoteAddressID = $quoteAddressModel->getId();
            } elseif ($params['address_id'] == 'new') {
                $quoteAddressModel->setQuoteId($quoteId);
                $quoteAddressModel->setEmail($this->getCustomerData()->getEmail());
                $quoteAddressModel->setFirstname($params['forename']);
                $quoteAddressModel->setLastname($params['surname']);
                $quoteAddressModel->setStreet($params['address_line_1']);
                $quoteAddressModel->setStreet1($params['address_line_2']);
                $quoteAddressModel->setCity($params['city']);
                $quoteAddressModel->setPostcode($params['postcode']);
                $quoteAddressModel->setTelephone($params['telephone']);
                $quoteAddressModel->setCountryId($params['country_id']);
                $quoteAddressModel->setCompany($params['company']);
                $quoteAddressModel->setAddressType(TradeQuoteAddress::TYPE_BILLING);
                $quoteAddressModel->setCreatedAt($this->timezone->date());
                $quoteAddressModel->save();
                $quoteAddressID = $quoteAddressModel->getId();
            }

            if ($quoteAddressID) {
                return true;
            } else {
                return false;
            }
        } catch (\Exception $e) {
            return false;
        }
    }

    public function getQuoteTotalQty($quoteId)
    {
        $collection = $this->tradeQuoteItemCollectionFactory->create();
        $collection->addFieldToFilter('main_table.quote_id', ['eq' => $quoteId]);
        $collection->getSelect()->columns(['total' => new \Zend_Db_Expr('SUM(qty_ordered)')])->group('quote_id');

        if ($collection->getSize() > 0) {
            foreach ($collection as $value) {
                return $value->getTotal();
            }
        } else {
            return false;
        }
    }

    public function getAddressIdByQuote($quoteId)
    {
        $collection = $this->tradeQuoteAddressCollection->create();
        $collection->addFieldToFilter('main_table.quote_id', ['eq' => $quoteId]);

        if ($collection->getSize() > 0) {
            foreach ($collection as $value) {
                return $value->getAddressId();
            }
        } else {
            return false;
        }
    }

    public function getLoggedinCustomerId()
    {
        if ($this->customerSession->isLoggedIn()) {
            return $this->customerSession->getId();
        }
        return false;
    }

    public function getLoggedinCustomerEmail()
    {
        if ($this->customerSession->isLoggedIn()) {
            return $this->customerSession->getCustomerData()->getEmail();
        }
        return false;
    }

    public function getQuoteEntityId($quoteId)
    {
        $collection = $this->tradeQuoteCollection->create();
        $collection->addFieldToFilter('main_table.entity_id', ['eq' => $quoteId])
            ->addFieldToFilter('main_table.status', ['eq' => '0']);

        if ($collection->getSize() > 0) {
            foreach ($collection as $value) {
                return $value->getEntityId();
            }
        } else {
            return false;
        }
    }
    
    public function getCustomerSession()
    {
        return $this->customerSession;
    }

    public function getCustomerData()
    {
        if ($this->customerSession->isLoggedIn()) {
            return $this->customerSession->getCustomerData();
        }
        return false;
    }

    public function getCustomer()
    {
        if ($this->customerSession->isLoggedIn()) {
            return $this->customerFactory->create()->load($this->getLoggedinCustomerId());
        }
        return false;
    }

    public function getCustomerAddress()
    {
        if ($this->customerSession->isLoggedIn()) {
            $customer = $this->customerFactory->create()->load($this->getLoggedinCustomerId());
            $shippingAddressId = $customer->getDefaultShipping();
            if (!$shippingAddressId) {
                return false;
            }
            return $this->addressFactory->create()->load($shippingAddressId);
        }
        return false;
    }

    public function getDefaultBillingAddress($customerId)
    {
        $customer = $this->customerRepository->getById($customerId);
        return $this->getAddressById($customer, $customer->getDefaultBilling());
    }

    /**
     * {@inheritdoc}
     */
    public function getDefaultShippingAddress($customerId)
    {
        $customer = $this->customerRepository->getById($customerId);
        return $this->getAddressById($customer, $customer->getDefaultShipping());
    }

    /**
     * Get address by id
     *
     * @param CustomerInterface $customer
     * @param int $addressId
     * @return AddressInterface|null
     */
    protected function getAddressById(CustomerInterface $customer, $addressId)
    {
        foreach ($customer->getAddresses() as $address) {
            if ($address->getId() == $addressId) {
                return $address;
            }
        }
        return null;
    }

}
