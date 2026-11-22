<?php
/**
 * Copyright © Acme. All rights reserved.
 */
declare(strict_types=1);

namespace Acme\CheckoutAdditionalData\Model;

use Acme\CheckoutAdditionalData\Api\Data\OperationInterface;
use Acme\CheckoutAdditionalData\Api\Data\OperationSearchResultsInterface;
use Acme\CheckoutAdditionalData\Api\Data\OperationSearchResultsInterfaceFactory;
use Acme\CheckoutAdditionalData\Api\OperationRepositoryInterface;
use Acme\CheckoutAdditionalData\Model\ResourceModel\Operation as OperationResource;
use Acme\CheckoutAdditionalData\Model\ResourceModel\Operation\CollectionFactory;
use Magento\Framework\Api\SearchCriteria\CollectionProcessorInterface;
use Magento\Framework\Api\SearchCriteriaInterface;
use Magento\Framework\Exception\AlreadyExistsException;
use Magento\Framework\Exception\CouldNotDeleteException;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Persists operations through the resource model; search via SearchCriteria + CollectionProcessor.
 */
class OperationRepository implements OperationRepositoryInterface
{
    /**
     * @param OperationResource $resource
     * @param OperationFactory $operationFactory
     * @param CollectionFactory $collectionFactory
     * @param OperationSearchResultsInterfaceFactory $searchResultsFactory
     * @param CollectionProcessorInterface $collectionProcessor
     */
    public function __construct(
        private readonly OperationResource $resource,
        private readonly OperationFactory $operationFactory,
        private readonly CollectionFactory $collectionFactory,
        private readonly OperationSearchResultsInterfaceFactory $searchResultsFactory,
        private readonly CollectionProcessorInterface $collectionProcessor
    ) {
    }

    /**
     * @inheritDoc
     */
    public function save(OperationInterface $operation): OperationInterface
    {
        try {
            /** @var Operation $operation */
            $this->resource->save($operation);
        } catch (AlreadyExistsException $e) {
            throw $e;
        } catch (\Exception $e) {
            throw new CouldNotSaveException(__('Could not save the operation: %1', $e->getMessage()), $e);
        }

        return $operation;
    }

    /**
     * @inheritDoc
     */
    public function getById(int $operationId): OperationInterface
    {
        $operation = $this->operationFactory->create();
        $this->resource->load($operation, $operationId);
        if (!$operation->getOperationId()) {
            throw new NoSuchEntityException(__('The operation with ID "%1" does not exist.', $operationId));
        }

        return $operation;
    }

    /**
     * @inheritDoc
     */
    public function getByOrderId(int $orderId): OperationInterface
    {
        $operation = $this->operationFactory->create();
        $this->resource->load($operation, $orderId, OperationInterface::ORDER_ID);
        if (!$operation->getOperationId()) {
            throw new NoSuchEntityException(__('No operation exists for order ID "%1".', $orderId));
        }

        return $operation;
    }

    /**
     * @inheritDoc
     */
    public function getList(SearchCriteriaInterface $searchCriteria): OperationSearchResultsInterface
    {
        $collection = $this->collectionFactory->create();
        $this->collectionProcessor->process($searchCriteria, $collection);

        /** @var OperationSearchResultsInterface $searchResults */
        $searchResults = $this->searchResultsFactory->create();
        $searchResults->setSearchCriteria($searchCriteria);
        /** @var OperationInterface[] $items */
        $items = $collection->getItems();
        $searchResults->setItems($items);
        $searchResults->setTotalCount($collection->getSize());

        return $searchResults;
    }

    /**
     * @inheritDoc
     */
    public function delete(OperationInterface $operation): bool
    {
        try {
            /** @var Operation $operation */
            $this->resource->delete($operation);
        } catch (\Exception $e) {
            throw new CouldNotDeleteException(__('Could not delete the operation: %1', $e->getMessage()), $e);
        }

        return true;
    }
}
