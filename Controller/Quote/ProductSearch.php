<?php
namespace Razecode\SimpleQuote\Controller\Quote;

use Magento\Framework\Controller\ResultFactory;

class ProductSearch extends \Magento\Framework\App\Action\Action
{
    protected $productCollectionFactory;
    protected $scopeConfig;
        
    public function __construct(
        \Magento\Framework\App\Action\Context $context,
        \Magento\Catalog\Model\ResourceModel\Product\CollectionFactory $productCollectionFactory,
        \Magento\Framework\Json\Helper\Data $jsonHelper,
        \Magento\Framework\App\Config\ScopeConfigInterface $scopeConfig
    ) {
        $this->productCollectionFactory = $productCollectionFactory;
        $this->jsonHelper = $jsonHelper;
        $this->scopeConfig = $scopeConfig;
        return parent::__construct($context);
    }

    public function execute()
    {
        $resultPage = $this->resultFactory->create(ResultFactory::TYPE_PAGE);

        $response = $this->resultFactory->create(ResultFactory::TYPE_RAW);
        $response->setHeader('Content-type', 'text/plain');

        $data = '';
        
        try {
            if ($this->getRequest()->getParam('search_text')) {
                
                $inputRes = $this->getRequest()->getPost('search_text');

                $data = [];

                $collection = $this->productCollectionFactory->create();
                $collection->addAttributeToSelect('name', 'sku');
                $collection->addAttributeToFilter([
                    ['attribute' => 'sku', 'eq' => $inputRes],
                    ['attribute' => 'name', 'like' => '%'.$inputRes.'%']
                ]);
                $collection->setPageSize(5);
                
                foreach ($collection as $product) {
                    $data[] = '<li value="'.$product->getId().'" id="'.$product->getSku().'">'.$product->getName().'</li>';
                }
                
                if (count($data) == 0) {
                    $data[] = '<p>'. __('No Product Found').'</p>';
                }
                

                $response->setContents(
                    $this->jsonHelper->jsonEncode(
                        [
                            'item' => $data
                        ]
                    )
                );

                return $response;
            }
                
            
        } catch (\Exception $e) {
            $this->messageManager->addError(__($e->getMessage()));
        }
        $this->_redirect('trade/quote/');
    }
}
