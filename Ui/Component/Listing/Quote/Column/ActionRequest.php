<?php
 
namespace Razecode\SimpleQuote\Ui\Component\Listing\Quote\Column;
 
use Magento\Framework\View\Element\UiComponent\ContextInterface;
use Magento\Framework\View\Element\UiComponentFactory;
use Magento\Ui\Component\Listing\Columns\Column;
use Magento\Framework\UrlInterface;
 
class ActionRequest extends Column
{
    /** Url path */
    const ROW_VIEW_URL = 'trade/quote/viewrequest';
    /** @var UrlInterface */
    protected $_urlBuilder;
 
    /**
     * @var string
     */
    private $_editUrl;
 
    /**
     * @param ContextInterface   $context
     * @param UiComponentFactory $uiComponentFactory
     * @param UrlInterface       $urlBuilder
     * @param array              $components
     * @param array              $data
     * @param string             $editUrl
     */
    public function __construct(
        ContextInterface $context,
        UiComponentFactory $uiComponentFactory,
        UrlInterface $urlBuilder,
        array $components = [],
        array $data = [],
        $viewUrlPath = self::ROW_VIEW_URL
    ) {
        $this->_urlBuilder = $urlBuilder;
        $this->viewUrlPath = $viewUrlPath;
        parent::__construct($context, $uiComponentFactory, $components, $data);
    }
 
    /**
     * Prepare Data Source.
     *
     * @param array $dataSource
     *
     * @return array
     */
    public function prepareDataSource(array $dataSource)
    {
        if (isset($dataSource['data']['items'])) {
            foreach ($dataSource['data']['items'] as &$item) {
                $name = $this->getData('name');
                if (isset($item['entity_id'])) {
                    
                    $item[$name]['view'] = [
                        'href' => $this->_urlBuilder->getUrl(
                            $this->viewUrlPath,
                            ['id' => $item['entity_id']]
                        ),
                        'label' => __('View'),
                    ];

                }
            }
        }
 
        return $dataSource;
    }
}
