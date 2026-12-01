<?php

declare(strict_types=1);

namespace nedarta\Omnipay\MakeCommerce\Message;

use Omnipay\Common\Exception\InvalidRequestException;
use Omnipay\Common\Message\NotificationInterface;

/**
 * MakeCommerce server-to-server notification request.
 *
 * MakeCommerce POSTs a `payment_return` message to the `notification_url`
 * configured on the transaction. The message body is form-encoded and carries
 * the same `json` and `mac` parameters as the browser return.
 *
 * The MAC is verified while parsing the notification; when the signature is
 * missing or invalid, {@see getData()} returns NULL and
 * {@see getTransactionStatus()} reports {@see NotificationInterface::STATUS_FAILED}.
 * The handler should still respond with HTTP 200 — MakeCommerce retries the
 * notification otherwise.
 *
 * @link https://developer.makecommerce.net/guides/custom-api/RegularPaymentFlow
 */
class AcceptNotification extends AbstractRequest implements NotificationInterface
{
    /** @var array<string, mixed>|null Verified notification payload; NULL when unverified. */
    private ?array $data = null;

    /** Whether the notification carried a valid MAC signature. */
    private bool $verified = false;

    /**
     * Initialize the request and verify the notification payload.
     *
     * @param array<string, mixed> $parameters Gateway parameters (credentials, ...).
     * @return $this
     */
    public function initialize(array $parameters = [])
    {
        parent::initialize($parameters);

        $json = $this->httpRequest->get('json');
        $mac = $this->httpRequest->get('mac');

        if (is_string($json) && $json !== '' && is_string($mac) && $mac !== '') {
            try {
                $verified = $this->getClient()->verifyMac($json, $mac);
            } catch (InvalidRequestException) {
                // Credentials are not configured; the payload cannot be verified.
                $verified = false;
            }

            if ($verified) {
                $payload = json_decode($json, true);

                if (is_array($payload)) {
                    $this->data = $payload;
                    $this->verified = true;
                }
            }
        }

        return $this;
    }

    /**
     * Whether the notification carried a valid MAC signature.
     */
    public function isSignatureValid(): bool
    {
        return $this->verified;
    }

    /**
     * Get the raw notification payload.
     *
     * @return array<string, mixed>|null NULL when the payload is missing or the MAC is invalid.
     */
    public function getData(): ?array
    {
        return $this->data;
    }

    /**
     * {@inheritdoc}
     *
     * Nothing is sent back to MakeCommerce; the notification endpoint must
     * simply respond with HTTP 200.
     */
    public function sendData($data): self
    {
        return $this;
    }

    /**
     * {@inheritdoc}
     */
    public function isSuccessful(): bool
    {
        return $this->getTransactionStatus() === NotificationInterface::STATUS_COMPLETED;
    }

    /**
     * {@inheritdoc}
     */
    public function isRedirect(): bool
    {
        return false;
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
     * Maps the MakeCommerce status onto the Omnipay notification statuses.
     * Note that refunded transactions report {@see NotificationInterface::STATUS_FAILED};
     * use {@see isRefunded()} to distinguish refunds from real failures.
     */
    public function getTransactionStatus(): string
    {
        $status = $this->getStatus();

        if ($status === null) {
            return NotificationInterface::STATUS_FAILED;
        }

        if (TransactionStatuses::isSuccessful($status)) {
            return NotificationInterface::STATUS_COMPLETED;
        }

        if (TransactionStatuses::isPending($status)) {
            return NotificationInterface::STATUS_PENDING;
        }

        return NotificationInterface::STATUS_FAILED;
    }

    /**
     * {@inheritdoc}
     */
    public function getMessage(): string
    {
        if (!$this->verified) {
            return 'The notification MAC signature is missing or invalid.';
        }

        $status = $this->getStatus();

        if ($status !== null && TransactionStatuses::isRefunded($status)) {
            return $status === TransactionStatuses::REFUNDED
                ? 'The transaction amount has been fully refunded.'
                : 'The transaction amount has been partially refunded.';
        }

        return '';
    }

    /**
     * The raw MakeCommerce transaction status of the notification.
     */
    public function getStatus(): ?string
    {
        $status = $this->data['status'] ?? null;

        return is_string($status) && $status !== '' ? $status : null;
    }
}
