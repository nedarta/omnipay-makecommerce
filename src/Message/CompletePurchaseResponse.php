<?php

declare(strict_types=1);

namespace nedarta\Omnipay\MakeCommerce\Message;

/**
 * MakeCommerce complete purchase response.
 *
 * Wraps the verified `payment_return` payload; status semantics are provided
 * by {@see AbstractResponse}.
 */
class CompletePurchaseResponse extends AbstractResponse
{
}
