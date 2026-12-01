<?php

declare(strict_types=1);

namespace nedarta\Omnipay\MakeCommerce\Tests\Message;

use nedarta\Omnipay\MakeCommerce\Message\AcceptNotification;
use Omnipay\Common\Message\NotificationInterface;
use Omnipay\Tests\TestCase;
use Symfony\Component\HttpFoundation\Request as HttpRequest;

class AcceptNotificationTest extends TestCase
{
    use CallbackBuilder;

    private const SECRET = 'mac-secret';

    private function createNotification(HttpRequest $httpRequest): AcceptNotification
    {
        $notification = new AcceptNotification($this->getHttpClient(), $httpRequest);
        $notification->initialize([
            'shopId' => 'shop-id',
            'keySecret' => self::SECRET,
            'testMode' => true,
        ]);

        return $notification;
    }

    private function notificationPayload(string $status = 'COMPLETED'): array
    {
        return [
            'amount' => '90.95',
            'currency' => 'EUR',
            'merchant_data' => 'order-123',
            'message_time' => '2024-11-13T12:03:48+0000',
            'message_type' => 'payment_return',
            'reference' => 'order-123',
            'shop' => 'shop-id',
            'status' => $status,
            'transaction' => 'f291af44-8d3c-4dc8-b4a9-31592023aae3',
        ];
    }

    public function testValidPostNotificationIsParsed(): void
    {
        $callback = $this->buildCallback($this->notificationPayload(), self::SECRET);

        $notification = $this->createNotification(new HttpRequest([], $callback));

        $this->assertTrue($notification->isSignatureValid());
        $this->assertSame($this->notificationPayload(), $notification->getData());
        $this->assertSame('order-123', $notification->getTransactionId());
        $this->assertSame('f291af44-8d3c-4dc8-b4a9-31592023aae3', $notification->getTransactionReference());
        $this->assertSame(NotificationInterface::STATUS_COMPLETED, $notification->getTransactionStatus());
        $this->assertTrue($notification->isSuccessful());
        $this->assertFalse($notification->isRedirect());
        $this->assertFalse($notification->isCancelled());
        $this->assertFalse($notification->isRefunded());
        $this->assertSame('', $notification->getMessage());
        $this->assertSame($notification, $notification->sendData($notification->getData()));
    }

    public function testValidGetCallbackIsParsed(): void
    {
        $callback = $this->buildCallback($this->notificationPayload(), self::SECRET);

        $notification = $this->createNotification(new HttpRequest($callback));

        $this->assertTrue($notification->isSignatureValid());
        $this->assertSame(NotificationInterface::STATUS_COMPLETED, $notification->getTransactionStatus());
    }

    public function testPendingStatuses(): void
    {
        foreach (['CREATED', 'PENDING', 'APPROVED'] as $status) {
            $callback = $this->buildCallback($this->notificationPayload($status), self::SECRET);

            $notification = $this->createNotification(new HttpRequest([], $callback));

            $this->assertSame(NotificationInterface::STATUS_PENDING, $notification->getTransactionStatus());
            $this->assertFalse($notification->isSuccessful());
        }
    }

    public function testCancelledStatuses(): void
    {
        foreach (['CANCELLED', 'EXPIRED'] as $status) {
            $callback = $this->buildCallback($this->notificationPayload($status), self::SECRET);

            $notification = $this->createNotification(new HttpRequest([], $callback));

            $this->assertSame(NotificationInterface::STATUS_FAILED, $notification->getTransactionStatus());
            $this->assertTrue($notification->isCancelled());
            $this->assertFalse($notification->isSuccessful());
        }
    }

    public function testRefundedStatusesAreFailedButFlagged(): void
    {
        foreach (['PART_REFUNDED', 'REFUNDED'] as $status) {
            $callback = $this->buildCallback($this->notificationPayload($status), self::SECRET);

            $notification = $this->createNotification(new HttpRequest([], $callback));

            $this->assertSame(NotificationInterface::STATUS_FAILED, $notification->getTransactionStatus());
            $this->assertTrue($notification->isRefunded());
            $this->assertStringContainsString('refunded', (string) $notification->getMessage());
        }
    }

    public function testInvalidSignatureIsRejected(): void
    {
        $callback = $this->buildCallback($this->notificationPayload(), self::SECRET);
        $callback['mac'] = 'DEADBEEF';

        $notification = $this->createNotification(new HttpRequest([], $callback));

        $this->assertFalse($notification->isSignatureValid());
        $this->assertNull($notification->getData());
        $this->assertNull($notification->getTransactionId());
        $this->assertNull($notification->getTransactionReference());
        $this->assertSame(NotificationInterface::STATUS_FAILED, $notification->getTransactionStatus());
        $this->assertSame('The notification MAC signature is missing or invalid.', $notification->getMessage());
    }

    public function testMissingPayloadIsRejected(): void
    {
        $notification = $this->createNotification(new HttpRequest());

        $this->assertFalse($notification->isSignatureValid());
        $this->assertNull($notification->getData());
        $this->assertSame(NotificationInterface::STATUS_FAILED, $notification->getTransactionStatus());
    }

    public function testMalformedPayloadIsRejected(): void
    {
        $json = 'garbage';
        $mac = strtoupper(hash('sha512', $json.self::SECRET));

        $notification = $this->createNotification(new HttpRequest([], ['json' => $json, 'mac' => $mac]));

        $this->assertFalse($notification->isSignatureValid());
        $this->assertNull($notification->getData());
    }

    public function testTamperedPayloadIsRejected(): void
    {
        $callback = $this->buildCallback($this->notificationPayload('COMPLETED'), self::SECRET);
        $payload = $this->notificationPayload('COMPLETED');
        $payload['amount'] = '1.00';
        $tamperedJson = (string) json_encode($payload);

        $notification = $this->createNotification(
            new HttpRequest([], ['json' => $tamperedJson, 'mac' => $callback['mac']])
        );

        $this->assertFalse($notification->isSignatureValid());
        $this->assertNull($notification->getData());
        $this->assertSame(NotificationInterface::STATUS_FAILED, $notification->getTransactionStatus());
    }
}
