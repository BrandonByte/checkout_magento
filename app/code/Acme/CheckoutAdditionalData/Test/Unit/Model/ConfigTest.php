<?php
/**
 * Copyright © Acme. All rights reserved.
 */
declare(strict_types=1);

namespace Acme\CheckoutAdditionalData\Test\Unit\Model;

use Acme\CheckoutAdditionalData\Model\Config;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Serialize\Serializer\Json;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;

#[CoversClass(Config::class)]
class ConfigTest extends TestCase
{
    /**
     * @var ScopeConfigInterface&Stub
     */
    private ScopeConfigInterface $scopeConfig;

    /**
     * @var Config
     */
    private Config $config;

    protected function setUp(): void
    {
        $this->scopeConfig = $this->createStub(ScopeConfigInterface::class);
        $this->config = new Config($this->scopeConfig, new Json());
    }

    /**
     * @param array<string, bool> $flags
     */
    private function givenFlags(array $flags): void
    {
        $this->scopeConfig->method('isSetFlag')->willReturnCallback(
            static fn (string $path): bool => $flags[$path] ?? false
        );
    }

    /**
     * @return array<string, array{0: bool, 1: bool, 2: bool, 3: bool, 4: bool}>
     */
    public static function flagsProvider(): array
    {
        // module, checkout, required => isCheckoutEnabled, isRequired
        return [
            'all on' => [true, true, true, true, true],
            'module off' => [false, true, true, false, false],
            'checkout off' => [true, false, true, false, false],
            'optional' => [true, true, false, true, false],
        ];
    }

    #[DataProvider('flagsProvider')]
    public function testFlagsDependOnMasterSwitch(
        bool $module,
        bool $checkout,
        bool $required,
        bool $expectedCheckout,
        bool $expectedRequired
    ): void {
        $this->givenFlags([
            Config::XML_PATH_ENABLED => $module,
            Config::XML_PATH_CHECKOUT_ENABLED => $checkout,
            Config::XML_PATH_IS_REQUIRED => $required,
        ]);

        self::assertSame($module, $this->config->isEnabled(1));
        self::assertSame($expectedCheckout, $this->config->isCheckoutEnabled(1));
        self::assertSame($expectedRequired, $this->config->isRequired(1));
    }

    public function testLabelAndHelpMessageAreTrimmed(): void
    {
        $this->scopeConfig->method('getValue')->willReturnMap([
            [Config::XML_PATH_LABEL, 'store', 1, '  Delivery  '],
            [Config::XML_PATH_HELP_MESSAGE, 'store', 1, null],
        ]);

        self::assertSame('Delivery', $this->config->getLabel(1));
        self::assertSame('', $this->config->getHelpMessage(1));
    }

    public function testAllowedValuesAreParsedAndInvalidRowsIgnored(): void
    {
        $scopeConfig = $this->createMock(ScopeConfigInterface::class);
        $config = new Config($scopeConfig, new Json());
        $scopeConfig->expects(self::once())->method('getValue')->willReturn(json_encode([
            '_1' => ['value' => 'front_door', 'label' => 'Front door'],
            '_2' => ['value' => '', 'label' => 'No code'],
            '_3' => ['value' => 'no_label', 'label' => ' '],
            '_4' => ['value' => ' reception ', 'label' => ' Reception '],
        ]));

        $expected = ['front_door' => 'Front door', 'reception' => 'Reception'];
        self::assertSame($expected, $config->getAllowedValues(1));
        // Memoized per store: ScopeConfig is not queried again.
        self::assertSame($expected, $config->getAllowedValues(1));
    }

    public function testInvalidSerializedAllowedValuesReturnEmptyArray(): void
    {
        $this->scopeConfig->method('getValue')->willReturn('{not json');

        self::assertSame([], $this->config->getAllowedValues(1));
    }
}
