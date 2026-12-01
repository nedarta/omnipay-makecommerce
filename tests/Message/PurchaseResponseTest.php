<?php

declare(strict_types=1);

namespace nedarta\Omnipay\MakeCommerce\Tests\Message;

use nedarta\Omnipay\MakeCommerce\Message\PurchaseRequest;
use nedarta\Omnipay\MakeCommerce\Message\PurchaseResponse;
use Omnipay\Tests\TestCase;

class PurchaseResponseTest extends TestCase
{
    private PurchaseRequest $request;

    public function setUp(): void
    {
        parent::setUp();

        $this->request = new PurchaseRequest($this->getHttpClient(), $this->getHttpRequest());
    }

    private function createResponse(array $data, ?string $paymentMethod = null): PurchaseResponse
    {
        return new PurchaseResponse($this->request, $data, $paymentMethod);
    }

    private function transactionData(): array
    {
        return [
            'id' => 'some-transaction-uuid',
            'reference' => 'T12345',
            'status' => 'CREATED',
            'amount' => '15.34',
            'currency' => 'EUR',
            'payment_methods' => [
                'banklinks' => [
                    [
                        'name' => 'swedbank',
                        'display_name' => 'Swedbank',
                        'url' => 'https://payment.maksekeskus.ee/open-banking.html?method=EE_SWED&trx=some-transaction-uuid',
                    ],
                ],
                'cards' => [],
                'payLater' => [
                    [
                        'name' => 'liisi_ee',
                        'url' => 'https://payment.maksekeskus.ee/pay-later.html?method=EE_LIISI_EE&trx=some-transaction-uuid',
                    ],
                ],
                'other' => [
                    [
                        'name' => 'redirect',
                        'url' => 'https://payment.maksekeskus.ee/pay.html?trx=some-transaction-uuid',
                    ],
                ],
            ],
        ];
    }

    public function testRedirectToPreferredPaymentMethod(): void
    {
        $response = $this->createResponse($this->transactionData(), 'swedbank');

        $this->assertFalse($response->isSuccessful());
        $this->assertTrue($response->isPending());
        $this->assertTrue($response->isRedirect());
        $this->assertSame(
            'https://payment.maksekeskus.ee/open-banking.html?method=EE_SWED&trx=some-transaction-uuid',
            $response->getRedirectUrl()
        );
        $this->assertSame('GET', $response->getRedirectMethod());
        $this->assertSame([], $response->getRedirectData());
        $this->assertSame('some-transaction-uuid', $response->getTransactionReference());
        $this->assertSame('T12345', $response->getTransactionId());
        $this->assertSame('CREATED', $response->getCode());
        $this->assertNull($response->getMessage());
    }

    public function testRedirectFallsBackToPaymentPage(): void
    {
        $response = $this->createResponse($this->transactionData());

        $this->assertTrue($response->isRedirect());
        $this->assertSame('https://payment.maksekeskus.ee/pay.html?trx=some-transaction-uuid', $response->getRedirectUrl());
    }

    public function testRedirectFallsBackWhenPreferredMethodIsMissing(): void
    {
        $response = $this->createResponse($this->transactionData(), 'seb');

        $this->assertTrue($response->isRedirect());
        $this->assertSame('https://payment.maksekeskus.ee/pay.html?trx=some-transaction-uuid', $response->getRedirectUrl());
    }

    public function testNoRedirectWhenNoPaymentMethods(): void
    {
        $data = $this->transactionData();
        $data['payment_methods'] = [];

        $response = $this->createResponse($data);

        $this->assertFalse($response->isRedirect());
        $this->assertSame('', $response->getRedirectUrl());
    }

    public function testNoRedirectWhenPaymentMethodsMissing(): void
    {
        $response = $this->createResponse(['id' => 'txn']);

        $this->assertFalse($response->isRedirect());
        $this->assertSame('', $response->getRedirectUrl());
    }
}
