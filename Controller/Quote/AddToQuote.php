<?php
namespace Razecode\SimpleQuote\Controller\Quote;

use Magento\Framework\Controller\ResultFactory;

class AddToQuote extends \Magento\Framework\App\Action\Action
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
        \Magento\Framework\ObjectManagerInterface $objectManager,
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
        $this->objectManager = $objectManager;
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
                    $this->messageManager->addError(__('Product not found.'));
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
                $quoteModel->setData($params);
                if (isset($quoteId) && $quoteId != '') {
                    $quoteModel->setEntityId($quoteId);
                    $quoteModel->setUpdatedAt($this->timezone->date());
                } else {
                    $quoteModel->setCustomerId($this->getLoggedinCustomerId());
                    $quoteModel->setStoreId($this->getCurrentStoreId());
                    $quoteModel->setEmailAddress($this->getCustomerData()->getEmail());
                    $quoteModel->setCustomerNumber($this->getCustomer()->getAccountNumber());
                    $quoteModel->setCompanyName($this->getCustomerAddress()->getCompany());
                    $quoteModel->setCreatedAt($this->timezone->date());
                }
                $quoteModel->save();
                
                /****  GET LAST INSERTED QUOTE ID ****/
                $quoteId = $quoteModel->getId();
                $this->getCustomerSession()->setQuoteId($quoteId);

                /****  SAVE QUOTE ITEM DATA ****/
                if (isset($quoteId)) {

                    $quoteItemModel = $this->tradeQuoteItemFactory->create();

                    $product = $this->getProductById($params['product']);

                    $unitPrice = 0;
                    $sku = $product->getSku();

                    if ($product->getTypeId() == \Magento\ConfigurableProduct\Model\Product\Type\Configurable::TYPE_CODE) {
                        $attributes = $params['super_attribute'];
                        $simpleProduct = $this->configurableproduct->getProductByAttributes($attributes, $product);
                        $unitPrice = $simpleProduct->getPrice();
                        $sku = $simpleProduct->getSku();
                    }

                    $productSkusFromQuote = $this->getProductSkuFromQuote($quoteId);

                    /**** Update Qty if product exists in Quote ****/
                    if ($params['product'] != '' && in_array($params['product'], $productSkusFromQuote)) {
                        $getQtyOrdered = $this->getProductQtyIncrease($quoteId, $params['product'], $params['qty']);
                        $getItemId = $this->getItemId($quoteId, $params['product']);
                        $quoteItemModel->setSku($sku);
                        $quoteItemModel->setQtyOrdered($getQtyOrdered);
                        $quoteItemModel->setUnitPrice($unitPrice);
                        $quoteItemModel->setItemId($getItemId);
                        $quoteItemModel->save();

                        $itemId = $quoteItemModel->getItemId();

                    } elseif ($params['product'] == '') {
                        $name = (string) $params['name'];
                        $name = $this->escaper->escapeHtml($name);

                        $quoteItemModel->setQuoteId($quoteId);
                        $quoteItemModel->setSku($sku);
                        $quoteItemModel->setName($name);
                        $quoteItemModel->setQtyOrdered($params['qty']);
                        $quoteItemModel->setUnitPrice($unitPrice);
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

                if ($itemId != '') {
                    
                    if ($this->getRequest()->isAjax()) {
                        $response->setContents(
                            $this->jsonHelper->jsonEncode(
                                [
                                    'message' => __('Quote item has been added successfully.'),
                                    'productName' => $product->getName(),
                                    'quoteUrl' => $this->getCartUrl()
                                ]
                            )
                        );
                        return $response;
                        
                    } elseif (!$this->getRequest()->isAjax()) {
                        $this->messageManager->addSuccess(__('Quote item has been added successfully.'));
                    }

                } else {
                    $this->messageManager->addError(__('There has been an error while saving the quote item.'));
                    return $this->goBack($this->getCartUrl());
                }

            }
        } catch (\Exception $e) {
            $this->messageManager->addError(__($e->getMessage()));
            return $this->goBack($this->getCartUrl());
        }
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
            $this->objectManager->get(\Magento\Framework\Json\Helper\Data::class)->jsonEncode($result)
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

    public function getProductQtyIncrease($quoteId, $productId, $qtyOrdered)
    {
        $collection = $this->tradeQuoteItemCollection->create();
        $collection->addFieldToFilter('main_table.quote_id', ['eq' => $quoteId]);
        $collection->addFieldToFilter('main_table.product_id', ['eq' => $productId]);
        $collection->addFieldToSelect('qty_ordered');

        if ($collection->getSize() > 0) {
            foreach ($collection as $value) {
                $qtyGotDb = $value->getData()['qty_ordered'];
                return $qtyGotDb + $qtyOrdered;
            }
        } else {
            return false;
        }
    }

    public function getItemId($quoteId, $productId)
    {
        $collection = $this->tradeQuoteItemCollection->create();
        $collection->addFieldToFilter('main_table.quote_id', ['eq' => $quoteId]);
        $collection->addFieldToFilter('main_table.product_id', ['eq' => $productId]);
        $collection->addFieldToSelect('item_id');

        if ($collection->getSize() > 0) {
            foreach ($collection as $value) {
                return $value->getData()['item_id'];
            }
        } else {
            return false;
        }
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
