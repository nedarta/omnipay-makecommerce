<?php

declare(strict_types=1);

namespace nedarta\Omnipay\MakeCommerce;

use MakeCommerce\MakeCommerceClient;
use MakeCommerce\MCException;
use MakeCommerce\MCResponse;
use Omnipay\Common\Exception\InvalidResponseException;

/**
 * Adapter around the official MakeCommerce PHP SDK.
 *
 * All API communication of this gateway goes through the SDK; this class only
 * translates between the SDK's response/exception model and the data arrays
 * and Omnipay exceptions used by the message classes.
 */
final class MakeCommerceApiClient implements ApiClientInterface
{
    /** Platform name reported to MakeCommerce with every transaction. */
    private const PLATFORM = 'Omnipay';

    /** Omnipay Common version this gateway targets. */
    private const PLATFORM_VERSION = '3.2';

    /** Module name reported to MakeCommerce with every transaction. */
    private const MODULE = 'nedarta/omnipay-makecommerce';

    private MakeCommerceClient $client;

    /**
     * @param string $shopId Shop ID from the merchant portal.
     * @param string $secretKey Secret API key from the merchant portal.
     * @param bool $testMode TRUE to use the test environment.
     * @param MakeCommerceClient|null $client Injected SDK client; when NULL, one is created from the credentials. (Internal, for tests.)
     */
    public function __construct(
        string $shopId,
        string $secretKey,
        bool $testMode = false,
        ?MakeCommerceClient $client = null
    ) {
        $this->client = $client ?? new MakeCommerceClient(
            $shopId,
            $secretKey,
            self::PLATFORM,
            self::PLATFORM_VERSION,
            self::MODULE,
            self::classVersion(),
            $testMode,
        );
    }

    /**
     * {@inheritdoc}
     */
    public function createTransaction(array $data): array
    {
        return $this->call(fn (): MCResponse => $this->client->createTransaction($data));
    }

    /**
     * {@inheritdoc}
     */
    public function getTransaction(string $transactionId): array
    {
        return $this->call(fn (): MCResponse => $this->client->getTransaction($transactionId));
    }

    /**
     * {@inheritdoc}
     */
    public function createRefund(string $transactionId, array $data): array
    {
        return $this->call(fn (): MCResponse => $this->client->createRefund($transactionId, $data));
    }

    /**
     * {@inheritdoc}
     */
    public function verifyMac(string $json, string $mac): bool
    {
        if ($json === '' || $mac === '') {
            return false;
        }

        try {
            // The API always emits upper-case MACs; normalising the incoming
            // value keeps the comparison case-insensitive without weakening it.
            return $this->client->verifyMac([
                'json' => $json,
                'mac' => strtoupper($mac),
            ]);
        } catch (MCException) {
            return false;
        }
    }

    /**
     * Run a SDK call and convert its result into a plain data array.
     *
     * @param callable(): MCResponse $request
     * @return array<string, mixed>
     * @throws InvalidResponseException When the API returns an error.
     */
    private function call(callable $request): array
    {
        try {
            $response = $request();
        } catch (MCException $e) {
            throw new InvalidResponseException(
                'MakeCommerce API request failed: '.$e->getMessage(),
                $e->getCode(),
                $e
            );
        }

        if (!is_array($response->body)) {
            throw new InvalidResponseException('Unexpected response from the MakeCommerce API.');
        }

        return $response->body;
    }

    /**
     * Version of this package reported as the module version.
     */
    private static function classVersion(): string
    {
        try {
            if (class_exists(\Composer\InstalledVersions::class)) {
                $version = \Composer\InstalledVersions::getPrettyVersion('nedarta/omnipay-makecommerce');

                if (is_string($version) && $version !== '') {
                    return $version;
                }
            }
        } catch (\OutOfBoundsException) {
            // The package itself is not installed through Composer
            // (e.g. a VCS checkout); fall through to the fallback version.
        }

        return '2.0.0';
    }
}
