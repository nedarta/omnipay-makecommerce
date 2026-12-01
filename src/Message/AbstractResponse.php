<?php

declare(strict_types=1);

namespace nedarta\Omnipay\MakeCommerce\Message;

use Omnipay\Common\Message\AbstractResponse as OmnipayAbstractResponse;

/**
 * Base class for MakeCommerce responses that carry a transaction payload.
 *
 * Provides status accessors mapped from the MakeCommerce transaction status
 * onto the Omnipay response semantics.
 */
abstract class AbstractResponse extends OmnipayAbstractResponse
{
    /**
     * Get the raw MakeCommerce transaction status.
     *
     * @return string|null One of the {@see TransactionStatuses} constants, or NULL when unknown.
     */
    public function getStatus(): ?string
    {
        $status = $this->data['status'] ?? null;

        return is_string($status) && $status !== '' ? $status : null;
    }

    /**
     * {@inheritdoc}
     *
     * TRUE only when MakeCommerce reports the transaction as `COMPLETED`.
     */
    public function isSuccessful(): bool
    {
        $status = $this->getStatus();

        return $status !== null && TransactionStatuses::isSuccessful($status);
    }

    /**
     * {@inheritdoc}
     *
     * TRUE while the payment is still in progress (`CREATED`, `PENDING`, `APPROVED`).
     */
    public function isPending(): bool
    {
        $status = $this->getStatus();

        return $status !== null && TransactionStatuses::isPending($status);
    }

    /**
     * {@inheritdoc}
     *
     * TRUE when the payment was cancelled or expired.
     */
    public function isCancelled(): bool
    {
        $status = $this->getStatus();

        return $status !== null && TransactionStatuses::isCancelled($status);
    }

    /**
     * Whether the transaction was partially or fully refunded.
     */
    public function isRefunded(): bool
    {
        $status = $this->getStatus();

        return $status !== null && TransactionStatuses::isRefunded($status);
    }

    /**
     * {@inheritdoc}
     *
     * The merchant reference that was sent with the purchase request.
     */
    public function getTransactionId(): ?string
    {
        $reference = $this->data['reference'] ?? null;

        return is_string($reference) && $reference !== '' ? $reference : null;
    }

    /**
     * {@inheritdoc}
     *
     * The MakeCommerce transaction ID.
     */
    public function getTransactionReference(): ?string
    {
        $transaction = $this->data['transaction'] ?? null;

        return is_string($transaction) && $transaction !== '' ? $transaction : null;
    }

    /**
     * {@inheritdoc}
     *
     * The raw MakeCommerce transaction status.
     */
    public function getCode(): ?string
    {
        return $this->getStatus();
    }
}
