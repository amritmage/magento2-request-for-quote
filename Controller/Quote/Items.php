<?php
namespace Razecode\SimpleQuote\Controller\Quote;

class Items extends \Magento\Customer\Controller\AbstractAccount
{
    protected $pageFactory;

    public function __construct(
        \Magento\Framework\App\Action\Context $context,
        \Magento\Framework\View\Result\PageFactory $pageFactory
    ) {
        $this->pageFactory = $pageFactory;
        return parent::__construct($context);
    }

    public function execute()
    {
        $resultPage = $this->pageFactory->create();
        $resultPage->getConfig()->getTitle()->prepend(__('Trade Quote'));
        return $resultPage;
    }
}
