<?php

declare(strict_types=1);

namespace nedarta\Omnipay\MakeCommerce\Tests\Message;

use nedarta\Omnipay\MakeCommerce\Message\CompletePurchaseRequest;
use nedarta\Omnipay\MakeCommerce\Message\CompletePurchaseResponse;
use Omnipay\Tests\TestCase;

class CompletePurchaseResponseTest extends TestCase
{
    private CompletePurchaseRequest $request;

    public function setUp(): void
    {
        parent::setUp();

        $this->request = new CompletePurchaseRequest($this->getHttpClient(), $this->getHttpRequest());
    }

    private function createResponse(string $status): CompletePurchaseResponse
    {
        return new CompletePurchaseResponse($this->request, ['status' => $status]);
    }

    public function testCompletedStatusIsSuccessful(): void
    {
        $response = $this->createResponse('COMPLETED');

        $this->assertTrue($response->isSuccessful());
        $this->assertFalse($response->isPending());
        $this->assertFalse($response->isCancelled());
        $this->assertFalse($response->isRefunded());
        $this->assertSame('COMPLETED', $response->getCode());
    }

    public function testInProgressStatusesArePending(): void
    {
        foreach (['CREATED', 'PENDING', 'APPROVED'] as $status) {
            $response = $this->createResponse($status);

            $this->assertFalse($response->isSuccessful(), "Status {$status} must not be successful.");
            $this->assertTrue($response->isPending(), "Status {$status} must be pending.");
            $this->assertFalse($response->isCancelled(), "Status {$status} must not be cancelled.");
            $this->assertSame($status, $response->getCode());
        }
    }

    public function testCancelledAndExpiredStatusesAreCancelled(): void
    {
        foreach (['CANCELLED', 'EXPIRED'] as $status) {
            $response = $this->createResponse($status);

            $this->assertFalse($response->isSuccessful(), "Status {$status} must not be successful.");
            $this->assertFalse($response->isPending(), "Status {$status} must not be pending.");
            $this->assertTrue($response->isCancelled(), "Status {$status} must be cancelled.");
            $this->assertFalse($response->isRefunded(), "Status {$status} must not be refunded.");
        }
    }

    public function testRefundedStatusesAreRefundedNotCancelled(): void
    {
        foreach (['PART_REFUNDED', 'REFUNDED'] as $status) {
            $response = $this->createResponse($status);

            $this->assertFalse($response->isSuccessful(), "Status {$status} must not be successful.");
            $this->assertFalse($response->isPending(), "Status {$status} must not be pending.");
            $this->assertFalse($response->isCancelled(), "Status {$status} must not be cancelled.");
            $this->assertTrue($response->isRefunded(), "Status {$status} must be refunded.");
        }
    }

    public function testUnknownStatusIsNothing(): void
    {
        $response = $this->createResponse('FUTURE_STATUS');

        $this->assertFalse($response->isSuccessful());
        $this->assertFalse($response->isPending());
        $this->assertFalse($response->isCancelled());
        $this->assertFalse($response->isRefunded());
        $this->assertSame('FUTURE_STATUS', $response->getCode());
    }

    public function testTransactionIdentifiers(): void
    {
        $response = new CompletePurchaseResponse($this->request, [
            'reference' => 'order-123',
            'transaction' => 'f291af44-8d3c-4dc8-b4a9-31592023aae3',
            'status' => 'COMPLETED',
        ]);

        $this->assertSame('order-123', $response->getTransactionId());
        $this->assertSame('f291af44-8d3c-4dc8-b4a9-31592023aae3', $response->getTransactionReference());
    }
}
