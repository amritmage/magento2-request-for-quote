<?php

namespace Razecode\SimpleQuote\Model\Source;

use Magento\Framework\Data\OptionSourceInterface;

class QuoteStatus implements OptionSourceInterface
{
    
    const STATE_INCOMPLETE = 0;
    const STATE_OUTSTANDING = 1;
    const STATE_QUOTED = 2;
    const STATE_UNPAID = 3;
    const STATE_PAID = 4;
    const STATE_ARCHIVED = 5;
    const STATE_REJECTED = 6;

    /**

    Incomplete: User has not yet submitted a quote request

    Outstanding: Products have not yet been quoted.

    Quoted: Products have been quoted.

    Unpaid: Set this status if you would like to push the quote through as an order where the user has not yet paid

    Paid: Set this status if you would like to push the quote through as an order where the user has paid

     **/


    /**
     * Get Grid row status type labels array.
     * @return array
     */
    public static function getOptionArray()
    {
        $options = [
            self::STATE_INCOMPLETE => __('Incomplete'),
            self::STATE_OUTSTANDING => __('Outstanding'),
            self::STATE_QUOTED => __('Quoted'),
            self::STATE_UNPAID => __('Unpaid'),
            self::STATE_PAID => __('Paid'),
            self::STATE_ARCHIVED => __('Archived'),
            self::STATE_REJECTED => __('Rejected')
        ];
        return $options;
    }

    /**
     * Get Grid row status labels array with empty value for option element.
     *
     * @return array
     */
    public function getAllOptions()
    {
        $res = $this->getOptions();
        array_unshift($res, ['value' => '', 'label' => '']);
        return $res;
    }

    /**
     * Get Grid row type array for option element.
     * @return array
     */
    public function getOptions()
    {
        $res = [];
        foreach ($this->getOptionArray() as $index => $value) {
            $res[] = ['value' => $index, 'label' => $value];
        }
        return $res;
    }

    /**
     * {@inheritdoc}
     */
    public function toOptionArray()
    {
        return $this->getOptions();
    }
}
