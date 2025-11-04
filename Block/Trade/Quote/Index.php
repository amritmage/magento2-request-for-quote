<?php
namespace Razecode\SimpleQuote\Block\Trade\Quote;

use Magento\Framework\App\Request\DataPersistorInterface;
use Magento\Framework\App\ObjectManager;

class Index extends \Magento\Framework\View\Element\Template
{
    /**
     * @var DataPersistorInterface
     */
    private $dataPersistor;

    protected $tradeQuoteCollectionFactory;
    protected $tradeQuoteItemCollectionFactory;
    protected $customerSession;
    protected $customerFactory;
    protected $addressFactory;
    protected $productRepository;
    protected $storeManagerInterface;
    protected $assetRepos;
    protected $imageBuilder;
    protected $customerRepository;

    public function __construct(
        \Magento\Framework\View\Element\Template\Context $context,
        \Razecode\SimpleQuote\Model\ResourceModel\TradeQuote\CollectionFactory $tradeQuoteCollectionFactory,
        \Razecode\SimpleQuote\Model\ResourceModel\TradeQuoteItem\CollectionFactory $tradeQuoteItemCollectionFactory,
        \Magento\Customer\Model\SessionFactory $customerSession,
        \Magento\Customer\Model\CustomerFactory $customerFactory,
        \Magento\Customer\Model\AddressFactory $addressFactory,
        \Magento\Catalog\Api\ProductRepositoryInterface $productRepository,
        \Magento\Store\Model\StoreManagerInterface $storeManagerInterface,
        \Magento\Framework\View\Asset\Repository $assetRepos,
        \Magento\Catalog\Block\Product\ImageBuilder $imageBuilder,
        \Magento\Directory\Model\ResourceModel\Country\CollectionFactory $countryCollectionFactory,
        \Magento\Customer\Api\CustomerRepositoryInterface $customerRepository,
        DataPersistorInterface $dataPersistor,
        \Razecode\SimpleQuote\Helper\Data $helper,
        array $data = []
    ) {
        parent::__construct($context, $data);
        $this->tradeQuoteCollectionFactory = $tradeQuoteCollectionFactory;
        $this->tradeQuoteItemCollectionFactory = $tradeQuoteItemCollectionFactory;
        $this->customerSession = $customerSession->create();
        $this->customerFactory = $customerFactory;
        $this->addressFactory = $addressFactory;
        $this->productRepository = $productRepository;
        $this->storeManagerInterface = $storeManagerInterface;
        $this->assetRepos = $assetRepos;
        $this->imageBuilder = $imageBuilder;
        $this->countryCollectionFactory = $countryCollectionFactory;
        $this->customerRepository = $customerRepository;
        $this->dataPersistor = $dataPersistor;
        $this->helper = $helper;
    }

    public function _prepareLayout()
    {
        return parent::_prepareLayout();
    }

    public function getQuoteItems()
    {
        $collection = '';
        if ($this->customerSession->isLoggedIn()) {
            $customerId = $this->getLoggedinCustomerId();
            $collection = $this->tradeQuoteItemCollectionFactory->create();
            $collection->getSelect()->join(
                ['quote' => 'trade_quote'],
                "main_table.quote_id = quote.entity_id AND quote.customer_id = $customerId AND quote.status = 0"
            );
            return $collection;
        } else {
            return $collection;
        }
    }

    public function getQuoteId()
    {
        return $this->getCustomerSession()->getQuoteId();
    }

    public function getCustomerSession()
    {
        return $this->customerSession;
    }

    public function getLoggedinCustomerId()
    {
        if ($this->customerSession->isLoggedIn()) {
            return $this->customerSession->getId();
        }
        return false;
    }

    public function getFormAction()
    {
        return $this->getUrl('trade/quote/savequote', ['_secure' => true]);
    }

    public function getProductData($sku)
    {
        $data = '';
        if ($product = $this->productRepository->get($sku)) {
            return $product->getProductUrl();
        }
        return $data;
    }

    /**
     * @param $product
     * @param $imageId
     * @param array $attributes
     * @return \Magento\Catalog\Block\Product\Image
     */
    public function getProductImage($sku, $imageId, $attributes = [])
    {
        $data = '';
        if ($product = $this->productRepository->get($sku)) {
            return $this->imageBuilder->setProduct($product)
                ->setImageId($imageId)
                ->setAttributes($attributes)
                ->create();
        }
        return $data;
    }

    public function getCustomerData()
    {
        if ($this->customerSession->isLoggedIn()) {
            return $this->customerSession->getCustomerData();
        }
        return false;
    }
 
    public function getCustomerById($customerId)
    {
        if ($this->customerSession->isLoggedIn()) {
            return $this->customerFactory->create()->load($customerId);
        }
        return false;
    }

    public function getCustomerAddressById($addressId)
    {
        if ($this->customerSession->isLoggedIn()) {
            return $this->addressFactory->create()->load($addressId);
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

    /**
     * @return \Magento\Directory\Model\ResourceModel\Country\Collection
     */
    public function getCountryCollection()
    {
        $collection = $this->countryCollectionFactory->create()->loadByStore();
        return $collection;
    }

     /**
      * Retrieve list of countries in array option
      *
      * @return array
      */
    public function getCountries()
    {
        return $options = $this->getCountryCollection()->toOptionArray();
    }

    public function getCustomerAddresses()
    {
        if ($this->customerSession->isLoggedIn()) {
            $data = [];
            $customer = $this->customerRepository->getById($this->getLoggedinCustomerId());
            foreach ($customer->getAddresses() as $address) {
                $data[$address->getId()] = $address->getFirstname().' '.$address->getLastname();
                $data[$address->getId()] .= ($address->getStreet()[0]) ? ', '.$address->getStreet()[0] : '' ;
                $data[$address->getId()] .= ($address->getCity()) ? ', '.$address->getCity() : '' ;
                $data[$address->getId()] .= ($address->getCountryId()) ? ', '.$address->getCountryId() : '' ;
                $data[$address->getId()] .= ($address->getPostcode()) ? ', '.$address->getPostcode() : '' ;
            }
            return $data;
        }
        return false;
    }

    /**
     * Get Data Persistor
     *
     * @return DataPersistorInterface
     */
    private function getDataPersistor()
    {
        if ($this->dataPersistor === null) {
            $this->dataPersistor = ObjectManager::getInstance()
                ->get(DataPersistorInterface::class);
        }

        return $this->dataPersistor;
    }

    /**
     * Retrieve form data
     *
     * @return mixed
     */
    public function getFormData()
    {
        $data = $this->getDataPersistor()->get('trade_quote');
        if ($data) {
            return $data;
        }
        return $data;
    }

    public function getQuoteName()
    {
        $retVal = ($this->getFormData()['quote_name']) ? $this->getFormData()['quote_name'] : '' ;
        return $retVal;
    }

    public function getQuoteComment()
    {
        $retVal = ($this->getFormData()['quote_comment']) ? $this->getFormData()['quote_comment'] : '' ;
        return $retVal;
    }

    public function isQuoteEnabled()
    {
        return $this->helper->isQuoteEnabled();
    }

    public function isCustomerLoggedIn()
    {
        return $this->helper->isCustomerLoggedIn();
    }

    public function isDisplayFlyEnabled()
    {
        return $this->helper->isDisplayFlyEnabled();
    }
}
