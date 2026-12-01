<?php

declare(strict_types=1);

namespace nedarta\Omnipay\MakeCommerce\Tests\Message;

use nedarta\Omnipay\MakeCommerce\Message\RefundRequest;
use nedarta\Omnipay\MakeCommerce\Message\RefundResponse;
use Omnipay\Tests\TestCase;

class RefundResponseTest extends TestCase
{
    private RefundRequest $request;

    public function setUp(): void
    {
        parent::setUp();

        $this->request = new RefundRequest($this->getHttpClient(), $this->getHttpRequest());
    }

    public function testCreatedRefundIsSuccessfulAndPending(): void
    {
        $response = new RefundResponse($this->request, [
            'id' => 'refund-uuid',
            'transaction' => 'txn-uuid',
            'status' => 'CREATED',
            'amount' => '10.00',
        ]);

        $this->assertTrue($response->isSuccessful());
        $this->assertTrue($response->isPending());
        $this->assertFalse($response->isCancelled());
        $this->assertSame('refund-uuid', $response->getTransactionReference());
        $this->assertSame('txn-uuid', $response->getTransactionId());
        $this->assertSame('CREATED', $response->getCode());
    }

    public function testPendingRefund(): void
    {
        $response = new RefundResponse($this->request, ['status' => 'PENDING']);

        $this->assertTrue($response->isSuccessful());
        $this->assertTrue($response->isPending());
    }

    public function testSettledRefund(): void
    {
        $response = new RefundResponse($this->request, ['status' => 'SETTLED']);

        $this->assertTrue($response->isSuccessful());
        $this->assertFalse($response->isPending());
        $this->assertFalse($response->isCancelled());
    }

    public function testCancelledRefund(): void
    {
        $response = new RefundResponse($this->request, ['status' => 'CANCELLED']);

        $this->assertFalse($response->isSuccessful());
        $this->assertFalse($response->isPending());
        $this->assertTrue($response->isCancelled());
    }

    public function testFailedRefundIsNotSuccessful(): void
    {
        $response = new RefundResponse($this->request, ['status' => 'FAILED']);

        $this->assertFalse($response->isSuccessful());
        $this->assertFalse($response->isPending());
        $this->assertFalse($response->isCancelled());
    }
}
