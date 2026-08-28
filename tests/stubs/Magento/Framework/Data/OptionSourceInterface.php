<?php
/**
 * Minimal stand-in for Magento\Framework\Data\OptionSourceInterface, loaded only in this
 * isolated unit-test environment (see tests/bootstrap.php), which deliberately has no
 * magento/framework package installed (see tests/composer.json's description — avoids needing
 * repo.magento.com credentials to unit-test plain-PHP classes). Model\Config\Source\Provider
 * implements this interface; ProviderPresetsTest cross-checks Model\ProviderPresets::all()
 * against Provider::toOptionArray() to prove there's a single source of truth for provider
 * keys. Signature must stay in sync with the real interface.
 */

namespace Magento\Framework\Data;

interface OptionSourceInterface
{
    /**
     * @return array
     */
    public function toOptionArray();
}
