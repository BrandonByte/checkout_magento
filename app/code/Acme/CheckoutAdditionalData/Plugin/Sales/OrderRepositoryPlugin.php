<?php
/**
 * Copyright © Acme. All rights reserved.
 */
declare(strict_types=1);

namespace Acme\CheckoutAdditionalData\Plugin\Sales;

use Acme\CheckoutAdditionalData\Api\Data\AdditionalDataInterface;
use Magento\Sales\Api\Data\OrderExtensionFactory;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Api\Data\OrderSearchResultInterface;
use Magento\Sales\Api\OrderRepositoryInterface;

/**
 * Maps the `sales_order.acme_additional_data` column to/from the order extension attribute.
 *
 * A plugin is required here: extension attributes on OrderInterface are not hydrated
 * automatically from custom columns by the order repository.
 *
 * Quote -> Order flow: fieldset.xml (sales_convert_quote/to_order) copies the quote column into the
 * order *extension attribute* (Order has no setAcmeAdditionalData() method, so DataObject\Copy targets
 * the extension attribute). OrderService::place() then calls OrderRepository::save(), and beforeSave()
 * below writes it to the `sales_order` column.
 */
class OrderRepositoryPlugin
{
    /**
     * @param OrderExtensionFactory $orderExtensionFactory
     */
    public function __construct(
        private readonly OrderExtensionFactory $orderExtensionFactory
    ) {
    }

    /**
     * Populate extension attribute after loading one order.
     *
     * @param OrderRepositoryInterface $subject
     * @param OrderInterface $order
     * @return OrderInterface
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function afterGet(OrderRepositoryInterface $subject, OrderInterface $order): OrderInterface
    {
        return $this->hydrate($order);
    }

    /**
     * Populate extension attribute after loading an order list.
     *
     * @param OrderRepositoryInterface $subject
     * @param OrderSearchResultInterface $searchResult
     * @return OrderSearchResultInterface
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function afterGetList(
        OrderRepositoryInterface $subject,
        OrderSearchResultInterface $searchResult
    ): OrderSearchResultInterface {
        foreach ($searchResult->getItems() as $order) {
            $this->hydrate($order);
        }
        return $searchResult;
    }

    /**
     * Copy the extension attribute value back to the column before saving (e.g. REST order updates).
     *
     * @param OrderRepositoryInterface $subject
     * @param OrderInterface $order
     * @return array{0: OrderInterface}
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function beforeSave(OrderRepositoryInterface $subject, OrderInterface $order): array
    {
        $extension = $order->getExtensionAttributes();
        if ($extension !== null && $extension->getAcmeAdditionalData() !== null
            && $order instanceof \Magento\Framework\Model\AbstractModel
        ) {
            $order->setData(AdditionalDataInterface::ATTRIBUTE_CODE, $extension->getAcmeAdditionalData());
        }
        return [$order];
    }

    /**
     * Set the extension attribute from the column value.
     *
     * @param OrderInterface $order
     * @return OrderInterface
     */
    private function hydrate(OrderInterface $order): OrderInterface
    {
        if (!$order instanceof \Magento\Framework\Model\AbstractModel) {
            return $order;
        }
        $extension = $order->getExtensionAttributes() ?? $this->orderExtensionFactory->create();
        $value = $order->getData(AdditionalDataInterface::ATTRIBUTE_CODE);
        $extension->setAcmeAdditionalData($value === null ? null : (string)$value);
        $order->setExtensionAttributes($extension);

        return $order;
    }
}
