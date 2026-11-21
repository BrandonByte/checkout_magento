<?php
/**
 * Copyright © Acme. All rights reserved.
 */
declare(strict_types=1);

namespace Acme\CheckoutAdditionalData\Api;

use Acme\CheckoutAdditionalData\Api\Data\OperationInterface;
use Acme\CheckoutAdditionalData\Api\Data\OperationSearchResultsInterface;
use Magento\Framework\Api\SearchCriteriaInterface;

/**
 * Persistence of asynchronous operations.
 *
 * @api
 */
interface OperationRepositoryInterface
{
    /**
     * Save an operation.
     *
     * @param \Acme\CheckoutAdditionalData\Api\Data\OperationInterface $operation
     * @return \Acme\CheckoutAdditionalData\Api\Data\OperationInterface
     * @throws \Magento\Framework\Exception\CouldNotSaveException
     * @throws \Magento\Framework\Exception\AlreadyExistsException
     */
    public function save(OperationInterface $operation): OperationInterface;

    /**
     * Get an operation by id.
     *
     * @param int $operationId
     * @return \Acme\CheckoutAdditionalData\Api\Data\OperationInterface
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     */
    public function getById(int $operationId): OperationInterface;

    /**
     * Get the operation of an order.
     *
     * @param int $orderId
     * @return \Acme\CheckoutAdditionalData\Api\Data\OperationInterface
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     */
    public function getByOrderId(int $orderId): OperationInterface;

    /**
     * Search operations.
     *
     * @param \Magento\Framework\Api\SearchCriteriaInterface $searchCriteria
     * @return \Acme\CheckoutAdditionalData\Api\Data\OperationSearchResultsInterface
     */
    public function getList(SearchCriteriaInterface $searchCriteria): OperationSearchResultsInterface;

    /**
     * Delete an operation.
     *
     * @param \Acme\CheckoutAdditionalData\Api\Data\OperationInterface $operation
     * @return bool
     * @throws \Magento\Framework\Exception\CouldNotDeleteException
     */
    public function delete(OperationInterface $operation): bool;
}
