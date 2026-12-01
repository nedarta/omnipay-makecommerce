<?php

declare(strict_types=1);

namespace nedarta\Omnipay\MakeCommerce\Message;

/**
 * MakeCommerce fetch transaction response.
 *
 * Wraps the transaction data returned by the API; status semantics are
 * provided by {@see AbstractResponse}.
 */
class FetchTransactionResponse extends AbstractResponse
{
    /**
     * {@inheritdoc}
     *
     * The MakeCommerce transaction ID. Transaction objects returned by the
     * API carry it in `id`; the value is preserved unchanged.
     */
    public function getTransactionReference(): ?string
    {
        $id = $this->data['id'] ?? $this->data['transaction'] ?? null;

        return is_string($id) && $id !== '' ? $id : null;
    }
}
