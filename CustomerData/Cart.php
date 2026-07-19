<?php
/**
 * Copyright © Magento, Inc. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Razecode\SimpleQuote\CustomerData;

/**
 * Kept for backward compatibility. Cart section data is provided by Magento core
 * with trade quote count added via Plugin\Checkout\CustomerData\Cart.
 *
 * @deprecated Prefer Magento\Checkout\CustomerData\Cart with the module plugin.
 */
class Cart extends \Magento\Checkout\CustomerData\Cart
{
    /**
     * @inheritdoc
     */
    public function getSectionData()
    {
        return parent::getSectionData();
    }
}
