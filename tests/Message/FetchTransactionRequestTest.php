<?php

declare(strict_types=1);

namespace nedarta\Omnipay\MakeCommerce\Tests\Message;

use nedarta\Omnipay\MakeCommerce\ApiClientInterface;
use nedarta\Omnipay\MakeCommerce\Message\FetchTransactionRequest;
use nedarta\Omnipay\MakeCommerce\Message\FetchTransactionResponse;
use Omnipay\Common\Exception\InvalidRequestException;
use Omnipay\Common\Exception\InvalidResponseException;
use Omnipay\Tests\TestCase;
use PHPUnit\Framework\MockObject\MockObject;

class FetchTransactionRequestTest extends TestCase
{
    private FetchTransactionRequest $request;

    /** @var ApiClientInterface&MockObject */
    private $client;

    public function setUp(): void
    {
        parent::setUp();

        $this->client = $this->createMock(ApiClientInterface::class);

        $this->request = new FetchTransactionRequest($this->getHttpClient(), $this->getHttpRequest());
        $this->request->initialize([
            'shopId' => 'shop-id',
            'keySecret' => 'secret',
            'testMode' => true,
            'transactionReference' => 'f291af44-8d3c-4dc8-b4a9-31592023aae3',
        ]);
        $this->request->setApiClient($this->client);
    }

    public function testGetData(): void
    {
        $this->assertSame(
            ['transaction' => 'f291af44-8d3c-4dc8-b4a9-31592023aae3'],
            $this->request->getData()
        );
    }

    public function testGetDataWithoutReferenceThrows(): void
    {
        $this->expectException(InvalidRequestException::class);
        $this->expectExceptionMessage('transactionReference parameter is required');

        $this->request->setTransactionReference(null);
        $this->request->getData();
    }

    public function testSendData(): void
    {
        $transaction = [
            'id' => 'f291af44-8d3c-4dc8-b4a9-31592023aae3',
            'reference' => 'order-123',
            'status' => 'COMPLETED',
            'amount' => '90.95',
            'currency' => 'EUR',
        ];

        $this->client->expects($this->once())
            ->method('getTransaction')
            ->with('f291af44-8d3c-4dc8-b4a9-31592023aae3')
            ->willReturn($transaction);

        $response = $this->request->send();

        $this->assertInstanceOf(FetchTransactionResponse::class, $response);
        $this->assertTrue($response->isSuccessful());
        $this->assertSame('order-123', $response->getTransactionId());
        $this->assertSame('f291af44-8d3c-4dc8-b4a9-31592023aae3', $response->getTransactionReference());
        $this->assertSame('COMPLETED', $response->getCode());
    }

    public function testSendDataMapsApiErrors(): void
    {
        $this->client->expects($this->once())
            ->method('getTransaction')
            ->willThrowException(new InvalidResponseException('MakeCommerce API request failed: Not found', 404));

        $this->expectException(InvalidResponseException::class);

        $this->request->send();
    }

    public function testSendDataWithPendingTransaction(): void
    {
        $this->client->method('getTransaction')
            ->willReturn(['id' => 'txn-1', 'status' => 'PENDING']);

        $response = $this->request->send();

        $this->assertFalse($response->isSuccessful());
        $this->assertTrue($response->isPending());
    }

    public function testSendDataWithCancelledTransaction(): void
    {
        $this->client->method('getTransaction')
            ->willReturn(['id' => 'txn-1', 'status' => 'EXPIRED']);

        $response = $this->request->send();

        $this->assertFalse($response->isSuccessful());
        $this->assertTrue($response->isCancelled());
    }

    public function testSendDataWithRefundedTransaction(): void
    {
        $this->client->method('getTransaction')
            ->willReturn(['id' => 'txn-1', 'status' => 'REFUNDED']);

        $response = $this->request->send();

        $this->assertFalse($response->isSuccessful());
        $this->assertTrue($response->isRefunded());
    }
}
