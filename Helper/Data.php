<?php

namespace Razecode\SimpleQuote\Helper;

use Magento\Framework\App\Helper\AbstractHelper;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

class Data extends AbstractHelper
{
    const XML_PATH_TRADEQUOTE_ACTIVE = 'trade_quote/quote/enable';

    const XML_PATH_TRADEQUOTE_FLY = 'trade_quote/quote/display_fly';

    const HIDE_ADDTOCART_ACTIVE_CONFIG_PATH = 'trade_quote/quote/hide_addtocart';

    /**
     * @var ScopeConfigInterface
     */
    protected $scopeConfig;

    /**
     * @var \Magento\Framework\App\Http\Context
     */
    private $httpContext;

    public function __construct(
        \Magento\Framework\App\Helper\Context $context,
        ScopeConfigInterface $scopeConfig,
        \Magento\Framework\App\Http\Context $httpContext
    ) {
        parent::__construct($context);
        $this->scopeConfig = $scopeConfig;
        $this->httpContext = $httpContext;
    }

    public function isQuoteEnabled()
    {
        return $this->scopeConfig->getValue(
            self::XML_PATH_TRADEQUOTE_ACTIVE,
            ScopeInterface::SCOPE_STORE
        );
    }

    public function isDisplayFlyEnabled()
    {
        return $this->scopeConfig->getValue(
            self::XML_PATH_TRADEQUOTE_FLY,
            ScopeInterface::SCOPE_STORE
        );
    }

    public function getAddToQuoteSubmitUrl()
    {
        return $this->getUrl('trade/quote/index', ['_secure' => true]);
    }

    public function isCustomerLoggedIn()
    {
        return $this->httpContext->getValue(\Magento\Customer\Model\Context::CONTEXT_AUTH);
    }

    public function hideAddToCartButton($storeId = null)
    {
        return $this->scopeConfig->getValue(
            self::HIDE_ADDTOCART_ACTIVE_CONFIG_PATH,
            ScopeInterface::SCOPE_STORE
        );
    }
}
