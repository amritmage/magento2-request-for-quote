<?php
namespace Razecode\SimpleQuote\Controller\Adminhtml\Quote;

use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Exception\InputException;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Razecode\SimpleQuote\Model\TradeQuoteFactory;
use Psr\Log\LoggerInterface;
use Magento\Framework\Mail\Template\TransportBuilder;
use Magento\Framework\Translate\Inline\StateInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Framework\Escaper;
use Magento\Sales\Model\Order\Email\Container\OrderIdentity;
use Magento\Payment\Helper\Data as PaymentHelper;
use Magento\Sales\Model\Order\Address\Renderer;
use Razecode\SimpleQuote\Model\Source\QuoteStatus;
use Razecode\SimpleQuote\Model\TradeQuote;

class ApproveQuote extends \Magento\Backend\App\Action
{
    const ADMIN_RESOURCE = 'Razecode_SimpleQuote::trade_quote_requests';

    const XML_PATH_EMAIL_SENDER = 'trans_email/ident_general/email';
    const XML_PATH_NAME_SENDER = 'trans_email/ident_general/name';
    const XML_PATH_DELIVERED_TEMPLATE = 'orderstatus/configuration/delivered_email_template';
    const XML_PATH_DELIVERED_STATUS = 'orderstatus/configuration/delivered';

    /**
     * @var \Psr\Log\LoggerInterface
     */
    protected $logger;

    public function __construct(
        \Magento\Backend\App\Action\Context $context,
        TradeQuoteFactory $tradeQuoteFactory,
        LoggerInterface $logger,
        TransportBuilder $transportBuilder,
        StateInterface $inlineTranslation,
        ScopeConfigInterface $scopeConfig,
        StoreManagerInterface $storeManager,
        Escaper $escaper,
        OrderIdentity $identityContainer,
        PaymentHelper $paymentHelper,
        Renderer $addressRenderer
    ) {
        parent::__construct($context);
        $this->tradeQuoteFactory = $tradeQuoteFactory;
        $this->logger = $logger;
        $this->transportBuilder = $transportBuilder;
        $this->inlineTranslation = $inlineTranslation;
        $this->scopeConfig = $scopeConfig;
        $this->storeManager = $storeManager;
        $this->escaper = $escaper;
        $this->identityContainer = $identityContainer;
        $this->paymentHelper = $paymentHelper;
        $this->addressRenderer = $addressRenderer;
    }

    public function execute()
    {
        try {

            $quote = $this->initQuote();
            $quote->setStatus(QuoteStatus::STATE_QUOTED);
            $quote->setQuoteType(TradeQuote::TYPE_QUOTE);
            $quote->save();

            //$this->sendMailToCustomer($quote);

            $this->messageManager->addSuccessMessage(__('Quote Status has been changed to Approved'));

        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
            return $this->resultRedirectFactory->create()->setPath('trade/*/');
        }

        return $this->resultRedirectFactory->create()->setPath(
            'trade/quote/viewrequest',
            [
                'id' => $quote->getEntityId(),
            ]
        );
        
    }

    private function initQuote()
    {
        $quoteId = $this->getRequest()->getParam('quote_id');
        try {
            $quote = $this->tradeQuoteFactory->create()->load($quoteId);
        } catch (NoSuchEntityException|InputException $e) {
            $this->messageManager->addErrorMessage(__('This quote no longer exists.'));
            $this->_actionFlag->set('', self::FLAG_NO_DISPATCH, true);
            throw $e;
        }

        return $quote;
    }

    public function sendMailToCustomer($quote)
    {
        try{
            $error = false;
            $storeScope = \Magento\Store\Model\ScopeInterface::SCOPE_STORE;

            $shipping_address = $quote->getShippingAddress();
            $ship_email = $shipping_address->getEmail();
            
            $storeId =  $this->storeManager->getStore()->getId();

            $sender = [
                'name' => $this->scopeConfig->getValue(self::XML_PATH_NAME_SENDER, $storeScope),
                'email' => $this->scopeConfig->getValue(self::XML_PATH_EMAIL_SENDER, $storeScope)
            ];

            $sendEmailTo = '';
            $sendEmailCc = '';

            $sendEmailTo = $ship_email;
            $getEmailTemplateId = $this->scopeConfig->getValue(self::XML_PATH_DELIVERED_TEMPLATE, $storeScope);

            $vars = [
                'quote' => $quote,
                'quote_id' => $quote->getId(),
                'billing' => $quote->getBillingAddress(),
                'payment_html' => $this->getPaymentHtml($quote),
                'store' => $quote->getStore(),
                'formattedShippingAddress' => $this->getFormattedShippingAddress($quote),
                'formattedBillingAddress' => $this->getFormattedBillingAddress($quote),
                'created_at_formatted' => $quote->getCreatedAtFormatted(2),
                'quote_data' => [
                    'customer_name' => $quote->getCustomerName(),
                    'is_not_virtual' => $quote->getIsNotVirtual(),
                    'email_customer_note' => $quote->getEmailCustomerNote(),
                    'frontend_status_label' => $quote->getFrontendStatusLabel()
                ]
            ];

            $this->transportBuilder
                    ->setTemplateIdentifier($getEmailTemplateId)
                    ->setTemplateOptions(['area' => 'frontend', 'store' => $storeId])
                    ->setTemplateVars($vars)
                    ->setFrom($sender)
                    ->addTo($this->escaper->escapeHtml($sendEmailTo))
            ;

            if (isset($sendEmailCc) && $sendEmailCc != '') {
                $this->transportBuilder
                    ->addCc($this->escaper->escapeHtml($sendEmailCc))
                ;
            }

            $transport = $this->transportBuilder->getTransport();
            $transport->sendMessage();

            return true;

        } catch (\Exception $e) {
            $this->messageManager->addErrorMessage(__($e->getMessage()));
        }
    }

    protected function getPaymentHtml($order)
    {
        return $this->paymentHelper->getInfoBlockHtml(
            $order->getPayment(),
            $this->identityContainer->getStore()->getStoreId()
        );
    }

    /**
     * Render shipping address into html.
     *
     * @param Order $order
     * @return string|null
     */
    protected function getFormattedShippingAddress($order)
    {
        return $order->getIsVirtual()
            ? null
            : $this->addressRenderer->format($order->getShippingAddress(), 'html');
    }

    /**
     * Render billing address into html.
     *
     * @param Order $order
     * @return string|null
     */
    protected function getFormattedBillingAddress($order)
    {
        return $this->addressRenderer->format($order->getBillingAddress(), 'html');
    }
}