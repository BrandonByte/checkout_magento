<?php
/**
 * Copyright © Acme. All rights reserved.
 */
declare(strict_types=1);

namespace Acme\CheckoutAdditionalData\Test\Unit\Model;

use Acme\CheckoutAdditionalData\Model\Config;
use Acme\CheckoutAdditionalData\Model\Validator;
use Magento\Framework\Exception\InputException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;

#[CoversClass(Validator::class)]
class ValidatorTest extends TestCase
{
    /**
     * @var Config&Stub
     */
    private Config $config;

    /**
     * @var Validator
     */
    private Validator $validator;

    protected function setUp(): void
    {
        $this->config = $this->createStub(Config::class);
        $this->config->method('getLabel')->willReturn('Delivery instructions');
        $this->config->method('getAllowedValues')->willReturn([
            'front_door' => 'Leave at the front door',
            'reception' => 'Deliver to reception',
        ]);
        $this->validator = new Validator($this->config);
    }

    /**
     * @return array<string, array{0: string|null, 1: string|null}>
     */
    public static function normalizeProvider(): array
    {
        return [
            'null' => [null, null],
            'empty' => ['', null],
            'spaces' => ['   ', null],
            'trimmed' => ['  reception ', 'reception'],
        ];
    }

    #[DataProvider('normalizeProvider')]
    public function testNormalize(?string $raw, ?string $expected): void
    {
        self::assertSame($expected, $this->validator->normalize($raw));
    }

    public function testEmptyValueIsAcceptedWhenNotRequired(): void
    {
        $this->config->method('isRequired')->willReturn(false);

        $this->validator->validate(null, 1);
        $this->validator->validate('  ', 1);
        $this->addToAssertionCount(2);
    }

    public function testEmptyValueIsRejectedWhenRequired(): void
    {
        $this->config->method('isRequired')->willReturn(true);

        $this->expectException(InputException::class);
        $this->expectExceptionMessage('"Delivery instructions" is a required field.');
        $this->validator->validate('', 1);
    }

    public function testAllowedValuePasses(): void
    {
        $this->config->method('isRequired')->willReturn(true);

        $this->validator->validate(' reception ', 1);
        $this->addToAssertionCount(1);
    }

    public function testUnknownValueIsRejected(): void
    {
        $this->expectException(InputException::class);
        $this->expectExceptionMessage('The value "hack" is not allowed for "Delivery instructions".');
        $this->validator->validate('hack', 1);
    }

    public function testTooLongValueIsRejected(): void
    {
        $this->expectException(InputException::class);
        $this->expectExceptionMessage('must not exceed ' . Validator::MAX_LENGTH . ' characters');
        $this->validator->validate(str_repeat('a', Validator::MAX_LENGTH + 1), 1);
    }

    public function testAnyValueIsAcceptedWhenNoAllowedValuesConfigured(): void
    {
        $config = $this->createStub(Config::class);
        $config->method('getAllowedValues')->willReturn([]);

        (new Validator($config))->validate('free_text', 1);
        $this->addToAssertionCount(1);
    }

    public function testGenericLabelIsUsedWhenNoneConfigured(): void
    {
        $config = $this->createStub(Config::class);
        $config->method('getLabel')->willReturn('');
        $config->method('isRequired')->willReturn(true);

        $this->expectExceptionMessage('"Additional information" is a required field.');
        (new Validator($config))->validate(null, 1);
    }
}
