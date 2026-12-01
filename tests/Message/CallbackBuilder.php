<?php

declare(strict_types=1);

namespace nedarta\Omnipay\MakeCommerce\Tests\Message;

/**
 * Test helper for building signed MakeCommerce payment callbacks.
 */
trait CallbackBuilder
{
    /**
     * Build a signed callback pair for the given payload.
     *
     * @param array<string, mixed> $payload
     * @return array{json: string, mac: string}
     */
    protected function buildCallback(array $payload, string $secret = 'mac-secret'): array
    {
        $json = (string) json_encode($payload);

        return [
            'json' => $json,
            'mac' => strtoupper(hash('sha512', $json.$secret)),
        ];
    }
}
