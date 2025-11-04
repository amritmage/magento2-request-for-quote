<?php
namespace Razecode\SimpleQuote\Block\Trade\Quote;

class Form extends \Magento\Framework\View\Element\Template
{
    protected $registry;
    protected $customerSession;
    protected $customerFactory;
    protected $addressFactory;
    protected $storeManagerInterface;
    protected $tradeQuoteCollectionFactory;
    protected $productRepository;
    protected $stockRegistry;

    public function __construct(
        \Magento\Framework\View\Element\Template\Context $context,
        \Magento\Framework\Registry $registry,
        \Magento\Customer\Model\SessionFactory $customerSession,
        \Magento\Customer\Model\CustomerFactory $customerFactory,
        \Magento\Customer\Model\AddressFactory $addressFactory,
        \Magento\Store\Model\StoreManagerInterface $storeManagerInterface,
        \Razecode\SimpleQuote\Model\ResourceModel\TradeQuote\CollectionFactory $tradeQuoteCollectionFactory,
        \Magento\Catalog\Api\ProductRepositoryInterface $productRepository,
        \Magento\CatalogInventory\Api\StockRegistryInterface $stockRegistry,
        array $data = []
    ) {
        parent::__construct($context, $data);
        $this->registry = $registry;
        $this->customerSession = $customerSession->create();
        $this->customerFactory = $customerFactory;
        $this->addressFactory = $addressFactory;
        $this->storeManagerInterface = $storeManagerInterface;
        $this->tradeQuoteCollectionFactory = $tradeQuoteCollectionFactory;
        $this->productRepository = $productRepository;
        $this->stockRegistry = $stockRegistry;
    }

    public function _prepareLayout()
    {
        return parent::_prepareLayout();
    }

    public function getCurrentCategory()
    {
        return $this->registry->registry('current_category');
    }
    
    public function getCurrentProduct()
    {
        return $this->registry->registry('current_product');
    }

    public function getQuoteFormAction()
    {
        return $this->getUrl('trade/quote/addtoquote', ['_secure' => true]);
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
 
    public function getCustomerById($customerId)
    {
        if ($this->customerSession->isLoggedIn()) {
            return $this->customerFactory->create()->load($customerId);
        }
        return false;
    }

    public function getCustomerAddressById($addressId)
    {
        if ($this->customerSession->isLoggedIn()) {
            return $this->addressFactory->create()->load($addressId);
        }
        return false;
    }

    public function getCustomerGroupId()
    {
        if ($this->customerSession->isLoggedIn()) {
            return $this->customerSession->getCustomerGroupId();
        }
        return false;
    }

    public function getCurrentStoreId()
    {
        return $this->storeManagerInterface->getStore()->getId();
    }

    public function getQuoteIdFromCustomer()
    {
        $collection = $this->tradeQuoteCollectionFactory->create();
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

    public function getProductDefaultQty($sku)
    {
        $product = $this->productRepository->get($sku);
        $qty = $this->getMinimalQty($product);
        $config = $product->getPreconfiguredValues();
        $configQty = $config->getQty();
        if ($configQty > $qty) {
            $qty = $configQty;
        }

        return $qty;
    }

    public function getMinimalQty($product)
    {
        $stockItem = $this->stockRegistry->getStockItem($product->getId(), $product->getStore()->getWebsiteId());
        $minSaleQty = $stockItem->getMinSaleQty();
        return $minSaleQty > 0 ? $minSaleQty : null;
    }
}
