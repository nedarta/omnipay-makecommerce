<?php

declare(strict_types=1);

namespace nedarta\Omnipay\MakeCommerce\Message;

use Omnipay\Common\Message\RedirectResponseInterface;

/**
 * MakeCommerce purchase response.
 *
 * The customer still has to complete the payment, so the response is never
 * "successful"; instead it redirects to the MakeCommerce payment page
 * (or the preferred payment method) returned by the API.
 */
class PurchaseResponse extends AbstractResponse implements RedirectResponseInterface
{
    /** Payment method that shows the MakeCommerce payment method selection page. */
    public const REDIRECT_PAYMENT_METHOD = 'redirect';

    /**
     * Preferred payment method name; NULL means "use the MakeCommerce payment page".
     */
    private ?string $paymentMethod;

    /**
     * @param \nedarta\Omnipay\MakeCommerce\Message\AbstractRequest|\Omnipay\Common\Message\RequestInterface $request The initiating request.
     * @param array<string, mixed> $data Transaction data returned by the API.
     * @param string|null $paymentMethod Preferred payment method name.
     */
    public function __construct($request, array $data, ?string $paymentMethod = null)
    {
        parent::__construct($request, $data);
        $this->paymentMethod = $paymentMethod;
    }

    /**
     * {@inheritdoc}
     *
     * The payment is not completed yet; more steps are needed.
     */
    public function isSuccessful(): bool
    {
        return false;
    }

    /**
     * {@inheritdoc}
     */
    public function isRedirect(): bool
    {
        return $this->findPaymentMethodUrl() !== null;
    }

    /**
     * {@inheritdoc}
     */
    public function getRedirectUrl(): string
    {
        return $this->findPaymentMethodUrl() ?? '';
    }

    /**
     * {@inheritdoc}
     */
    public function getRedirectMethod(): string
    {
        return 'GET';
    }

    /**
     * {@inheritdoc}
     */
    public function getRedirectData(): array
    {
        return [];
    }

    /**
     * {@inheritdoc}
     *
     * The MakeCommerce transaction ID.
     */
    public function getTransactionReference(): ?string
    {
        $id = $this->data['id'] ?? null;

        return is_string($id) && $id !== '' ? $id : null;
    }

    /**
     * Find the redirect URL of the preferred payment method,
     * falling back to the MakeCommerce payment page.
     */
    private function findPaymentMethodUrl(): ?string
    {
        $paymentMethods = $this->data['payment_methods'] ?? null;

        if (!is_array($paymentMethods)) {
            return null;
        }

        foreach (array_filter([$this->paymentMethod, self::REDIRECT_PAYMENT_METHOD]) as $preferred) {
            foreach ($paymentMethods as $methods) {
                if (!is_array($methods)) {
                    continue;
                }

                foreach ($methods as $method) {
                    if (
                        is_array($method)
                        && ($method['name'] ?? null) === $preferred
                        && isset($method['url'])
                        && is_string($method['url'])
                        && $method['url'] !== ''
                    ) {
                        return $method['url'];
                    }
                }
            }
        }

        return null;
    }
}
