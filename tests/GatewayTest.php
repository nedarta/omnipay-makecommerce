<?php

declare(strict_types=1);

namespace nedarta\Omnipay\MakeCommerce\Tests;

use nedarta\Omnipay\MakeCommerce\Gateway;
use nedarta\Omnipay\MakeCommerce\Message\AcceptNotification;
use nedarta\Omnipay\MakeCommerce\Message\CompletePurchaseRequest;
use nedarta\Omnipay\MakeCommerce\Message\FetchTransactionRequest;
use nedarta\Omnipay\MakeCommerce\Message\PurchaseRequest;
use nedarta\Omnipay\MakeCommerce\Message\RefundRequest;
use Omnipay\Omnipay;
use Omnipay\Tests\GatewayTestCase;

class GatewayTest extends GatewayTestCase
{
    public $gateway;

    public function setUp(): void
    {
        parent::setUp();

        $this->gateway = new Gateway($this->getHttpClient(), $this->getHttpRequest());
        $this->gateway->setShopId('shop-id');
        $this->gateway->setKeyPublishable('publishable');
        $this->gateway->setKeySecret('secret');
        $this->gateway->setTestMode(true);
    }

    public function testGatewayName(): void
    {
        $this->assertSame('MakeCommerce', $this->gateway->getName());
    }

    public function testDefaultParameters(): void
    {
        $gateway = new Gateway($this->getHttpClient(), $this->getHttpRequest());

        $this->assertSame([
            'shopId' => '',
            'keyPublishable' => '',
            'keySecret' => '',
            'paymentMethod' => 'redirect',
            'testMode' => false,
        ], $gateway->getDefaultParameters());
    }

    public function testParameters(): void
    {
        $this->assertSame('shop-id', $this->gateway->getShopId());
        $this->assertSame('publishable', $this->gateway->getKeyPublishable());
        $this->assertSame('secret', $this->gateway->getKeySecret());
        $this->assertTrue($this->gateway->getTestMode());
        $this->assertSame('redirect', $this->gateway->getPaymentMethod());

        $this->gateway->setPaymentMethod('swedbank');
        $this->assertSame('swedbank', $this->gateway->getPaymentMethod());
    }

    public function testSupportedMethods(): void
    {
        $this->assertTrue($this->gateway->supportsPurchase());
        $this->assertTrue($this->gateway->supportsCompletePurchase());
        $this->assertTrue($this->gateway->supportsAcceptNotification());
        $this->assertTrue($this->gateway->supportsRefund());
        $this->assertTrue($this->gateway->supportsFetchTransaction());

        $this->assertFalse($this->gateway->supportsAuthorize());
        $this->assertFalse($this->gateway->supportsCapture());
        $this->assertFalse($this->gateway->supportsVoid());
    }

    public function testPurchase(): void
    {
        $request = $this->gateway->purchase(['amount' => '10.00']);

        $this->assertInstanceOf(PurchaseRequest::class, $request);
        $this->assertSame('shop-id', $request->getShopId());
        $this->assertSame('secret', $request->getKeySecret());
        $this->assertTrue($request->getTestMode());
        $this->assertSame('10.00', $request->getAmount());
    }

    public function testCompletePurchase(): void
    {
        $request = $this->gateway->completePurchase();

        $this->assertInstanceOf(CompletePurchaseRequest::class, $request);
        $this->assertSame('shop-id', $request->getShopId());
    }

    public function testAcceptNotification(): void
    {
        $request = $this->gateway->acceptNotification();

        $this->assertInstanceOf(AcceptNotification::class, $request);
        $this->assertSame('secret', $request->getKeySecret());
    }

    public function testRefund(): void
    {
        $request = $this->gateway->refund(['amount' => '5.00']);

        $this->assertInstanceOf(RefundRequest::class, $request);
        $this->assertSame('5.00', $request->getAmount());
    }

    public function testFetchTransaction(): void
    {
        $request = $this->gateway->fetchTransaction(['transactionReference' => 'txn-1']);

        $this->assertInstanceOf(FetchTransactionRequest::class, $request);
        $this->assertSame('txn-1', $request->getTransactionReference());
    }

    public function testInstantiationThroughOmnipayFactory(): void
    {
        $gateway = Omnipay::create(Gateway::class);

        $this->assertInstanceOf(Gateway::class, $gateway);
        $this->assertSame('MakeCommerce', $gateway->getName());

        $parameters = $gateway->getParameters();
        $this->assertArrayHasKey('paymentMethod', $parameters);
        $this->assertSame('redirect', $parameters['paymentMethod']);
    }
}
