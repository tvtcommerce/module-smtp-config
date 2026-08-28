<?php
declare(strict_types=1);

namespace TVTCommerce\SmtpConfig\Model;

/**
 * Single source of truth for provider preset connection data (host/port/encryption) — keyed by
 * the same string values as Model\Config\Source\Provider's constants (GMAIL, OUTLOOK365, ...).
 * Plain string literals are used as array keys here rather than referencing Provider::GMAIL
 * etc. directly, so this class stays what it's meant to be: pure, dependency-free PHP (no
 * constructor, no Magento dependency at all) — fully unit-testable without a Magento bootstrap,
 * same pattern as module-ai-merchandiser/Model/Generator/*Calculator.php.
 *
 * Nothing else — including the admin JS preset auto-fill
 * (Block\Adminhtml\System\Config\PresetData / view/adminhtml/web/js/preset-autofill.js) —
 * hardcodes these host/port/encryption values a second time; the JS module receives this exact
 * data serialized as JSON via PresetData::getPresetsJson().
 */
final class ProviderPresets
{
    /**
     * @var array<string, array{host: string, port: int, encryption: string}>
     */
    private const PRESETS = [
        'gmail' => [
            'host' => 'smtp.gmail.com',
            'port' => 587,
            'encryption' => 'tls',
        ],
        'outlook365' => [
            'host' => 'smtp.office365.com',
            'port' => 587,
            'encryption' => 'tls',
        ],
        'yahoo' => [
            'host' => 'smtp.mail.yahoo.com',
            'port' => 587,
            'encryption' => 'tls',
        ],
        // SendGrid's username is literally the string "apikey", not an email address — the
        // password field holds the actual API key. (Nothing to encode here since username/
        // password aren't part of the preset — see Model\Config::getUsername()/getPassword().)
        'sendgrid' => [
            'host' => 'smtp.sendgrid.net',
            'port' => 587,
            'encryption' => 'tls',
        ],
        'mailgun' => [
            'host' => 'smtp.mailgun.org',
            'port' => 587,
            'encryption' => 'tls',
        ],
        'zoho' => [
            'host' => 'smtp.zoho.com',
            'port' => 587,
            'encryption' => 'tls',
        ],
        // SES's hostname is region-specific — this defaults to us-east-1, the admin must edit
        // the Host field manually if using a different AWS region. There is deliberately no
        // "custom" entry below since region can't be guessed either.
        'amazon_ses' => [
            'host' => 'email-smtp.us-east-1.amazonaws.com',
            'port' => 587,
            'encryption' => 'tls',
        ],
        // 'custom' has no entry — the admin fills every field by hand.
    ];

    /**
     * @return array{host: string, port: int, encryption: string}|null
     */
    public static function get(string $providerKey): ?array
    {
        return self::PRESETS[$providerKey] ?? null;
    }

    /**
     * @return array<string, array{host: string, port: int, encryption: string}>
     */
    public static function all(): array
    {
        return self::PRESETS;
    }
}
