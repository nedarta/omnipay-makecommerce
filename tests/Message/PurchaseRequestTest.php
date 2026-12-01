<?php

declare(strict_types=1);

namespace nedarta\Omnipay\MakeCommerce\Tests\Message;

use nedarta\Omnipay\MakeCommerce\ApiClientInterface;
use nedarta\Omnipay\MakeCommerce\Message\PurchaseRequest;
use nedarta\Omnipay\MakeCommerce\Message\PurchaseResponse;
use Omnipay\Common\Exception\InvalidRequestException;
use Omnipay\Common\Exception\InvalidResponseException;
use Omnipay\Tests\TestCase;
use PHPUnit\Framework\MockObject\MockObject;

class PurchaseRequestTest extends TestCase
{
    private PurchaseRequest $request;

    /** @var ApiClientInterface&MockObject */
    private $client;

    public function setUp(): void
    {
        parent::setUp();

        $this->client = $this->createMock(ApiClientInterface::class);

        $this->request = new PurchaseRequest($this->getHttpClient(), $this->getHttpRequest());
        $this->request->initialize([
            'shopId' => 'shop-id',
            'keySecret' => 'secret',
            'testMode' => true,
            'amount' => '15.34',
            'currency' => 'EUR',
            'transactionId' => 'T12345',
            'description' => 'Test',
            'clientIp' => '127.0.0.1',
            'returnUrl' => 'https://www.example.com/return.html',
            'cancelUrl' => 'https://www.example.com/cancel.html',
            'notifyUrl' => 'https://www.example.com/notify.html',
            'card' => [
                'email' => 'test@maksekeskus.ee',
                'billing_country' => 'EE',
            ],
        ]);
        $this->request->setApiClient($this->client);
    }

    public function testGetData(): void
    {
        $data = $this->request->getData();

        $this->assertSame('15.34', $data['transaction']['amount']);
        $this->assertSame('EUR', $data['transaction']['currency']);
        $this->assertSame('T12345', $data['transaction']['reference']);
        $this->assertSame('Test', $data['transaction']['merchant_data']);

        $this->assertSame('https://www.example.com/return.html', $data['transaction']['transaction_url']['return_url']['url']);
        $this->assertSame('GET', $data['transaction']['transaction_url']['return_url']['method']);
        $this->assertSame('https://www.example.com/cancel.html', $data['transaction']['transaction_url']['cancel_url']['url']);
        $this->assertSame('GET', $data['transaction']['transaction_url']['cancel_url']['method']);
        $this->assertSame('https://www.example.com/notify.html', $data['transaction']['transaction_url']['notification_url']['url']);
        $this->assertSame('POST', $data['transaction']['transaction_url']['notification_url']['method']);

        $this->assertSame('127.0.0.1', $data['customer']['ip']);
        $this->assertSame('test@maksekeskus.ee', $data['customer']['email']);
        $this->assertSame('EE', $data['customer']['country']);
    }

    public function testGetDataWithLocale(): void
    {
        $this->request->setLocale('et_EE');

        $data = $this->request->getData();

        $this->assertSame('et', $data['customer']['locale']);
    }

    public function testGetDataWithLanguage(): void
    {
        $this->request->setLanguage('EN');

        $data = $this->request->getData();

        $this->assertSame('en', $data['customer']['locale']);
    }

    public function testGetDataOmitsOptionalFields(): void
    {
        $this->request->setCard(null);
        $this->request->setDescription(null);

        $data = $this->request->getData();

        $this->assertArrayNotHasKey('merchant_data', $data['transaction']);
        $this->assertArrayNotHasKey('locale', $data['customer']);
        $this->assertArrayNotHasKey('email', $data['customer']);
        $this->assertArrayNotHasKey('country', $data['customer']);
    }

    public function testGetDataWithFloatAmountProducesDecimalString(): void
    {
        $this->request->setAmount(15.34);

        $data = $this->request->getData();

        $this->assertSame('15.34', $data['transaction']['amount']);
    }

    public function testGetDataWithTooPreciseAmountThrows(): void
    {
        $this->expectException(InvalidRequestException::class);
        $this->expectExceptionMessage('Amount precision is too high for currency.');

        $this->request->setAmount('15.345');
        $this->request->getData();
    }

    public function testGetDataWithoutRequiredParametersThrows(): void
    {
        $this->expectException(InvalidRequestException::class);

        $this->request->setClientIp(null);
        $this->request->getData();
    }

    public function testSendData(): void
    {
        $transaction = [
            'id' => 'txn-uuid',
            'status' => 'CREATED',
            'payment_methods' => [
                'other' => [
                    [
                        'name' => 'redirect',
                        'url' => 'https://payment.maksekeskus.ee/pay.html?trx=txn-uuid',
                    ],
                ],
            ],
        ];

        $this->client->expects($this->once())
            ->method('createTransaction')
            ->with($this->callback(
                fn (array $data): bool => $data['transaction']['amount'] === '15.34'
                    && $data['customer']['ip'] === '127.0.0.1'
            ))
            ->willReturn($transaction);

        $response = $this->request->send();

        $this->assertInstanceOf(PurchaseResponse::class, $response);
        $this->assertFalse($response->isSuccessful());
        $this->assertTrue($response->isRedirect());
        $this->assertSame('https://payment.maksekeskus.ee/pay.html?trx=txn-uuid', $response->getRedirectUrl());
    }

    public function testSendDataWithoutCredentialsThrows(): void
    {
        $request = new PurchaseRequest($this->getHttpClient(), $this->getHttpRequest());
        $request->initialize([
            'amount' => '15.34',
            'currency' => 'EUR',
            'transactionId' => 'T12345',
            'clientIp' => '127.0.0.1',
            'returnUrl' => 'https://www.example.com/return.html',
            'cancelUrl' => 'https://www.example.com/cancel.html',
            'notifyUrl' => 'https://www.example.com/notify.html',
        ]);

        $this->expectException(InvalidRequestException::class);
        $this->expectExceptionMessage('shop ID and secret key are required');

        $request->send();
    }

    public function testSendDataMapsApiErrors(): void
    {
        $this->client->expects($this->once())
            ->method('createTransaction')
            ->willThrowException(new InvalidResponseException('MakeCommerce API request failed: Bad request', 400));

        $this->expectException(InvalidResponseException::class);
        $this->expectExceptionMessage('Bad request');

        $this->request->send();
    }
}
