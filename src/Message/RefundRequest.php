<?php

declare(strict_types=1);

namespace nedarta\Omnipay\MakeCommerce\Message;

/**
 * MakeCommerce refund request.
 *
 * Requests a full or partial refund for a previously completed transaction.
 * The amount is required; an optional `description` (or `comment`) parameter
 * is sent as the refund comment, which the API requires.
 */
class RefundRequest extends AbstractRequest
{
    /**
     * Get the refund comment.
     *
     * @return string|null Comment visible in the MakeCommerce merchant portal.
     */
    public function getComment(): ?string
    {
        return $this->getParameter('comment');
    }

    /**
     * Set the refund comment.
     *
     * The MakeCommerce API requires a comment on every refund; when neither
     * `comment` nor `description` is set, an empty comment is sent.
     *
     * @param string|null $value Comment visible in the MakeCommerce merchant portal.
     * @return $this
     */
    public function setComment(?string $value): self
    {
        return $this->setParameter('comment', $value);
    }

    /**
     * @inheritDoc
     *
     * @return array<string, mixed>
     */
    public function getData(): array
    {
        $this->validate('transactionReference', 'amount');

        $comment = $this->getComment();

        if ($comment === null || $comment === '') {
            $comment = $this->getDescription();
        }

        return [
            'amount' => $this->getAmount(),
            'comment' => (string) ($comment ?? ''),
        ];
    }

    /**
     * @inheritDoc
     *
     * @param array<string, mixed> $data
     * @return RefundResponse
     */
    public function sendData($data)
    {
        $transactionReference = (string) $this->getTransactionReference();

        $refund = $this->getClient()->createRefund($transactionReference, $data);

        return $this->response = new RefundResponse($this, $refund);
    }
}
