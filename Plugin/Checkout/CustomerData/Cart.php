<?php

namespace Razecode\SimpleQuote\Plugin\Checkout\CustomerData;

class Cart
{

    protected $myQuotesLink;

    protected $summeryCount = null;

    public function __construct(
        \Razecode\SimpleQuote\Block\Trade\Quote\MyQuotesLink $myQuotesLink
    ) {
        $this->myQuotesLink = $myQuotesLink;
    }

    /**
     * {@inheritdoc}
     */
    public function afterGetSectionData(\Magento\Checkout\CustomerData\Cart $subject, array $result)
    {
        $result['trade_quote_item_count'] = $this->getTradeQuoteItemsCount();
        return $result;
    }

    
    public function getTradeQuoteItemsCount()
    {
        if (!$this->summeryCount) {
            $this->summeryCount = ($this->myQuotesLink->getQuoteItemsCount()) ? $this->myQuotesLink->getQuoteItemsCount() : 0;
        }
        return $this->summeryCount;
    }
}
