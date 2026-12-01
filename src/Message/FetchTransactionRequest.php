<?php

declare(strict_types=1);

namespace nedarta\Omnipay\MakeCommerce\Message;

use Omnipay\Common\Exception\InvalidRequestException;

/**
 * MakeCommerce fetch transaction request.
 *
 * Retrieves the current state of a transaction directly from the API, using
 * the MakeCommerce transaction ID. Useful to reconcile a transaction when no
 * callback has arrived yet, or to double-check the status reported by a
 * browser return.
 */
class FetchTransactionRequest extends AbstractRequest
{
    /**
     * @inheritDoc
     *
     * @return array<string, string>
     */
    public function getData(): array
    {
        $transactionId = $this->getTransactionReference();

        if ($transactionId === null || $transactionId === '') {
            throw new InvalidRequestException(
                'The transactionReference parameter is required and must contain the MakeCommerce transaction ID.'
            );
        }

        return ['transaction' => (string) $transactionId];
    }

    /**
     * @inheritDoc
     *
     * @param array<string, string> $data
     * @return FetchTransactionResponse
     */
    public function sendData($data)
    {
        $transaction = $this->getClient()->getTransaction($data['transaction']);

        return $this->response = new FetchTransactionResponse($this, $transaction);
    }
}
