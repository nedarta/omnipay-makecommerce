<?php

declare(strict_types=1);

namespace nedarta\Omnipay\MakeCommerce\Tests\Message;

use nedarta\Omnipay\MakeCommerce\Message\CompletePurchaseRequest;
use nedarta\Omnipay\MakeCommerce\Message\CompletePurchaseResponse;
use Omnipay\Common\Exception\InvalidRequestException;
use Omnipay\Common\Exception\InvalidResponseException;
use Omnipay\Tests\TestCase;
use Symfony\Component\HttpFoundation\Request as HttpRequest;

class CompletePurchaseRequestTest extends TestCase
{
    use CallbackBuilder;

    private const SECRET = 'mac-secret';

    private function createRequest(HttpRequest $httpRequest): CompletePurchaseRequest
    {
        $request = new CompletePurchaseRequest($this->getHttpClient(), $httpRequest);
        $request->initialize([
            'shopId' => 'shop-id',
            'keySecret' => self::SECRET,
            'testMode' => true,
        ]);

        return $request;
    }

    private function callbackPayload(string $status = 'COMPLETED'): array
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

    public function testGetDataWithValidGetCallback(): void
    {
        $callback = $this->buildCallback($this->callbackPayload(), self::SECRET);
        $httpRequest = new HttpRequest($callback);

        $request = $this->createRequest($httpRequest);

        $this->assertSame($this->callbackPayload(), $request->getData());
    }

    public function testGetDataWithValidPostCallback(): void
    {
        $callback = $this->buildCallback($this->callbackPayload(), self::SECRET);
        $httpRequest = new HttpRequest([], $callback);

        $request = $this->createRequest($httpRequest);

        $this->assertSame($this->callbackPayload(), $request->getData());
    }

    public function testGetDataWithLowercaseMac(): void
    {
        $callback = $this->buildCallback($this->callbackPayload(), self::SECRET);
        $callback['mac'] = strtolower($callback['mac']);

        $request = $this->createRequest(new HttpRequest($callback));

        $this->assertSame($this->callbackPayload(), $request->getData());
    }

    public function testGetDataWithTamperedPayloadThrows(): void
    {
        $callback = $this->buildCallback($this->callbackPayload(), self::SECRET);
        $tampered = $this->callbackPayload();
        $tampered['status'] = 'CANCELLED';
        $tamperedJson = (string) json_encode($tampered);

        $request = $this->createRequest(new HttpRequest(['json' => $tamperedJson, 'mac' => $callback['mac']]));

        $this->expectException(InvalidResponseException::class);
        $this->expectExceptionMessage('MAC signature is invalid');

        $request->getData();
    }

    public function testGetDataWithWrongSecretThrows(): void
    {
        $callback = $this->buildCallback($this->callbackPayload(), 'wrong-secret');

        $request = $this->createRequest(new HttpRequest($callback));

        $this->expectException(InvalidResponseException::class);
        $this->expectExceptionMessage('MAC signature is invalid');

        $request->getData();
    }

    public function testGetDataWithoutParametersThrows(): void
    {
        $request = $this->createRequest(new HttpRequest());

        $this->expectException(InvalidRequestException::class);
        $this->expectExceptionMessage('missing its "json" or "mac"');

        $request->getData();
    }

    public function testGetDataWithEmptyParametersThrows(): void
    {
        $request = $this->createRequest(new HttpRequest(['json' => '', 'mac' => '']));

        $this->expectException(InvalidRequestException::class);

        $request->getData();
    }

    public function testGetDataWithMalformedJsonThrows(): void
    {
        $json = 'not-a-json-object';
        $mac = strtoupper(hash('sha512', $json.self::SECRET));

        $request = $this->createRequest(new HttpRequest(['json' => $json, 'mac' => $mac]));

        $this->expectException(InvalidResponseException::class);
        $this->expectExceptionMessage('malformed');

        $request->getData();
    }

    public function testSendData(): void
    {
        $callback = $this->buildCallback($this->callbackPayload(), self::SECRET);

        $request = $this->createRequest(new HttpRequest($callback));
        $response = $request->send();

        $this->assertInstanceOf(CompletePurchaseResponse::class, $response);
        $this->assertTrue($response->isSuccessful());
        $this->assertSame('order-123', $response->getTransactionId());
        $this->assertSame('f291af44-8d3c-4dc8-b4a9-31592023aae3', $response->getTransactionReference());
        $this->assertSame('COMPLETED', $response->getCode());
    }

    public function testSendDataWithInvalidSignatureDoesNotProduceResponse(): void
    {
        $request = $this->createRequest(new HttpRequest(['json' => '{}', 'mac' => 'DEADBEEF']));

        $this->expectException(InvalidResponseException::class);

        $request->send();
    }
}
