<?php

namespace Razecode\SimpleQuote\Helper;

use Magento\Framework\App\Helper\AbstractHelper;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

class Data extends AbstractHelper
{
    /**
     * Section name of module configuration
     */
    const XML_PATH_TRADEQUOTE_ACTIVE = 'trade_quote/quote/enable';

    const XML_PATH_TRADEQUOTE_FLY = 'trade_quote/quote/display_fly';

    const LOCAL_BRANCH_ATTRIBUTE_CODE = 'local_branch';

    const ACCOUNT_NUMBER_ATTRIBUTE_CODE = 'account_number';

    const HIDE_ADDTOCART_ACTIVE_CONFIG_PATH = 'trade_quote/quote/hide_addtocart';
    
    /**
     * @var \Magento\Framework\App\Config\ScopeConfigInterface
     */
    protected $scopeConfig;

    protected $tradeBranchesFactory;

    protected $eavAttribute;

    private $httpContext;

    public function __construct(
        \Magento\Framework\App\Helper\Context $context,
        ScopeConfigInterface $scopeConfig,
        \Magento\Framework\App\Http\Context $httpContext,
        \Magento\Eav\Model\ResourceModel\Entity\Attribute $eavAttribute
    ) {
        parent::__construct($context);
        $this->scopeConfig = $scopeConfig;
        $this->httpContext = $httpContext;
        $this->eavAttribute = $eavAttribute;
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
        $isLoggedIn = $this->httpContext->getValue(\Magento\Customer\Model\Context::CONTEXT_AUTH);
        return $isLoggedIn;
    }

    public function isAccountNumberAttributeAvailable()
    {
        $attributeId = $this->eavAttribute->getIdByCode(
            'customer',
            self::ACCOUNT_NUMBER_ATTRIBUTE_CODE
        );

        return ($attributeId) ? true : false;
    }

    public function isLocalBranchAttributeAvailable()
    {
        $attributeId = $this->eavAttribute->getIdByCode(
            'customer',
            self::LOCAL_BRANCH_ATTRIBUTE_CODE
        );

        return ($attributeId) ? true : false;
    }

    public function hideAddToCartButton($storeId = null) 
    {
        return $this->scopeConfig->getValue(
            self::HIDE_ADDTOCART_ACTIVE_CONFIG_PATH,
            ScopeInterface::SCOPE_STORE
        );
    }

}
