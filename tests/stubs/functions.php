<?php
/**
 * Minimal stand-in for Magento's global __() translation helper (see tests/bootstrap.php).
 * Model\Config\Source\Provider and Model\Config\Source\Encryption call __() to build option
 * labels; this isolated unit-test environment has no magento/framework package installed (see
 * tests/composer.json), so __() doesn't exist without this stub. Real Magento's __() returns a
 * Magento\Framework\Phrase object; this stub returns the raw string instead — sufficient here
 * since ProviderPresetsTest only reads the 'value' column of Provider::toOptionArray(), never
 * the 'label' column.
 */

if (!function_exists('__')) {
    function __($text, ...$args)
    {
        return $text;
    }
}
