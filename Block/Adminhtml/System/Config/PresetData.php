<?php
declare(strict_types=1);

namespace TVTCommerce\SmtpConfig\Block\Adminhtml\System\Config;

use Magento\Framework\View\Element\Template;
use TVTCommerce\SmtpConfig\Model\ProviderPresets;

/**
 * Renders the text/x-magento-init block that feeds Model\ProviderPresets::all() to
 * view/adminhtml/web/js/preset-autofill.js (see view/adminhtml/layout/adminhtml_system_config_edit.xml
 * — that layout handle is shared by every Stores > Configuration section, not just this
 * module's own; the JS module is a no-op on any page where the SMTP fields don't exist).
 */
class PresetData extends Template
{
    public function getPresetsJson(): string
    {
        return json_encode(ProviderPresets::all(), JSON_HEX_QUOT | JSON_HEX_APOS);
    }
}
