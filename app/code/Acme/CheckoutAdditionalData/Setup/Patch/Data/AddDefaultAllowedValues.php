<?php
/**
 * Copyright © Acme. All rights reserved.
 */
declare(strict_types=1);

namespace Acme\CheckoutAdditionalData\Setup\Patch\Data;

use Acme\CheckoutAdditionalData\Model\Config;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\Config\Storage\WriterInterface;
use Magento\Framework\Serialize\SerializerInterface;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;

/**
 * Seeds a sensible default list of "Available Values" so the feature works out of the box.
 * Existing merchant configuration is never overwritten.
 */
class AddDefaultAllowedValues implements DataPatchInterface
{
    /**
     * @var array<int, array{value: string, label: string}>
     */
    private const DEFAULT_VALUES = [
        ['value' => 'front_door', 'label' => 'Leave at the front door'],
        ['value' => 'reception', 'label' => 'Deliver to reception / concierge'],
        ['value' => 'call_before', 'label' => 'Call me before delivery'],
    ];

    /**
     * @param ModuleDataSetupInterface $moduleDataSetup
     * @param WriterInterface $configWriter
     * @param SerializerInterface $serializer
     */
    public function __construct(
        private readonly ModuleDataSetupInterface $moduleDataSetup,
        private readonly WriterInterface $configWriter,
        private readonly SerializerInterface $serializer
    ) {
    }

    /**
     * @inheritDoc
     */
    public function apply(): self
    {
        $connection = $this->moduleDataSetup->getConnection();
        $select = $connection->select()
            ->from($this->moduleDataSetup->getTable('core_config_data'), ['config_id'])
            ->where('path = ?', Config::XML_PATH_ALLOWED_VALUES)
            ->limit(1);

        if ($connection->fetchOne($select)) {
            return $this;
        }

        $rows = [];
        foreach (self::DEFAULT_VALUES as $index => $row) {
            $rows['_default_' . $index] = $row;
        }

        $this->configWriter->save(
            Config::XML_PATH_ALLOWED_VALUES,
            $this->serializer->serialize($rows),
            ScopeConfigInterface::SCOPE_TYPE_DEFAULT,
            0
        );

        return $this;
    }

    /**
     * @inheritDoc
     */
    public static function getDependencies(): array
    {
        return [];
    }

    /**
     * @inheritDoc
     */
    public function getAliases(): array
    {
        return [];
    }
}
