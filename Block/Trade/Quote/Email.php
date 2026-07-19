<?php
namespace Razecode\SimpleQuote\Block\Trade\Quote;

use Magento\Store\Model\ScopeInterface;

class Email extends \Magento\Framework\View\Element\Template
{
    const XML_PATH_SHOW_COMMENT_TO_USER = 'trade_quote/quote/quote_comment_user';

    protected $tradeQuoteFactory;
    protected $tradeQuoteCollectionFactory;
    protected $tradeQuoteItemCollectionFactory;
    protected $tradeQuoteAddressCollectionFactory;
    protected $customerSession;
    protected $customerFactory;
    protected $addressFactory;
    protected $productRepository;
    protected $storeManagerInterface;
    protected $assetRepos;
    protected $helperImageFactory;

    public function __construct(
        \Magento\Framework\View\Element\Template\Context $context,
        \Razecode\SimpleQuote\Model\TradeQuoteFactory $tradeQuoteFactory,
        \Razecode\SimpleQuote\Model\ResourceModel\TradeQuote\CollectionFactory $tradeQuoteCollectionFactory,
        \Razecode\SimpleQuote\Model\ResourceModel\TradeQuoteItem\CollectionFactory $tradeQuoteItemCollectionFactory,
        \Razecode\SimpleQuote\Model\ResourceModel\TradeQuoteAddress\CollectionFactory $tradeQuoteAddressCollectionFactory,
        \Magento\Customer\Model\SessionFactory $customerSession,
        \Magento\Customer\Model\CustomerFactory $customerFactory,
        \Magento\Customer\Model\AddressFactory $addressFactory,
        \Magento\Catalog\Api\ProductRepositoryInterface $productRepository,
        \Magento\Store\Model\StoreManagerInterface $storeManagerInterface,
        \Magento\Framework\View\Asset\Repository $assetRepos,
        \Magento\Catalog\Helper\ImageFactory $helperImageFactory,
        \Magento\Directory\Model\CountryFactory $countryFactory,
        \Magento\Framework\App\Config\ScopeConfigInterface $scopeConfig,
        array $data = []
    ) {
        parent::__construct($context, $data);
        $this->tradeQuoteFactory = $tradeQuoteFactory;
        $this->tradeQuoteCollectionFactory = $tradeQuoteCollectionFactory;
        $this->tradeQuoteItemCollectionFactory = $tradeQuoteItemCollectionFactory;
        $this->tradeQuoteAddressCollectionFactory = $tradeQuoteAddressCollectionFactory;
        $this->customerSession = $customerSession->create();
        $this->customerFactory = $customerFactory;
        $this->addressFactory = $addressFactory;
        $this->productRepository = $productRepository;
        $this->storeManagerInterface = $storeManagerInterface;
        $this->assetRepos = $assetRepos;
        $this->helperImageFactory = $helperImageFactory;
        $this->countryFactory = $countryFactory;
        $this->scopeConfig = $scopeConfig;
    }

    public function _prepareLayout()
    {
        return parent::_prepareLayout();
    }

    public function getQuoteItems()
    {
        $customerId = $this->getLoggedinCustomerId();
        $quoteId = $this->getQuoteId();
        $collection = $this->tradeQuoteItemCollectionFactory->create();
        $collection->addFieldToFilter('main_table.quote_id', ['eq' => $quoteId]);
        return $collection;
    }

    public function getQuoteAddress()
    {
        $quoteId = $this->getQuoteId();
        $collection = $this->tradeQuoteAddressCollectionFactory->create();
        $collection->addFieldToFilter('main_table.quote_id', ['eq' => $quoteId]);
        if ($collection->getSize() > 0) {
            foreach ($collection as $value) {
                return $value;
            }
        } else {
            return false;
        }
    }

    public function isCommentEnableToUser()
    {
        return $this->scopeConfig->getValue(
            self::XML_PATH_SHOW_COMMENT_TO_USER,
            ScopeInterface::SCOPE_STORE
        );
    }

    public function getQuoteComment()
    {
        $quoteId = $this->getQuoteId();
        $quote = $this->tradeQuoteFactory->create()->load($quoteId);
        return $quote->getQuoteComment();
    }

    public function getQuoteId()
    {
        return $this->getCustomerSession()->getQuoteId();
    }

    public function getLoggedinCustomerId()
    {
        if ($this->customerSession->isLoggedIn()) {
            return $this->customerSession->getId();
        }
        return false;
    }

    public function getAccountNumber()
    {
        $customer = $this->getCustomer();
        return $customer ? $customer->getData('account_number') : null;
    }

    public function getCustomer()
    {
        if ($this->customerSession->isLoggedIn()) {
            return $this->customerFactory->create()->load($this->getLoggedinCustomerId());
        }
        return false;
    }

    public function getFormAction()
    {
        return $this->getUrl('trade/quote/savequote', ['_secure' => true]);
    }

    public function getProductData($sku)
    {
        $data = [
            'url' => '',
            'image' => '',
        ];

        try {
            $product = $this->productRepository->get($sku);
        } catch (\Magento\Framework\Exception\NoSuchEntityException $e) {
            return $data;
        }

        $data['url'] = $product->getProductUrl();
        $mediaUrl = $this->storeManagerInterface->getStore()->getBaseUrl(
            \Magento\Framework\UrlInterface::URL_TYPE_MEDIA
        );

        if ($product->getData('small_image')) {
            $data['image'] = $mediaUrl . 'catalog/product' . $product->getData('small_image');
        } else {
            $imagePlaceholder = $this->helperImageFactory->create();
            $data['image'] = $this->assetRepos->getUrl($imagePlaceholder->getPlaceholder('small_image'));
        }

        return $data;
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

    public function getQuoteIdFromCustomerId($customerId)
    {
        $collection = $this->tradeQuoteCollectionFactory->create();
        $collection->addFieldToFilter('main_table.customer_id', ['eq' => $customerId])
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

    public function getCurrentStoreId()
    {
        return $this->storeManagerInterface->getStore()->getId();
    }

    public function getCustomerSession()
    {
        return $this->customerSession;
    }

    public function getCountryname($countryCode)
    {
        $country = $this->countryFactory->create()->loadByCode($countryCode);
        return $country->getName();
    }
}
