<?php
declare(strict_types=1);

namespace TVTCommerce\SmtpConfig\Block\Adminhtml\System\Config;

use Magento\Backend\Block\Template\Context;
use Magento\Backend\Model\Auth\Session as AdminSession;
use Magento\Config\Block\System\Config\Form\Field;
use Magento\Framework\Data\Form\Element\AbstractElement;
use Magento\Framework\Data\Form\FormKey;

/**
 * Renders an inline "Send Test Email" form directly inside the SMTP Config section (see
 * etc/adminhtml/system.xml's send_test field, type="button" + frontend_model) — same real
 * Magento core pattern as Magento\PageCache\Block\System\Config\Form\Field\Export (the Varnish
 * "Export VCL" button). The admin enters a recipient and submits without ever leaving
 * Stores > Configuration — no separate admin page/menu section needed for this.
 *
 * Magento\Backend\Block\Template (two levels up the class hierarchy) already declares a
 * non-readonly $formKey property, so the promoted FormKey property below is named
 * $formKeyModel — same fix already applied elsewhere in the TVT Commerce modules (e.g.
 * module-ai-copilot's Block\Adminhtml\Copilot\Panel).
 */
class SendTestButton extends Field
{
    protected $_template = 'TVTCommerce_SmtpConfig::system/config/send_test_button.phtml';

    public function __construct(
        Context $context,
        private readonly AdminSession $adminSession,
        private readonly FormKey $formKeyModel,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    /**
     * @inheritdoc
     */
    protected function _getElementHtml(AbstractElement $element): string
    {
        return $this->toHtml();
    }

    /**
     * Capital "T" matches Controller\Adminhtml\Smtp\SendTest.php's class name — Magento's
     * URL-to-controller resolution only auto-uppercases the segment's first letter, so
     * "sendtest" (all lowercase) would 404 on a case-sensitive server.
     */
    public function getSendTestUrl(): string
    {
        return $this->getUrl('tvt_smtp/smtp/sendTest');
    }

    public function getFormKey(): string
    {
        return $this->formKeyModel->getFormKey();
    }

    /**
     * Defaults the "send test email to" field to the currently logged-in admin's own email.
     */
    public function getDefaultRecipientEmail(): string
    {
        $user = $this->adminSession->getUser();

        return $user !== null ? (string) $user->getEmail() : '';
    }
}
