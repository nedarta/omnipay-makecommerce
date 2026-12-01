<?php

declare(strict_types=1);

namespace nedarta\Omnipay\MakeCommerce;

use nedarta\Omnipay\MakeCommerce\Message\AcceptNotification;
use nedarta\Omnipay\MakeCommerce\Message\CompletePurchaseRequest;
use nedarta\Omnipay\MakeCommerce\Message\FetchTransactionRequest;
use nedarta\Omnipay\MakeCommerce\Message\PurchaseRequest;
use nedarta\Omnipay\MakeCommerce\Message\PurchaseResponse;
use nedarta\Omnipay\MakeCommerce\Message\RefundRequest;
use Omnipay\Common\AbstractGateway;
use Omnipay\Common\Message\AbstractRequest;

/**
 * MakeCommerce gateway (Maksekeskus AS).
 *
 * Supports creating transactions with a redirect to the MakeCommerce payment
 * page, verifying signed payment callbacks and server notifications,
 * retrieving transaction details and creating full or partial refunds.
 *
 * @link https://developer.makecommerce.net/
 */
class Gateway extends AbstractGateway
{
    /**
     * Get the gateway display name.
     */
    public function getName(): string
    {
        return 'MakeCommerce';
    }

    /**
     * Get the gateway default parameters.
     *
     * @return array<string, mixed>
     */
    public function getDefaultParameters(): array
    {
        return [
            'shopId' => '',
            // Deprecated: kept for backwards compatibility, not used by the API.
            'keyPublishable' => '',
            'keySecret' => '',
            'paymentMethod' => PurchaseResponse::REDIRECT_PAYMENT_METHOD,
            'testMode' => false,
        ];
    }

    /**
     * Get the shop ID.
     *
     * @return string|null The shop ID from the MakeCommerce merchant portal.
     */
    public function getShopId(): ?string
    {
        return $this->getParameter('shopId');
    }

    /**
     * Set the shop ID.
     *
     * @param string|null $value The shop ID from the MakeCommerce merchant portal.
     * @return $this
     */
    public function setShopId(?string $value): self
    {
        return $this->setParameter('shopId', $value);
    }

    /**
     * Get the publishable key.
     *
     * @deprecated The publishable key is not used by the current MakeCommerce
     *             API integration and is accepted for backwards compatibility only.
     * @return string|null The publishable key, if one was configured.
     */
    public function getKeyPublishable(): ?string
    {
        return $this->getParameter('keyPublishable');
    }

    /**
     * Set the publishable key.
     *
     * @deprecated The publishable key is not used by the current MakeCommerce
     *             API integration and is accepted for backwards compatibility only.
     * @param string|null $value The publishable key.
     * @return $this
     */
    public function setKeyPublishable(?string $value): self
    {
        return $this->setParameter('keyPublishable', $value);
    }

    /**
     * Get the secret API key.
     *
     * @return string|null The secret API key from the MakeCommerce merchant portal.
     */
    public function getKeySecret(): ?string
    {
        return $this->getParameter('keySecret');
    }

    /**
     * Set the secret API key.
     *
     * @param string|null $value The secret API key from the MakeCommerce merchant portal.
     * @return $this
     */
    public function setKeySecret(?string $value): self
    {
        return $this->setParameter('keySecret', $value);
    }

    /**
     * Get the preferred payment method.
     *
     * @return string|null Payment method name as returned by the API
     *                     (for example `swedbank`), or `redirect` for the
     *                     MakeCommerce payment method selection page.
     */
    public function getPaymentMethod(): ?string
    {
        return $this->getParameter('paymentMethod');
    }

    /**
     * Set the preferred payment method.
     *
     * @param string|null $value Payment method name as returned by the API,
     *                           or `redirect` for the MakeCommerce payment page.
     * @return $this
     */
    public function setPaymentMethod(?string $value): self
    {
        return $this->setParameter('paymentMethod', $value);
    }

    /**
     * {@inheritdoc}
     *
     * @return PurchaseRequest|AbstractRequest
     */
    public function purchase(array $parameters = [])
    {
        return $this->createRequest(PurchaseRequest::class, $parameters);
    }

    /**
     * {@inheritdoc}
     *
     * @return CompletePurchaseRequest|AbstractRequest
     */
    public function completePurchase(array $parameters = [])
    {
        return $this->createRequest(CompletePurchaseRequest::class, $parameters);
    }

    /**
     * {@inheritdoc}
     *
     * @return AcceptNotification|AbstractRequest
     */
    public function acceptNotification(array $parameters = [])
    {
        return $this->createRequest(AcceptNotification::class, $parameters);
    }

    /**
     * {@inheritdoc}
     *
     * @return RefundRequest|AbstractRequest
     */
    public function refund(array $parameters = [])
    {
        return $this->createRequest(RefundRequest::class, $parameters);
    }

    /**
     * {@inheritdoc}
     *
     * @return FetchTransactionRequest|AbstractRequest
     */
    public function fetchTransaction(array $parameters = [])
    {
        return $this->createRequest(FetchTransactionRequest::class, $parameters);
    }
}
