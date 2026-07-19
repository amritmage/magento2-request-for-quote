<?php
namespace Razecode\SimpleQuote\Controller\Quote;

use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultFactory;
use Razecode\SimpleQuote\Model\Source\QuoteStatus;
use Razecode\SimpleQuote\Model\TradeQuote;

class AddToQuote extends \Magento\Customer\Controller\AbstractAccount implements HttpPostActionInterface
{
    const XML_PATH_MODULE_ENABLED = 'trade_quote/quote/enable';
    const XML_PATH_SEND_EMAIL_TO = 'trade_quote/quote/send_email_to';
    const XML_PATH_SEND_EMAIL_CC = 'trade_quote/quote/send_email_cc';
    const XML_PATH_EMAIL_RECIPIENT = 'trans_email/ident_general/email';
    const XML_PATH_NAME_RECIPIENT = 'trans_email/ident_general/name';

    protected $pageFactory;
    protected $tradeQuoteFactory;
    protected $tradeQuoteAddressFactory;
    protected $tradeQuoteItemFactory;
    protected $tradeQuoteCollection;
    protected $tradeQuoteAddressCollection;
    protected $tradeQuoteItemCollection;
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
    protected $productRepository;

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
        \Razecode\SimpleQuote\Model\ResourceModel\TradeQuoteItem\CollectionFactory $tradeQuoteItemCollection,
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
        \Magento\Framework\Stdlib\DateTime\TimezoneInterface $timezone,
        \Magento\Catalog\Model\ProductRepository $productRepository,
        \Magento\Framework\Json\Helper\Data $jsonHelper,
        \Magento\ConfigurableProduct\Model\Product\Type\Configurable $configurableproduct
    ) {
        $this->pageFactory = $pageFactory;
        $this->tradeQuoteFactory = $tradeQuoteFactory;
        $this->tradeQuoteAddressFactory = $tradeQuoteAddressFactory;
        $this->tradeQuoteItemFactory = $tradeQuoteItemFactory;
        $this->tradeQuoteCollection = $tradeQuoteCollection;
        $this->tradeQuoteAddressCollection = $tradeQuoteAddressCollection;
        $this->tradeQuoteItemCollection = $tradeQuoteItemCollection;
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
        $this->timezone = $timezone;
        $this->productRepository = $productRepository;
        $this->jsonHelper = $jsonHelper;
        $this->configurableproduct = $configurableproduct;
        return parent::__construct($context);
    }

    public function execute()
    {
        $params = $this->getRequest()->getParams();
        if (!$params) {
            return $this->resultRedirectFactory->create()->setPath('trade/quote/');
        }
        
        try {
            if ($params['form_key']) {

                if ($params['product'] == '') {
                    $this->messageManager->addErrorMessage(__('Product not found.'));
                    return $this->goBack($this->getCartUrl());
                }

                $resultPage = $this->resultFactory->create(ResultFactory::TYPE_PAGE);
                $response = $this->resultFactory->create(ResultFactory::TYPE_RAW);
                $response->setHeader('Content-type', 'text/plain');
                
                $productIdsFromQuote = [];

                /****  SAVE QUOTE DATA ****/

                if ($this->getQuoteIdFromCustomer()) {
                    $quoteId = $this->getQuoteIdFromCustomer();
                } else {
                    $quoteId = '';
                }

                $quoteModel = $this->tradeQuoteFactory->create();
                if (isset($quoteId) && $quoteId != '') {
                    $quoteModel->load($quoteId);
                    if (!$quoteModel->getId()
                        || (int)$quoteModel->getCustomerId() !== (int)$this->getLoggedinCustomerId()
                        || (int)$quoteModel->getStatus() !== QuoteStatus::STATE_INCOMPLETE
                    ) {
                        $this->messageManager->addErrorMessage(__('Please select an appropriate quote.'));
                        return $this->resultRedirectFactory->create()->setPath('trade/quote');
                    }
                    $quoteModel->setUpdatedAt($this->timezone->date());
                } else {
                    $customerAddress = $this->getCustomerAddress();
                    $quoteModel->setCustomerId($this->getLoggedinCustomerId());
                    $quoteModel->setStoreId($this->getCurrentStoreId());
                    $quoteModel->setEmailAddress($this->getCustomerData()->getEmail());
                    $quoteModel->setCompanyName($customerAddress ? $customerAddress->getCompany() : null);
                    $quoteModel->setStatus(QuoteStatus::STATE_INCOMPLETE);
                    $quoteModel->setQuoteType(TradeQuote::TYPE_QUOTE);
                    $quoteModel->setCreatedAt($this->timezone->date());
                }
                $quoteModel->save();
                
                /****  GET LAST INSERTED QUOTE ID ****/
                $quoteId = $quoteModel->getId();
                $this->getCustomerSession()->setQuoteId($quoteId);
                $itemId = null;
                $product = null;

                /****  SAVE QUOTE ITEM DATA ****/
                if ($quoteId) {
                    $quoteItemModel = $this->tradeQuoteItemFactory->create();
                    $product = $this->getProductById($params['product']);
                    $unitPrice = 0;
                    $sku = $product->getSku();

                    if ($product->getTypeId() == \Magento\ConfigurableProduct\Model\Product\Type\Configurable::TYPE_CODE
                        && !empty($params['super_attribute'])
                    ) {
                        $simpleProduct = $this->configurableproduct->getProductByAttributes(
                            $params['super_attribute'],
                            $product
                        );
                        if ($simpleProduct) {
                            $unitPrice = $simpleProduct->getPrice();
                            $sku = $simpleProduct->getSku();
                        }
                    }

                    $productSkusFromQuote = $this->getProductSkuFromQuote($quoteId);

                    /**** Update Qty if product (by SKU) already exists in Quote ****/
                    if ($sku !== '' && in_array($sku, $productSkusFromQuote, true)) {
                        $getQtyOrdered = $this->getProductQtyIncrease($quoteId, $sku, $params['qty']);
                        $getItemId = $this->getItemId($quoteId, $sku);
                        $quoteItemModel->setSku($sku);
                        $quoteItemModel->setQtyOrdered($getQtyOrdered);
                        $quoteItemModel->setUnitPrice($unitPrice);
                        $quoteItemModel->setItemId($getItemId);
                        $quoteItemModel->save();
                        $itemId = $quoteItemModel->getItemId();
                    } else {
                        $quoteItemModel->setQuoteId($quoteId);
                        $quoteItemModel->setProductId($params['product']);
                        $quoteItemModel->setSku($sku);
                        $quoteItemModel->setName($product->getName());
                        $quoteItemModel->setQtyOrdered($params['qty']);
                        $quoteItemModel->setUnitPrice($unitPrice);
                        $quoteItemModel->save();
                        $itemId = $quoteItemModel->getItemId();
                    }
                }

                if ($itemId) {
                    if ($this->getRequest()->isAjax()) {
                        $response->setContents(
                            $this->jsonHelper->jsonEncode(
                                [
                                    'message' => __('Quote item has been added successfully.'),
                                    'productName' => $product ? $product->getName() : '',
                                    'quoteUrl' => $this->getCartUrl()
                                ]
                            )
                        );
                        return $response;
                    }

                    $this->messageManager->addSuccessMessage(__('Quote item has been added successfully.'));
                    return $this->resultRedirectFactory->create()->setPath('trade/quote');
                }

                $this->messageManager->addErrorMessage(__('There has been an error while saving the quote item.'));
                return $this->resultRedirectFactory->create()->setPath('trade/quote');
            }
        } catch (\Exception $e) {
            $this->messageManager->addErrorMessage(__($e->getMessage()));
            return $this->resultRedirectFactory->create()->setPath('trade/quote');
        }

        return $this->resultRedirectFactory->create()->setPath('trade/quote');
    }

    /**
     * Resolve response
     *
     * @param string $backUrl
     * @param \Magento\Catalog\Model\Product $product
     * @return $this|\Magento\Framework\Controller\Result\Redirect
     */
    protected function goBack($backUrl = null, $product = null)
    {
        if (!$this->getRequest()->isAjax()) {
            // return parent::_goBack($backUrl);
        }

        $result = [];

        if ($backUrl || $backUrl = $this->getBackUrl()) {
            $result['backUrl'] = $backUrl;
        } else {
            if ($product && !$product->getIsSalable()) {
                $result['product'] = [
                    'statusText' => __('Out of stock')
                ];
            }
        }

        $this->getResponse()->representJson(
            $this->jsonHelper->jsonEncode($result)
        );
    }

    /**
     * @return string
     */
    private function getCartUrl()
    {
        return $this->_url->getUrl('trade/quote', ['_secure' => true]);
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

    public function getQuoteFromCustomer()
    {
        $collection = $this->tradeQuoteCollection->create();
        $collection->addFieldToFilter(
            'main_table.customer_id',
            ['eq' => $this->getLoggedinCustomerId()]
        )
            ->addFieldToFilter('main_table.status', ['eq' => '0']);

        if ($collection->getSize() > 0) {
            foreach ($collection as $value) {
                return $value->getEntityId();
            }
        } else {
            return false;
        }
    }

    public function getProductById($id)
    {
        return $this->productRepository->getById($id);
    }

    public function getProductSkuFromQuote($quoteId)
    {
        $data = [];
        $collection = $this->tradeQuoteItemCollection->create();
        $collection->addFieldToFilter('main_table.quote_id', ['eq' => $quoteId]);
        $collection->addFieldToFilter('main_table.sku', ['notnull' => true]);
        $collection->addFieldToSelect('sku');

        if ($collection->getSize() > 0) {
            foreach ($collection as $value) {
                $data[] = $value['sku'];
            }
        }
        return $data;
    }

    public function getProductQtyIncrease($quoteId, $sku, $qtyOrdered)
    {
        $collection = $this->tradeQuoteItemCollection->create();
        $collection->addFieldToFilter('main_table.quote_id', ['eq' => $quoteId]);
        $collection->addFieldToFilter('main_table.sku', ['eq' => $sku]);
        $collection->addFieldToSelect('qty_ordered');

        if ($collection->getSize() > 0) {
            foreach ($collection as $value) {
                return (float)$value->getQtyOrdered() + (float)$qtyOrdered;
            }
        }

        return false;
    }

    public function getItemId($quoteId, $sku)
    {
        $collection = $this->tradeQuoteItemCollection->create();
        $collection->addFieldToFilter('main_table.quote_id', ['eq' => $quoteId]);
        $collection->addFieldToFilter('main_table.sku', ['eq' => $sku]);
        $collection->addFieldToSelect('item_id');

        if ($collection->getSize() > 0) {
            foreach ($collection as $value) {
                return $value->getItemId();
            }
        }

        return false;
    }

    public function getCurrentStoreId()
    {
        return $this->storeManager->getStore()->getId();
    }

    public function getLoggedinCustomerId()
    {
        if ($this->customerSession->isLoggedIn()) {
            return $this->customerSession->getId();
        }
        return false;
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

    public function getQuoteIdFromCustomer()
    {
        $collection = $this->tradeQuoteCollection->create();
        $collection->addFieldToFilter(
            'main_table.customer_id',
            ['eq' => $this->getLoggedinCustomerId()]
        )
            ->addFieldToFilter('main_table.status', ['eq' => '0'])
            ->addFieldToSelect('entity_id');

        if ($collection->getSize() > 0) {
            foreach ($collection as $value) {
                return $value->getData()['entity_id'];
            }
        } else {
            return false;
        }
    }

    public function getCustomerSession()
    {
        return $this->customerSession;
    }

}
