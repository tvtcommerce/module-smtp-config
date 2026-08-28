<?php
declare(strict_types=1);

namespace TVTCommerce\SmtpConfig\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Encryption\EncryptorInterface;
use Magento\Store\Model\ScopeInterface;

class Config
{
    private const PREFIX = 'tvtcommerce_smtp';
    private const DEFAULT_PROVIDER = 'gmail';
    private const DEFAULT_PORT = 587;
    private const DEFAULT_ENCRYPTION = 'tls';

    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly EncryptorInterface $encryptor
    ) {
    }

    public function isEnabled(): bool
    {
        return $this->scopeConfig->isSetFlag(
            self::PREFIX . '/general/enabled',
            ScopeInterface::SCOPE_STORE
        );
    }

    public function getProvider(): string
    {
        return (string) $this->get('general/provider') ?: self::DEFAULT_PROVIDER;
    }

    public function getHost(): string
    {
        return (string) $this->get('general/host');
    }

    public function getPort(): int
    {
        $configured = (int) $this->get('general/port');

        return $configured > 0 ? $configured : self::DEFAULT_PORT;
    }

    /**
     * Unlike getProvider()/getPort(), an empty string is a legitimate, explicit configured
     * value here (the "None" option — see Model\Config\Source\Encryption) and must NOT be
     * coerced back to the default. Only a genuinely unset value (scopeConfig returns null —
     * no row saved yet) falls back to 'tls'.
     */
    public function getEncryption(): string
    {
        $value = $this->get('general/encryption');

        return $value === null ? self::DEFAULT_ENCRYPTION : (string) $value;
    }

    public function getUsername(): string
    {
        return (string) $this->get('general/username');
    }

    public function getPassword(): string
    {
        return $this->decryptIfNeeded((string) $this->get('general/password'));
    }

    private function get(string $path): mixed
    {
        return $this->scopeConfig->getValue(
            self::PREFIX . '/' . $path,
            ScopeInterface::SCOPE_STORE
        );
    }

    private function decryptIfNeeded(string $value): string
    {
        if ($value === '') {
            return '';
        }
        try {
            return $this->encryptor->decrypt($value);
        } catch (\Throwable) {
            return $value;
        }
    }
}
