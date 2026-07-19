<?php
namespace Razecode\SimpleQuote\Controller\Quote;

use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultFactory;
use Razecode\SimpleQuote\Model\Source\QuoteStatus;

class DeleteQuoteItem extends \Magento\Customer\Controller\AbstractAccount implements HttpPostActionInterface
{
    protected $pageFactory;
    protected $tradeQuoteFactory;
    protected $tradeQuoteItemFactory;
    protected $customerSession;
    protected $jsonHelper;

    public function __construct(
        \Magento\Framework\App\Action\Context $context,
        \Magento\Framework\View\Result\PageFactory $pageFactory,
        \Razecode\SimpleQuote\Model\TradeQuoteFactory $tradeQuoteFactory,
        \Razecode\SimpleQuote\Model\TradeQuoteItemFactory $tradeQuoteItemFactory,
        \Magento\Customer\Model\SessionFactory $customerSession,
        \Magento\Framework\Json\Helper\Data $jsonHelper
    ) {
        $this->pageFactory = $pageFactory;
        $this->tradeQuoteFactory = $tradeQuoteFactory;
        $this->tradeQuoteItemFactory = $tradeQuoteItemFactory;
        $this->customerSession = $customerSession->create();
        $this->jsonHelper = $jsonHelper;
        return parent::__construct($context);
    }

    public function execute()
    {
        $response = $this->resultFactory->create(ResultFactory::TYPE_RAW);
        $response->setHeader('Content-type', 'text/plain');

        try {
            $itemId = (int)$this->getRequest()->getParam('item_id');
            if (!$itemId) {
                return $this->resultRedirectFactory->create()->setPath('trade/quote');
            }

            $quoteItemModel = $this->tradeQuoteItemFactory->create()->load($itemId);
            if (!$quoteItemModel->getId()) {
                $this->messageManager->addErrorMessage(__('Quote item no longer exists.'));
                return $this->resultRedirectFactory->create()->setPath('trade/quote');
            }

            $quote = $this->tradeQuoteFactory->create()->load($quoteItemModel->getQuoteId());
            if (!$quote->getId()
                || (int)$quote->getCustomerId() !== (int)$this->customerSession->getId()
                || (int)$quote->getStatus() !== QuoteStatus::STATE_INCOMPLETE
            ) {
                $this->messageManager->addErrorMessage(__('Please select an appropriate quote.'));
                return $this->resultRedirectFactory->create()->setPath('trade/quote');
            }

            $quoteItemModel->delete();

            $response->setContents(
                $this->jsonHelper->jsonEncode(
                    [
                        'item' => $itemId
                    ]
                )
            );

            $this->messageManager->addSuccessMessage(__('Item removed from the Quote successfully.'));

            return $response;
        } catch (\Exception $e) {
            $this->messageManager->addErrorMessage(__($e->getMessage()));
        }

        return $this->resultRedirectFactory->create()->setPath('trade/quote');
    }
}
