<?php

declare(strict_types=1);

namespace nedarta\Omnipay\MakeCommerce\Tests;

use GuzzleHttp\Psr7\Response;
use MakeCommerce\MakeCommerceClient;
use MakeCommerce\MCException;
use MakeCommerce\MCResponse;
use nedarta\Omnipay\MakeCommerce\MakeCommerceApiClient;
use Omnipay\Common\Exception\InvalidResponseException;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class MakeCommerceApiClientTest extends TestCase
{
    private const SECRET = 'mac-secret';

    private MakeCommerceClient&MockObject $sdkClient;

    private MakeCommerceApiClient $client;

    public function setUp(): void
    {
        parent::setUp();

        $this->sdkClient = $this->createMock(MakeCommerceClient::class);
        $this->client = new MakeCommerceApiClient('shop-id', self::SECRET, true, $this->sdkClient);
    }

    private function createRealClient(): MakeCommerceApiClient
    {
        // MAC verification never performs HTTP requests, so the real SDK
        // client can be used to test the signature algorithm offline.
        return new MakeCommerceApiClient('shop-id', self::SECRET, true);
    }

    public function testVerifyMacWithValidUppercaseMac(): void
    {
        $json = (string) json_encode(['status' => 'COMPLETED']);
        $mac = strtoupper(hash('sha512', $json.self::SECRET));

        $this->assertTrue($this->createRealClient()->verifyMac($json, $mac));
    }

    public function testVerifyMacWithValidLowercaseMac(): void
    {
        $json = (string) json_encode(['status' => 'COMPLETED']);
        $mac = strtolower(hash('sha512', $json.self::SECRET));

        $this->assertTrue($this->createRealClient()->verifyMac($json, $mac));
    }

    public function testVerifyMacWithTamperedPayload(): void
    {
        $json = (string) json_encode(['status' => 'COMPLETED']);
        $mac = strtoupper(hash('sha512', $json.self::SECRET));

        $tamperedJson = (string) json_encode(['status' => 'CANCELLED']);

        $this->assertFalse($this->createRealClient()->verifyMac($tamperedJson, $mac));
    }

    public function testVerifyMacWithWrongSecret(): void
    {
        $json = (string) json_encode(['status' => 'COMPLETED']);
        $mac = strtoupper(hash('sha512', $json.'other-secret'));

        $this->assertFalse($this->createRealClient()->verifyMac($json, $mac));
    }

    public function testVerifyMacWithEmptyParameters(): void
    {
        $json = (string) json_encode(['status' => 'COMPLETED']);
        $mac = strtoupper(hash('sha512', $json.self::SECRET));

        $client = $this->createRealClient();

        $this->assertFalse($client->verifyMac('', $mac));
        $this->assertFalse($client->verifyMac($json, ''));
    }

    public function testCreateTransactionReturnsBody(): void
    {
        $body = ['id' => 'txn-uuid', 'status' => 'CREATED'];

        $this->sdkClient->expects($this->once())
            ->method('createTransaction')
            ->willReturn($this->mockResponse($body));

        $this->assertSame($body, $this->client->createTransaction(['transaction' => []]));
    }

    public function testGetTransactionReturnsBody(): void
    {
        $body = ['id' => 'txn-uuid', 'status' => 'COMPLETED'];

        $this->sdkClient->expects($this->once())
            ->method('getTransaction')
            ->with('txn-uuid')
            ->willReturn($this->mockResponse($body));

        $this->assertSame($body, $this->client->getTransaction('txn-uuid'));
    }

    public function testCreateRefundReturnsBody(): void
    {
        $body = ['id' => 'refund-uuid', 'status' => 'CREATED'];

        $this->sdkClient->expects($this->once())
            ->method('createRefund')
            ->with('txn-uuid', ['amount' => '10.00'])
            ->willReturn($this->mockResponse($body));

        $this->assertSame($body, $this->client->createRefund('txn-uuid', ['amount' => '10.00']));
    }

    public function testApiErrorThrowsInvalidResponseException(): void
    {
        $this->sdkClient->expects($this->once())
            ->method('createTransaction')
            ->willThrowException(new MCException('Validation failed', 400));

        $this->expectException(InvalidResponseException::class);
        $this->expectExceptionMessage('Validation failed');

        $this->client->createTransaction([]);
    }

    public function testUnexpectedResponseBodyThrowsInvalidResponseException(): void
    {
        $this->sdkClient->expects($this->once())
            ->method('createTransaction')
            ->willReturn(new MCResponse(new Response(200, ['Content-Type' => 'text/plain'], 'OK')));

        $this->expectException(InvalidResponseException::class);
        $this->expectExceptionMessage('Unexpected response');

        $this->client->createTransaction([]);
    }

    private function mockResponse(array $body): MCResponse
    {
        return new MCResponse(
            new Response(201, ['Content-Type' => 'application/json'], (string) json_encode($body))
        );
    }
}
