<?php
/**
 * Copyright © Acme. All rights reserved.
 */
declare(strict_types=1);

namespace Acme\CheckoutAdditionalData\ViewModel\Order;

use Acme\CheckoutAdditionalData\Api\Data\AdditionalDataInterface;
use Acme\CheckoutAdditionalData\Model\AdditionalDataBuilder;
use Acme\CheckoutAdditionalData\Model\OrderValueReader;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Exception\InputException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Api\OrderRepositoryInterface;

/**
 * Presentation data for the "Checkout Additional Data" box on the admin order view.
 */
class AdditionalData implements ArgumentInterface
{
    /**
     * @var AdditionalDataInterface|null
     */
    private ?AdditionalDataInterface $data = null;

    /**
     * @var bool
     */
    private bool $resolved = false;

    /**
     * @param RequestInterface $request
     * @param OrderRepositoryInterface $orderRepository
     * @param AdditionalDataBuilder $builder
     * @param OrderValueReader $orderValueReader
     */
    public function __construct(
        private readonly RequestInterface $request,
        private readonly OrderRepositoryInterface $orderRepository,
        private readonly AdditionalDataBuilder $builder,
        private readonly OrderValueReader $orderValueReader
    ) {
    }

    /**
     * Whether the current order has additional data to show.
     *
     * @return bool
     */
    public function hasData(): bool
    {
        return $this->getData()?->getValue() !== null;
    }

    /**
     * Field label (falls back to a generic title).
     *
     * @return string
     */
    public function getFieldLabel(): string
    {
        return $this->getData()?->getFieldLabel() ?: (string)__('Additional Information');
    }

    /**
     * Human readable value (label of the stored code).
     *
     * @return string
     */
    public function getValueLabel(): string
    {
        return (string)$this->getData()?->getValueLabel();
    }

    /**
     * Stored code.
     *
     * @return string
     */
    public function getValue(): string
    {
        return (string)$this->getData()?->getValue();
    }

    /**
     * Resolve the order from the request and build the DTO once.
     *
     * @return AdditionalDataInterface|null
     */
    private function getData(): ?AdditionalDataInterface
    {
        if ($this->resolved) {
            return $this->data;
        }

        $this->resolved = true;
        $orderId = (int)$this->request->getParam('order_id');
        if ($orderId <= 0) {
            return null;
        }

        try {
            $order = $this->orderRepository->get($orderId);
        } catch (NoSuchEntityException | InputException) {
            return null;
        }

        $value = $this->orderValueReader->get($order);

        return $this->data = $this->builder->build($value, $this->getStoreId($order));
    }

    /**
     * Store id of the order.
     *
     * @param OrderInterface $order
     * @return int|null
     */
    private function getStoreId(OrderInterface $order): ?int
    {
        $storeId = $order->getStoreId();
        return $storeId === null ? null : (int)$storeId;
    }
}
