<?php
namespace Razecode\SimpleQuote\Plugin;

use Magento\Catalog\Model\Product;
use Razecode\SimpleQuote\Helper\Data as HelperData;

class HideAddToCartButton
{
    /**
     * @var HelperData
     */
    protected $helperData;

    public function __construct(
        HelperData $helperData
    ) {
        $this->helperData = $helperData;
    }

    /**
     * When hide-addtocart is enabled, force product as not saleable so the cart button is hidden.
     * Otherwise preserve the original isSaleable result.
     *
     * @param Product $product
     * @param bool $result
     * @return bool
     */
    public function afterIsSaleable(Product $product, $result)
    {
        if ($this->helperData->hideAddToCartButton()) {
            return false;
        }

        return $result;
    }
}
