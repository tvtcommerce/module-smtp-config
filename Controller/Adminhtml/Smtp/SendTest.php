<?php
declare(strict_types=1);

namespace TVTCommerce\SmtpConfig\Controller\Adminhtml\Smtp;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\Area;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Exception\MailException;
use Magento\Framework\Mail\Template\TransportBuilder;
use Magento\Store\Model\StoreManagerInterface;
use Psr\Log\LoggerInterface;

/**
 * Sends a one-off test email via Magento\Framework\Mail\Template\TransportBuilder, which
 * ultimately resolves TransportInterface through the preference declared in etc/di.xml (see
 * Model\Mail\Transport) — so this action exercises the exact same SMTP path real store email
 * (order confirmations, password resets, etc.) uses.
 *
 * Returns JSON rather than a redirect. The "Send Test Email" button lives inline inside the
 * Stores > Configuration section (view/adminhtml/templates/system/config/send_test_button.phtml)
 * and is driven by AJAX (view/adminhtml/web/js/send-test.js) — a plain <form> there would be
 * nested inside Magento's page-wide config-edit-form, which is invalid HTML; browsers flatten
 * nested forms, so a submit button inside one actually submits the OUTER Save Config form
 * instead of ever reaching this controller.
 */
class SendTest extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'TVTCommerce_SmtpConfig::send_test';

    private const TEMPLATE_ID = 'tvt_smtp_config_test_email';

    public function __construct(
        Context $context,
        private readonly TransportBuilder $transportBuilder,
        private readonly StoreManagerInterface $storeManager,
        private readonly LoggerInterface $logger,
        private readonly JsonFactory $resultJsonFactory
    ) {
        parent::__construct($context);
    }

    public function execute(): Json
    {
        $result = $this->resultJsonFactory->create();

        $to = trim((string) $this->getRequest()->getParam('to'));

        if ($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return $result->setData([
                'success' => false,
                'message' => __('Please enter a valid email address.')->render(),
            ]);
        }

        try {
            $store = $this->storeManager->getStore();

            $transport = $this->transportBuilder
                ->setTemplateIdentifier(self::TEMPLATE_ID)
                ->setTemplateOptions([
                    'area' => Area::AREA_ADMINHTML,
                    'store' => $store->getId(),
                ])
                ->setTemplateVars([
                    'store_name' => $store->getName(),
                ])
                ->setFromByScope('general', $store->getId())
                ->addTo($to)
                ->getTransport();

            $transport->sendMessage();

            return $result->setData([
                'success' => true,
                'message' => __('Test email sent to %1.', $to)->render(),
            ]);
        } catch (MailException $e) {
            // This is exactly why Model\Mail\Transport surfaces the real underlying SMTP error
            // instead of Magento's usual generic "Unable to send mail" message — so this response
            // actually tells the admin what's wrong (bad host, port, or credential).
            $this->logger->error('TVTCommerce_SmtpConfig: test email failed', ['message' => $e->getMessage()]);

            return $result->setData(['success' => false, 'message' => $e->getMessage()]);
        } catch (\Throwable $e) {
            $this->logger->error('TVTCommerce_SmtpConfig: test email failed', ['message' => $e->getMessage()]);

            return $result->setData([
                'success' => false,
                'message' => __('Unable to send test email: %1', $e->getMessage())->render(),
            ]);
        }
    }
}
