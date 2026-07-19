<?php
namespace Razecode\SimpleQuote\Controller\Quote;

use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Escaper;

class ProductSearch extends \Magento\Customer\Controller\AbstractAccount implements HttpPostActionInterface
{
    protected $productCollectionFactory;
    protected $scopeConfig;
    protected $jsonHelper;
    protected $escaper;

    public function __construct(
        \Magento\Framework\App\Action\Context $context,
        \Magento\Catalog\Model\ResourceModel\Product\CollectionFactory $productCollectionFactory,
        \Magento\Framework\Json\Helper\Data $jsonHelper,
        \Magento\Framework\App\Config\ScopeConfigInterface $scopeConfig,
        Escaper $escaper
    ) {
        $this->productCollectionFactory = $productCollectionFactory;
        $this->jsonHelper = $jsonHelper;
        $this->scopeConfig = $scopeConfig;
        $this->escaper = $escaper;
        return parent::__construct($context);
    }

    public function execute()
    {
        $response = $this->resultFactory->create(ResultFactory::TYPE_RAW);
        $response->setHeader('Content-type', 'text/plain');

        try {
            $inputRes = $this->getRequest()->getPost('search_text');
            if ($inputRes) {
                $data = [];

                $collection = $this->productCollectionFactory->create();
                $collection->addAttributeToSelect(['name', 'sku']);
                $collection->addAttributeToFilter([
                    ['attribute' => 'sku', 'eq' => $inputRes],
                    ['attribute' => 'name', 'like' => '%' . $inputRes . '%']
                ]);
                $collection->setPageSize(5);

                foreach ($collection as $product) {
                    $data[] = sprintf(
                        '<li value="%s" id="%s">%s</li>',
                        $this->escaper->escapeHtmlAttr($product->getId()),
                        $this->escaper->escapeHtmlAttr($product->getSku()),
                        $this->escaper->escapeHtml($product->getName())
                    );
                }

                if (count($data) == 0) {
                    $data[] = '<p>' . __('No Product Found') . '</p>';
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
            $this->messageManager->addErrorMessage(__($e->getMessage()));
        }

        return $this->resultRedirectFactory->create()->setPath('trade/quote');
    }
}
