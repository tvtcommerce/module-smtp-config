<?php
declare(strict_types=1);

namespace TVTCommerce\SmtpConfig\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;

/**
 * Provider preset keys — Model\ProviderPresets::get() is keyed by these exact string values
 * (kept as plain untyped constants for PHP 8.1 compatibility; this project's composer.json
 * requires "php": ">=8.1" and typed class constants are a PHP 8.3-only feature).
 *
 * Gmail is listed FIRST and is the default selection (see Model\Config::getProvider()'s
 * fallback) — popular providers, especially Gmail, are deliberately prioritized.
 */
class Provider implements OptionSourceInterface
{
    public const GMAIL = 'gmail';
    public const OUTLOOK365 = 'outlook365';
    public const YAHOO = 'yahoo';
    public const SENDGRID = 'sendgrid';
    public const MAILGUN = 'mailgun';
    public const ZOHO = 'zoho';
    public const AMAZON_SES = 'amazon_ses';
    public const CUSTOM = 'custom';

    public function toOptionArray(): array
    {
        return [
            ['value' => self::GMAIL, 'label' => __('Gmail')],
            ['value' => self::OUTLOOK365, 'label' => __('Outlook / Office 365')],
            ['value' => self::YAHOO, 'label' => __('Yahoo Mail')],
            ['value' => self::SENDGRID, 'label' => __('SendGrid')],
            ['value' => self::MAILGUN, 'label' => __('Mailgun')],
            ['value' => self::ZOHO, 'label' => __('Zoho Mail')],
            ['value' => self::AMAZON_SES, 'label' => __('Amazon SES')],
            ['value' => self::CUSTOM, 'label' => __('Custom / Other')],
        ];
    }
}
