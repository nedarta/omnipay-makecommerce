<?php

declare(strict_types=1);

namespace nedarta\Omnipay\MakeCommerce\Message;

use Omnipay\Common\Message\AbstractResponse as OmnipayAbstractResponse;

/**
 * MakeCommerce refund response.
 *
 * A refund accepted by the API starts out as `CREATED`/`PENDING` and only
 * later reaches `SETTLED`. The response therefore reports success for any
 * accepted refund; use {@see isPending()} to check whether the money has
 * actually been returned yet.
 */
class RefundResponse extends OmnipayAbstractResponse
{
    /**
     * The raw MakeCommerce refund status.
     *
     * @return string|null One of the {@see TransactionStatuses} refund constants, or NULL when unknown.
     */
    public function getStatus(): ?string
    {
        $status = $this->data['status'] ?? null;

        return is_string($status) && $status !== '' ? $status : null;
    }

    /**
     * {@inheritdoc}
     *
     * TRUE when the API accepted the refund (`CREATED`, `PENDING` or `SETTLED`).
     * Failed requests raise an exception in the request instead.
     */
    public function isSuccessful(): bool
    {
        $status = $this->getStatus();

        return $status === null || TransactionStatuses::refundIsSuccessful($status);
    }

    /**
     * {@inheritdoc}
     *
     * TRUE while the refund has not been settled yet.
     */
    public function isPending(): bool
    {
        $status = $this->getStatus();

        return $status !== null && TransactionStatuses::refundIsPending($status);
    }

    /**
     * {@inheritdoc}
     *
     * TRUE when the refund was cancelled.
     */
    public function isCancelled(): bool
    {
        $status = $this->getStatus();

        return $status !== null && TransactionStatuses::refundIsCancelled($status);
    }

    /**
     * {@inheritdoc}
     *
     * The MakeCommerce refund ID.
     */
    public function getTransactionReference(): ?string
    {
        $id = $this->data['id'] ?? null;

        return is_string($id) && $id !== '' ? $id : null;
    }

    /**
     * {@inheritdoc}
     *
     * The MakeCommerce transaction ID the refund was created for.
     */
    public function getTransactionId(): ?string
    {
        $transaction = $this->data['transaction'] ?? null;

        return is_string($transaction) && $transaction !== '' ? $transaction : null;
    }

    /**
     * {@inheritdoc}
     *
     * The raw MakeCommerce refund status.
     */
    public function getCode(): ?string
    {
        return $this->getStatus();
    }
}
