<?php
declare(strict_types=1);

namespace TVTCommerce\SmtpConfig\Tests\Unit\Model;

use PHPUnit\Framework\TestCase;
use TVTCommerce\SmtpConfig\Model\Config\Source\Provider;
use TVTCommerce\SmtpConfig\Model\ProviderPresets;

final class ProviderPresetsTest extends TestCase
{
    public function testGetReturnsExactGmailPreset(): void
    {
        self::assertSame([
            'host' => 'smtp.gmail.com',
            'port' => 587,
            'encryption' => 'tls',
        ], ProviderPresets::get('gmail'));
    }

    public function testGetReturnsNullForCustomProvider(): void
    {
        self::assertNull(ProviderPresets::get('custom'));
    }

    public function testGetReturnsNullForUnknownProviderKey(): void
    {
        self::assertNull(ProviderPresets::get('this_provider_does_not_exist'));
    }

    public function testAllReturnsNonEmptyArray(): void
    {
        self::assertNotEmpty(ProviderPresets::all());
    }

    /**
     * ProviderPresets is meant to be the single source of truth for provider connection data —
     * every provider the admin can pick from Model\Config\Source\Provider::toOptionArray()
     * (except "custom", which is filled in by hand) must have a matching preset here.
     */
    public function testAllContainsEveryProviderSourceKeyExceptCustom(): void
    {
        $sourceKeys = array_column((new Provider())->toOptionArray(), 'value');
        $expectedKeys = array_values(array_filter(
            $sourceKeys,
            static fn (string $key): bool => $key !== Provider::CUSTOM
        ));

        $presetKeys = array_keys(ProviderPresets::all());

        sort($expectedKeys);
        sort($presetKeys);

        self::assertSame($expectedKeys, $presetKeys);
    }

    public function testCustomKeyIsNotPresentInAll(): void
    {
        self::assertArrayNotHasKey(Provider::CUSTOM, ProviderPresets::all());
    }
}
