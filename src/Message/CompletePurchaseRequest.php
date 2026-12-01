<?php

declare(strict_types=1);

namespace nedarta\Omnipay\MakeCommerce\Message;

use Omnipay\Common\Exception\InvalidRequestException;
use Omnipay\Common\Exception\InvalidResponseException;

/**
 * MakeCommerce complete purchase request.
 *
 * Handles the `payment_return` message the customer's browser carries back to
 * the return/cancel URL (as GET query parameters) or the server-to-server
 * notification (as POST parameters).
 *
 * The callback consists of a `json` parameter containing the transaction
 * status and a `mac` parameter proving its integrity. The MAC is verified
 * before the payload is trusted; a missing or invalid signature aborts the
 * request with an exception instead of reporting a payment result.
 *
 * @link https://developer.makecommerce.net/guides/custom-api/RegularPaymentFlow
 */
class CompletePurchaseRequest extends AbstractRequest
{
    /**
     * Get the verified callback payload.
     *
     * @return array<string, mixed> The decoded `json` parameter of the callback.
     * @throws InvalidRequestException When the callback is missing the `json` or `mac` parameter.
     * @throws InvalidResponseException When the MAC signature is invalid or the payload is malformed.
     */
    public function getData(): array
    {
        $json = $this->httpRequest->get('json');
        $mac = $this->httpRequest->get('mac');

        if (!is_string($json) || $json === '' || !is_string($mac) || $mac === '') {
            throw new InvalidRequestException('The payment callback is missing its "json" or "mac" parameter.');
        }

        if (!$this->getClient()->verifyMac($json, $mac)) {
            throw new InvalidResponseException('The payment callback MAC signature is invalid.');
        }

        $payload = json_decode($json, true);

        if (!is_array($payload)) {
            throw new InvalidResponseException('The payment callback "json" parameter is malformed.');
        }

        return $payload;
    }

    /**
     * @inheritDoc
     *
     * @param array<string, mixed> $data
     * @return CompletePurchaseResponse
     */
    public function sendData($data)
    {
        return $this->response = new CompletePurchaseResponse($this, $data);
    }
}
