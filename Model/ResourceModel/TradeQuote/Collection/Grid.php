<?php
/**
 * Copyright © 2016 Magento. All rights reserved.
 * See COPYING.txt for license details.
 */

/**
 * Wishlist item collection grouped by customer id
 */
namespace Razecode\SimpleQuote\Model\ResourceModel\TradeQuote\Collection;

use Magento\Customer\Controller\RegistryConstants as RegistryConstants;

/**
 * @SuppressWarnings(PHPMD.CouplingBetweenObjects)
 */
class Grid extends \Razecode\SimpleQuote\Model\ResourceModel\TradeQuote\Collection
{
    /**
     * @var \Magento\Framework\Registry
     */
    protected $_registryManager;

    public function __construct(
        \Magento\Framework\Registry $registry,
        \Magento\Framework\Data\Collection\EntityFactoryInterface $entityFactory,
        \Psr\Log\LoggerInterface $logger,
        \Magento\Framework\Data\Collection\Db\FetchStrategyInterface $fetchStrategy,
        \Magento\Framework\Event\ManagerInterface $eventManager,
        \Magento\Framework\DB\Adapter\AdapterInterface $connection = null,
        \Magento\Framework\Model\ResourceModel\Db\AbstractDb $resource = null
    ) {
        $this->_registryManager = $registry;
        parent::__construct($entityFactory, $logger, $fetchStrategy, $eventManager, $connection, $resource);
    }

    /**
     * Initialize db select
     *
     * @return $this
     */
    protected function _initSelect()
    {
        parent::_initSelect();
        $this->addFieldToFilter('customer_id', $this->_registryManager->registry(RegistryConstants::CURRENT_CUSTOMER_ID));
        return $this;
    }
}
