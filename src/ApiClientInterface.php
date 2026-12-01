<?php

declare(strict_types=1);

namespace nedarta\Omnipay\MakeCommerce;

use Omnipay\Common\Exception\InvalidResponseException;

/**
 * Minimal MakeCommerce API surface used by this gateway.
 *
 * Implementations wrap the official `maksekeskus/makecommerce-php-sdk` SDK.
 * The interface keeps the gateway message classes decoupled from SDK
 * internals and allows the API layer to be replaced with a test double.
 */
interface ApiClientInterface
{
    /**
     * Create a payment transaction.
     *
     * @param array<string, mixed> $data Transaction payload as defined by the API.
     * @return array<string, mixed> The created transaction.
     * @throws InvalidResponseException When the API rejects the request.
     */
    public function createTransaction(array $data): array;

    /**
     * Retrieve a transaction by its MakeCommerce transaction ID.
     *
     * @param string $transactionId MakeCommerce transaction ID.
     * @return array<string, mixed> The transaction data.
     * @throws InvalidResponseException When the API rejects the request.
     */
    public function getTransaction(string $transactionId): array;

    /**
     * Create a full or partial refund for a transaction.
     *
     * @param string $transactionId MakeCommerce transaction ID.
     * @param array<string, mixed> $data Refund payload (`amount`, `comment`).
     * @return array<string, mixed> The created refund.
     * @throws InvalidResponseException When the API rejects the request.
     */
    public function createRefund(string $transactionId, array $data): array;

    /**
     * Verify the MAC signature of a payment return or notification callback.
     *
     * @param string $json The raw `json` parameter of the callback.
     * @param string $mac The raw `mac` parameter of the callback.
     * @return bool TRUE when the MAC is valid, FALSE otherwise.
     */
    public function verifyMac(string $json, string $mac): bool;
}
