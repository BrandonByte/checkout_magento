<?php
/**
 * Copyright © Acme. All rights reserved.
 */
declare(strict_types=1);

namespace Acme\CheckoutAdditionalData\Test\Unit\Model\Queue;

use Acme\CheckoutAdditionalData\Api\Data\OperationInterface;
use Acme\CheckoutAdditionalData\Api\Data\OperationInterfaceFactory;
use Acme\CheckoutAdditionalData\Api\OperationRepositoryInterface;
use Acme\CheckoutAdditionalData\Model\OrderValueReader;
use Acme\CheckoutAdditionalData\Model\Queue\Consumer;
use Acme\CheckoutAdditionalData\Model\Queue\OrderPlacedMessage;
use Acme\CheckoutAdditionalData\Model\Queue\ProcessorInterface;
use Acme\CheckoutAdditionalData\Test\Unit\Double\InMemoryOperation;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Api\OrderRepositoryInterface;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

#[CoversClass(Consumer::class)]
#[AllowMockObjectsWithoutExpectations]
class ConsumerTest extends TestCase
{
    /**
     * @var OperationRepositoryInterface&MockObject
     */
    private OperationRepositoryInterface $repository;

    /**
     * @var OrderRepositoryInterface&Stub
     */
    private OrderRepositoryInterface $orderRepository;

    /**
     * @var ProcessorInterface&MockObject
     */
    private ProcessorInterface $processor;

    /**
     * @var OrderValueReader&Stub
     */
    private OrderValueReader $reader;

    /**
     * @var LoggerInterface&MockObject
     */
    private LoggerInterface $logger;

    /**
     * @var InMemoryOperation
     */
    private InMemoryOperation $newOperation;

    protected function setUp(): void
    {
        $this->repository = $this->createMock(OperationRepositoryInterface::class);
        $this->orderRepository = $this->createStub(OrderRepositoryInterface::class);
        $this->processor = $this->createMock(ProcessorInterface::class);
        $this->reader = $this->createStub(OrderValueReader::class);
        $this->logger = $this->createMock(LoggerInterface::class);
        $this->newOperation = new InMemoryOperation();
    }

    private function createConsumer(): Consumer
    {
        $operationFactory = $this->createStub(OperationInterfaceFactory::class);
        $operationFactory->method('create')->willReturn($this->newOperation);
        $dateTime = $this->createStub(DateTime::class);
        $dateTime->method('gmtDate')->willReturn('2026-11-21 10:00:00');

        return new Consumer(
            $this->repository,
            $operationFactory,
            $this->orderRepository,
            $this->processor,
            $this->reader,
            $dateTime,
            $this->logger
        );
    }

    private function createMessage(
        int $orderId = 5,
        string $increment = '000000005',
        string $value = 'reception'
    ): OrderPlacedMessage {
        return (new OrderPlacedMessage())->setOrderId($orderId)->setIncrementId($increment)->setValue($value);
    }

    private function givenOrder(string $increment = '000000005', ?string $value = 'reception'): OrderInterface
    {
        $order = $this->createStub(OrderInterface::class);
        $order->method('getIncrementId')->willReturn($increment);
        $this->orderRepository->method('get')->willReturn($order);
        $this->reader->method('get')->willReturn($value);
        return $order;
    }

    public function testInvalidMessageIsLoggedAndIgnored(): void
    {
        $this->repository->expects(self::never())->method('save');
        $this->processor->expects(self::never())->method('execute');
        $this->logger->expects(self::once())->method('error')->with('Invalid order placed message received.');

        $this->createConsumer()->process($this->createMessage(0));
    }

    public function testAlreadyCompletedOperationIsSkipped(): void
    {
        $this->repository->method('getByOrderId')->willReturn(
            new InMemoryOperation([OperationInterface::STATUS => OperationInterface::STATUS_COMPLETE])
        );
        $this->repository->expects(self::never())->method('save');
        $this->processor->expects(self::never())->method('execute');
        $this->logger->expects(self::once())->method('info')->with('Operation already processed, message skipped.');

        $this->createConsumer()->process($this->createMessage());
    }

    public function testSuccessfulProcessingCompletesOperation(): void
    {
        $operation = new InMemoryOperation([
            OperationInterface::ORDER_ID => 5,
            OperationInterface::VALUE => 'reception',
        ]);
        $this->repository->method('getByOrderId')->willReturn($operation);
        $this->repository->expects(self::exactly(2))->method('save')->willReturnArgument(0);
        $order = $this->givenOrder();
        $this->processor->expects(self::once())->method('execute')->with($order, $operation);

        $this->createConsumer()->process($this->createMessage());

        self::assertSame(OperationInterface::STATUS_COMPLETE, $operation->getStatus());
        self::assertSame(1, $operation->getAttempts());
        self::assertNull($operation->getErrorMessage());
        self::assertSame('2026-11-21 10:00:00', $operation->getProcessedAt());
    }

    public function testMissingOperationIsCreatedFromMessage(): void
    {
        $this->repository->method('getByOrderId')->willThrowException(new NoSuchEntityException(__('none')));
        $this->repository->method('save')->willReturnArgument(0);
        $this->givenOrder();

        $this->createConsumer()->process($this->createMessage());

        self::assertSame(5, $this->newOperation->getOrderId());
        self::assertSame('reception', $this->newOperation->getValue());
        self::assertSame(OperationInterface::STATUS_COMPLETE, $this->newOperation->getStatus());
    }

    public function testValueMismatchFailsOperationWithoutProcessing(): void
    {
        $operation = new InMemoryOperation([OperationInterface::ORDER_ID => 5]);
        $this->repository->method('getByOrderId')->willReturn($operation);
        $this->repository->method('save')->willReturnArgument(0);
        $this->givenOrder('000000005', 'front_door');
        $this->processor->expects(self::never())->method('execute');
        $this->logger->expects(self::once())->method('error');

        $this->createConsumer()->process($this->createMessage());

        self::assertSame(OperationInterface::STATUS_FAILED, $operation->getStatus());
        self::assertStringContainsString('does not match the order value', (string)$operation->getErrorMessage());
    }

    public function testMissingOrderFailsOperation(): void
    {
        $operation = new InMemoryOperation([OperationInterface::ORDER_ID => 5]);
        $this->repository->method('getByOrderId')->willReturn($operation);
        $this->repository->method('save')->willReturnArgument(0);
        $this->orderRepository->method('get')->willThrowException(new NoSuchEntityException(__('gone')));

        $this->createConsumer()->process($this->createMessage());

        self::assertSame(OperationInterface::STATUS_FAILED, $operation->getStatus());
        self::assertSame('Order "5" does not exist.', $operation->getErrorMessage());
    }

    public function testProcessorExceptionIsRecordedAndRetryCountIncreases(): void
    {
        $operation = new InMemoryOperation([
            OperationInterface::ORDER_ID => 5,
            OperationInterface::STATUS => OperationInterface::STATUS_FAILED,
            OperationInterface::ATTEMPTS => 1,
        ]);
        $this->repository->method('getByOrderId')->willReturn($operation);
        $this->repository->method('save')->willReturnArgument(0);
        $this->givenOrder();
        $this->processor->method('execute')->willThrowException(new \RuntimeException('ERP timeout'));

        $this->createConsumer()->process($this->createMessage());

        self::assertSame(OperationInterface::STATUS_FAILED, $operation->getStatus());
        self::assertSame(2, $operation->getAttempts());
        self::assertSame('ERP timeout', $operation->getErrorMessage());
    }
}
