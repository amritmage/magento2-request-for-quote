<?php
namespace Razecode\SimpleQuote\Block\Trade\Quote;

use Magento\Store\Model\ScopeInterface;

class MyQuotesLink extends \Magento\Framework\View\Element\Template
{
    const XML_PATH_TRADEQUOTE_ACTIVE = 'trade_quote/quote/enable';
    const XML_PATH_TRADEACCOUNT_ACTIVE = 'trade_account/create/enable';

    protected $tradeQuoteItemCollectionFactory;
    protected $customerSession;
    protected $registry;
    private $httpContext;

    public function __construct(
        \Magento\Framework\View\Element\Template\Context $context,
        \Razecode\SimpleQuote\Model\ResourceModel\TradeQuoteItem\CollectionFactory $tradeQuoteItemCollectionFactory,
        \Magento\Customer\Model\SessionFactory $customerSession,
        \Magento\Framework\Registry $registry,
        \Magento\Framework\App\Config\ScopeConfigInterface $scopeConfig,
        \Magento\Framework\App\Http\Context $httpContext,
        array $data = []
    ) {
        parent::__construct($context, $data);
        $this->tradeQuoteItemCollectionFactory = $tradeQuoteItemCollectionFactory;
        $this->customerSession = $customerSession->create();
        $this->registry = $registry;
        $this->scopeConfig = $scopeConfig;
        $this->httpContext = $httpContext;
    }

    public function _prepareLayout()
    {
        return parent::_prepareLayout();
    }

    public function getQuoteItemsCount()
    {
        if ($this->customerSession->isLoggedIn()) {
            $customerId = $this->getLoggedinCustomerId();
            $collection = $this->tradeQuoteItemCollectionFactory->create();
            $collection->getSelect()->join(
                ['quote' => 'trade_quote'],
                "main_table.quote_id = quote.entity_id AND quote.customer_id = $customerId AND quote.status = 0"
            );
            $collection->getSelect()->columns(['SUM(main_table.qty_ordered) AS qty']);
            if ($collection->getSize() > 0) {
                foreach ($collection as $value) {
                    return $value['qty'];
                }
            } else {
                return 0;
            }
        } else {
            return 0;
        }
    }

    public function getQuotesUrl()
    {
        return $this->getUrl('trade/quote', ['_secure' => true]);
    }

    public function getLoggedinCustomerId()
    {
        if ($this->customerSession->isLoggedIn()) {
            return $this->customerSession->getId();
        }
        return false;
    }

    public function getCurrentUser()
    {
        return $this->registry->registry('current_user');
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

    public function isTradeEnabled()
    {
        return $this->scopeConfig->getValue(
            self::XML_PATH_TRADEACCOUNT_ACTIVE,
            ScopeInterface::SCOPE_STORE
        );
    }
}
