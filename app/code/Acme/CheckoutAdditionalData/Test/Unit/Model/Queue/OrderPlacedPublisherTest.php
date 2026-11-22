<?php
/**
 * Copyright © Acme. All rights reserved.
 */
declare(strict_types=1);

namespace Acme\CheckoutAdditionalData\Test\Unit\Model\Queue;

use Acme\CheckoutAdditionalData\Api\Data\OperationInterface;
use Acme\CheckoutAdditionalData\Api\Data\OperationInterfaceFactory;
use Acme\CheckoutAdditionalData\Api\Data\OrderPlacedMessageInterface;
use Acme\CheckoutAdditionalData\Api\Data\OrderPlacedMessageInterfaceFactory;
use Acme\CheckoutAdditionalData\Api\OperationRepositoryInterface;
use Acme\CheckoutAdditionalData\Model\Config;
use Acme\CheckoutAdditionalData\Model\OrderValueReader;
use Acme\CheckoutAdditionalData\Model\Queue\OrderPlacedMessage;
use Acme\CheckoutAdditionalData\Model\Queue\OrderPlacedPublisher;
use Acme\CheckoutAdditionalData\Test\Unit\Double\InMemoryOperation;
use Magento\Framework\Exception\AlreadyExistsException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\MessageQueue\PublisherInterface;
use Magento\Sales\Api\Data\OrderInterface;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

#[CoversClass(OrderPlacedPublisher::class)]
#[AllowMockObjectsWithoutExpectations]
class OrderPlacedPublisherTest extends TestCase
{
    /**
     * @var Config&Stub
     */
    private Config $config;

    /**
     * @var PublisherInterface&MockObject
     */
    private PublisherInterface $publisher;

    /**
     * @var OperationRepositoryInterface&MockObject
     */
    private OperationRepositoryInterface $repository;

    /**
     * @var OrderValueReader&Stub
     */
    private OrderValueReader $reader;

    /**
     * @var InMemoryOperation
     */
    private InMemoryOperation $operation;

    protected function setUp(): void
    {
        $this->config = $this->createStub(Config::class);
        $this->publisher = $this->createMock(PublisherInterface::class);
        $this->repository = $this->createMock(OperationRepositoryInterface::class);
        $this->reader = $this->createStub(OrderValueReader::class);
        $this->operation = new InMemoryOperation();
    }

    private function createPublisher(): OrderPlacedPublisher
    {
        $operationFactory = $this->createStub(OperationInterfaceFactory::class);
        $operationFactory->method('create')->willReturn($this->operation);
        $messageFactory = $this->createStub(OrderPlacedMessageInterfaceFactory::class);
        $messageFactory->method('create')->willReturnCallback(static fn () => new OrderPlacedMessage());

        return new OrderPlacedPublisher(
            $this->config,
            $this->publisher,
            $this->repository,
            $operationFactory,
            $messageFactory,
            $this->reader,
            $this->createStub(LoggerInterface::class)
        );
    }

    private function createOrder(int $id = 5): OrderInterface
    {
        $order = $this->createStub(OrderInterface::class);
        $order->method('getEntityId')->willReturn($id);
        $order->method('getIncrementId')->willReturn('000000005');
        $order->method('getStoreId')->willReturn(1);
        return $order;
    }

    private function givenNoExistingOperation(): void
    {
        $this->repository->method('getByOrderId')->willThrowException(new NoSuchEntityException(__('none')));
    }

    public function testNothingIsPublishedWhenModuleDisabled(): void
    {
        $this->config->method('isEnabled')->willReturn(false);
        $this->reader->method('get')->willReturn('reception');
        $this->publisher->expects(self::never())->method('publish');
        $this->repository->expects(self::never())->method('save');

        self::assertFalse($this->createPublisher()->publish($this->createOrder()));
    }

    public function testNothingIsPublishedWhenOrderHasNoValue(): void
    {
        $this->config->method('isEnabled')->willReturn(true);
        $this->reader->method('get')->willReturn(null);
        $this->publisher->expects(self::never())->method('publish');

        self::assertFalse($this->createPublisher()->publish($this->createOrder()));
    }

    public function testOrderAlreadyRegisteredIsNotPublishedTwice(): void
    {
        $this->config->method('isEnabled')->willReturn(true);
        $this->reader->method('get')->willReturn('reception');
        $this->repository->method('getByOrderId')->willReturn(new InMemoryOperation());
        $this->repository->expects(self::never())->method('save');
        $this->publisher->expects(self::never())->method('publish');

        self::assertFalse($this->createPublisher()->publish($this->createOrder()));
    }

    public function testConcurrentRegistrationIsSkipped(): void
    {
        $this->config->method('isEnabled')->willReturn(true);
        $this->reader->method('get')->willReturn('reception');
        $this->givenNoExistingOperation();
        $this->repository->method('save')->willThrowException(new AlreadyExistsException(__('duplicate')));
        $this->publisher->expects(self::never())->method('publish');

        self::assertFalse($this->createPublisher()->publish($this->createOrder()));
    }

    public function testRegistersPendingOperationAndPublishesMessage(): void
    {
        $this->config->method('isEnabled')->willReturn(true);
        $this->reader->method('get')->willReturn('reception');
        $this->givenNoExistingOperation();
        $this->repository->expects(self::once())->method('save')->willReturnArgument(0);
        $this->publisher->expects(self::once())->method('publish')->with(
            OrderPlacedPublisher::TOPIC,
            self::callback(static fn (OrderPlacedMessageInterface $m): bool => $m->getOrderId() === 5
                && $m->getIncrementId() === '000000005'
                && $m->getValue() === 'reception')
        );

        self::assertTrue($this->createPublisher()->publish($this->createOrder()));
        self::assertSame(OperationInterface::STATUS_PENDING, $this->operation->getStatus());
        self::assertSame(5, $this->operation->getOrderId());
        self::assertSame('reception', $this->operation->getValue());
    }

    public function testPublishFailureIsRecordedOnOperation(): void
    {
        $this->config->method('isEnabled')->willReturn(true);
        $this->reader->method('get')->willReturn('reception');
        $this->givenNoExistingOperation();
        $this->repository->expects(self::exactly(2))->method('save')->willReturnArgument(0);
        $this->publisher->method('publish')->willThrowException(new \RuntimeException('broker down'));

        self::assertFalse($this->createPublisher()->publish($this->createOrder()));
        self::assertSame(OperationInterface::STATUS_FAILED, $this->operation->getStatus());
        self::assertStringContainsString('broker down', (string)$this->operation->getErrorMessage());
    }
}
