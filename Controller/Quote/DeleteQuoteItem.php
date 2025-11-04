<?php
namespace Razecode\SimpleQuote\Controller\Quote;

use Magento\Framework\Controller\ResultFactory;

class DeleteQuoteItem extends \Magento\Framework\App\Action\Action
{
    const XML_PATH_MODULE_ENABLED = 'trade_quote/quote/enable';
    const XML_PATH_SEND_EMAIL_TO = 'trade_quote/quote/send_email_to';
    const XML_PATH_SEND_EMAIL_CC = 'trade_quote/quote/send_email_cc';
    const XML_PATH_EMAIL_RECIPIENT = 'trans_email/ident_general/email';
    const XML_PATH_NAME_RECIPIENT = 'trans_email/ident_general/name';

    protected $pageFactory;
    protected $tradeQuoteFactory;
    protected $tradeQuoteAddressFactory;
    protected $tradeQuoteItemFactory;
    protected $tradeQuoteItemCollection;
    protected $transportBuilder;
    protected $inlineTranslation;
    protected $scopeConfig;
    protected $storeManager;
    protected $escaper;
    protected $logger;
    protected $coreRegistry;
    protected $customerSession;
    protected $jsonHelper;

    /**
     * @var DataPersistorInterface
     */
    private $dataPersistor;

    public function __construct(
        \Magento\Framework\App\Action\Context $context,
        \Magento\Framework\View\Result\PageFactory $pageFactory,
        \Razecode\SimpleQuote\Model\TradeQuoteFactory $tradeQuoteFactory,
        \Razecode\SimpleQuote\Model\TradeQuoteAddressFactory $tradeQuoteAddressFactory,
        \Razecode\SimpleQuote\Model\TradeQuoteItemFactory $tradeQuoteItemFactory,
        \Razecode\SimpleQuote\Model\ResourceModel\TradeQuoteItem\CollectionFactory $tradeQuoteItemCollection,
        \Magento\Framework\Mail\Template\TransportBuilder $transportBuilder,
        \Magento\Framework\Translate\Inline\StateInterface $inlineTranslation,
        \Magento\Framework\App\Config\ScopeConfigInterface $scopeConfig,
        \Magento\Store\Model\StoreManagerInterface $storeManager,
        \Magento\Framework\Escaper $escaper,
        \Psr\Log\LoggerInterface $logger,
        \Magento\Framework\Registry $coreRegistry,
        \Magento\Customer\Model\SessionFactory $customerSession,
        \Magento\Framework\Json\Helper\Data $jsonHelper
    ) {
        $this->pageFactory = $pageFactory;
        $this->tradeQuoteFactory = $tradeQuoteFactory;
        $this->tradeQuoteAddressFactory = $tradeQuoteAddressFactory;
        $this->tradeQuoteItemFactory = $tradeQuoteItemFactory;
        $this->tradeQuoteItemCollection = $tradeQuoteItemCollection;
        $this->transportBuilder = $transportBuilder;
        $this->inlineTranslation = $inlineTranslation;
        $this->scopeConfig = $scopeConfig;
        $this->storeManager = $storeManager;
        $this->escaper = $escaper;
        $this->logger = $logger;
        $this->coreRegistry = $coreRegistry;
        $this->customerSession = $customerSession->create();
        $this->jsonHelper = $jsonHelper;
        return parent::__construct($context);
    }

    public function execute()
    {
        $resultPage = $this->resultFactory->create(ResultFactory::TYPE_PAGE);

        $response = $this->resultFactory->create(ResultFactory::TYPE_RAW);
        $response->setHeader('Content-type', 'text/plain');
        
        try {
            if ($this->getRequest()->getParam('item_id')) {

                $itemId = $this->getRequest()->getParam('item_id');
                $quoteItemModel = $this->tradeQuoteItemFactory->create();
                $quoteItemModel->setItemId($itemId);
                $quoteItemModel->delete();

                $response->setContents(
                    $this->jsonHelper->jsonEncode(
                        [
                            'item' => $itemId
                        ]
                    )
                );

                $this->messageManager->addSuccess(__('Item removed from the Quote successfully.'));

                return $response;
            }
                
            
        } catch (\Exception $e) {
            $this->messageManager->addError(__($e->getMessage()));
        }
        $this->_redirect('trade/quote/');
    }
}
