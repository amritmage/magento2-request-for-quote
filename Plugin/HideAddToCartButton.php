<?php
namespace Razecode\SimpleQuote\Plugin;

use Magento\Catalog\Model\Product;
use Razecode\SimpleQuote\Helper\Data as HelperData;

class HideAddToCartButton
{
	protected $helperData;
	
    public function __construct(
        HelperData $helperData
    ){
        $this->helperData = $helperData;
    }

	public function afterIsSaleable(Product $product)
	{
		$isHidePriceEnabled = $this->helperData->hideAddToCartButton();
        if($isHidePriceEnabled) {
			return false;
		}
		return true;
	}
}