<?php
/**
 * Copyright © Acme. All rights reserved.
 */
declare(strict_types=1);

namespace Acme\CheckoutAdditionalData\Test\Unit\Model\Config\Backend;

use Acme\CheckoutAdditionalData\Model\Config\Backend\AllowedValues;
use Magento\Framework\Exception\ValidatorException;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Framework\TestFramework\Unit\Helper\ObjectManager;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(AllowedValues::class)]
#[AllowMockObjectsWithoutExpectations]
class AllowedValuesTest extends TestCase
{
    /**
     * @param array<int|string, mixed> $rows
     */
    private function createModel(array $rows): AllowedValues
    {
        /** @var AllowedValues $model */
        $model = (new ObjectManager($this))->getObject(AllowedValues::class, ['serializer' => new Json()]);
        $model->setData('value', $rows);
        return $model;
    }

    /**
     * @return array<string, array{0: array<mixed>, 1: string}>
     */
    public static function invalidRowsProvider(): array
    {
        return [
            'uppercase code' => [[['value' => 'Bad', 'label' => 'x']], 'Invalid code "Bad"'],
            'starts with digit' => [[['value' => '1abc', 'label' => 'x']], 'Invalid code "1abc"'],
            'empty label' => [[['value' => 'ok', 'label' => ' ']], 'Label is required for code "ok"'],
            'duplicated' => [
                [['value' => 'a_1', 'label' => 'x'], ['value' => 'a_1', 'label' => 'y']],
                'Duplicated code "a_1"',
            ],
        ];
    }

    /**
     * @param array<int|string, mixed> $rows
     */
    #[DataProvider('invalidRowsProvider')]
    public function testInvalidRowsAreRejected(array $rows, string $message): void
    {
        $this->expectException(ValidatorException::class);
        $this->expectExceptionMessage($message);
        $this->createModel($rows)->beforeSave();
    }

    public function testValidRowsAreTrimmedAndSerialized(): void
    {
        $model = $this->createModel([
            '_1' => ['value' => ' front_door ', 'label' => ' Front door '],
            '__empty' => '',
        ]);

        $model->beforeSave();

        self::assertSame(
            ['_1' => ['value' => 'front_door', 'label' => 'Front door']],
            json_decode((string)$model->getValue(), true)
        );
    }
}
