<?php
namespace Razecode\SimpleQuote\Block\Trade\Quote;

use Magento\Store\Model\ScopeInterface;

class Success extends \Magento\Framework\View\Element\Template
{
    const XML_PATH_TRADEQUOTE_ACTIVE = 'trade_quote/quote/enable';

    protected $tradeQuoteCollectionFactory;
    protected $customerSession;
    protected $customerFactory;
    protected $addressFactory;
    protected $productRepository;
    protected $storeManagerInterface;
    protected $assetRepos;

    public function __construct(
        \Magento\Framework\View\Element\Template\Context $context,
        \Razecode\SimpleQuote\Model\ResourceModel\TradeQuote\CollectionFactory $tradeQuoteCollectionFactory,
        \Magento\Customer\Model\SessionFactory $customerSession,
        \Magento\Customer\Model\CustomerFactory $customerFactory,
        \Magento\Customer\Model\AddressFactory $addressFactory,
        \Magento\Catalog\Api\ProductRepositoryInterface $productRepository,
        \Magento\Store\Model\StoreManagerInterface $storeManagerInterface,
        \Magento\Framework\View\Asset\Repository $assetRepos,
        \Magento\Framework\App\Config\ScopeConfigInterface $scopeConfig,
        \Magento\Framework\App\Http\Context $httpContext,
        array $data = []
    ) {
        parent::__construct($context, $data);
        $this->tradeQuoteCollectionFactory = $tradeQuoteCollectionFactory;
        $this->customerSession = $customerSession->create();
        $this->customerFactory = $customerFactory;
        $this->addressFactory = $addressFactory;
        $this->productRepository = $productRepository;
        $this->storeManagerInterface = $storeManagerInterface;
        $this->scopeConfig = $scopeConfig;
        $this->httpContext = $httpContext;
    }

    public function _prepareLayout()
    {
        return parent::_prepareLayout();
    }

    
    public function getLoggedinCustomerId()
    {
        if ($this->customerSession->isLoggedIn()) {
            return $this->customerSession->getId();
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

    public function getCurrentStoreId()
    {
        return $this->storeManagerInterface->getStore()->getId();
    }

    public function getCustomerSession()
    {
        return $this->customerSession;
    }

    public function getQuoteHistoryUrl()
    {
        return $this->getUrl().'trade/quote/view/quote_id';
    }

    public function isCustomerLoggedIn()
    {
        $isLoggedIn = $this->httpContext->getValue(\Magento\Customer\Model\Context::CONTEXT_AUTH);
        return $isLoggedIn;
    }

    public function isQuoteEnabled()
    {
        return $this->scopeConfig->getValue(
            self::XML_PATH_TRADEQUOTE_ACTIVE,
            ScopeInterface::SCOPE_STORE
        );
    }
}
