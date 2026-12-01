<?php

declare(strict_types=1);

namespace nedarta\Omnipay\MakeCommerce\Tests\Message;

use nedarta\Omnipay\MakeCommerce\ApiClientInterface;
use nedarta\Omnipay\MakeCommerce\Message\RefundRequest;
use nedarta\Omnipay\MakeCommerce\Message\RefundResponse;
use Omnipay\Common\Exception\InvalidRequestException;
use Omnipay\Common\Exception\InvalidResponseException;
use Omnipay\Tests\TestCase;
use PHPUnit\Framework\MockObject\MockObject;

class RefundRequestTest extends TestCase
{
    private RefundRequest $request;

    /** @var ApiClientInterface&MockObject */
    private $client;

    public function setUp(): void
    {
        parent::setUp();

        $this->client = $this->createMock(ApiClientInterface::class);

        $this->request = new RefundRequest($this->getHttpClient(), $this->getHttpRequest());
        $this->request->initialize([
            'shopId' => 'shop-id',
            'keySecret' => 'secret',
            'testMode' => true,
            'transactionReference' => 'f291af44-8d3c-4dc8-b4a9-31592023aae3',
            'amount' => '10.00',
        ]);
        $this->request->setApiClient($this->client);
    }

    public function testGetData(): void
    {
        $data = $this->request->getData();

        $this->assertSame('10.00', $data['amount']);
        $this->assertSame('', $data['comment']);
    }

    public function testGetDataUsesDescriptionAsComment(): void
    {
        $this->request->setDescription('Customer request');

        $data = $this->request->getData();

        $this->assertSame('Customer request', $data['comment']);
    }

    public function testGetDataPrefersCommentOverDescription(): void
    {
        $this->request->setDescription('Customer request');
        $this->request->setComment('Explicit comment');

        $data = $this->request->getData();

        $this->assertSame('Explicit comment', $data['comment']);
    }

    public function testGetDataWithPartialRefundAmount(): void
    {
        $this->request->setAmount('5.25');

        $data = $this->request->getData();

        $this->assertSame('5.25', $data['amount']);
    }

    public function testGetDataWithoutReferenceThrows(): void
    {
        $this->expectException(InvalidRequestException::class);

        $this->request->setTransactionReference(null);
        $this->request->getData();
    }

    public function testGetDataWithoutAmountThrows(): void
    {
        $this->expectException(InvalidRequestException::class);

        $this->request->setAmount(null);
        $this->request->getData();
    }

    public function testSendData(): void
    {
        $refund = [
            'id' => 'refund-uuid',
            'transaction' => 'f291af44-8d3c-4dc8-b4a9-31592023aae3',
            'status' => 'CREATED',
            'amount' => '10.00',
        ];

        $this->client->expects($this->once())
            ->method('createRefund')
            ->with('f291af44-8d3c-4dc8-b4a9-31592023aae3', ['amount' => '10.00', 'comment' => ''])
            ->willReturn($refund);

        $response = $this->request->send();

        $this->assertInstanceOf(RefundResponse::class, $response);
        $this->assertTrue($response->isSuccessful());
        $this->assertTrue($response->isPending());
        $this->assertSame('refund-uuid', $response->getTransactionReference());
        $this->assertSame('f291af44-8d3c-4dc8-b4a9-31592023aae3', $response->getTransactionId());
    }

    public function testSendDataWithoutCredentialsThrows(): void
    {
        $request = new RefundRequest($this->getHttpClient(), $this->getHttpRequest());
        $request->initialize([
            'transactionReference' => 'txn-1',
            'amount' => '10.00',
        ]);

        $this->expectException(InvalidRequestException::class);
        $this->expectExceptionMessage('shop ID and secret key are required');

        $request->send();
    }

    public function testSendDataMapsApiErrors(): void
    {
        $this->client->expects($this->once())
            ->method('createRefund')
            ->willThrowException(new InvalidResponseException('MakeCommerce API request failed: Transaction not found', 404));

        $this->expectException(InvalidResponseException::class);
        $this->expectExceptionMessage('Transaction not found');

        $this->request->send();
    }
}
