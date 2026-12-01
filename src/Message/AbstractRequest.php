<?php

declare(strict_types=1);

namespace nedarta\Omnipay\MakeCommerce\Message;

use nedarta\Omnipay\MakeCommerce\ApiClientInterface;
use nedarta\Omnipay\MakeCommerce\MakeCommerceApiClient;
use Omnipay\Common\Exception\InvalidRequestException;
use Omnipay\Common\Message\AbstractRequest as OmnipayAbstractRequest;
use Symfony\Component\HttpFoundation\Request as HttpRequest;

/**
 * Base class for all MakeCommerce requests.
 *
 * Holds the shared gateway parameters (credentials, preferred payment method,
 * customer language) and provides access to the MakeCommerce API client.
 */
abstract class AbstractRequest extends OmnipayAbstractRequest
{
    private ?ApiClientInterface $apiClient = null;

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
     * Get the locale.
     *
     * @return string|null Locale in ISO 639-1 / IETF format, e.g. `en` or `et_EE`.
     */
    public function getLocale(): ?string
    {
        return $this->getParameter('locale');
    }

    /**
     * Set the locale.
     *
     * @param string|null $value Locale in ISO 639-1 / IETF format, e.g. `en` or `et_EE`.
     * @return $this
     */
    public function setLocale(?string $value): self
    {
        return $this->setParameter('locale', $value);
    }

    /**
     * Get the customer language, falling back to the primary language of the locale.
     *
     * @return string|null Two-letter language code, or NULL when neither is set.
     */
    public function getLanguage(): ?string
    {
        $language = $this->getParameter('language');

        if ($language === null || $language === '') {
            $locale = $this->getLocale();

            if ($locale === null || $locale === '') {
                return null;
            }

            // Convert e.g. `et_EE` to the primary language subtag `et`.
            $language = strtok(str_replace('_', '-', $locale), '-');
        }

        $language = strtolower((string) $language);

        return $language !== '' ? $language : null;
    }

    /**
     * Set the customer language.
     *
     * @param string|null $value Two-letter language code, e.g. `en`.
     * @return $this
     */
    public function setLanguage(?string $value): self
    {
        return $this->setParameter('language', $value);
    }

    /**
     * Inject an API client instead of letting the request build one from the
     * configured credentials.
     *
     * Primarily useful in tests; in normal usage the client is created
     * automatically from the `shopId` and `keySecret` parameters.
     *
     * @param ApiClientInterface $apiClient The API client to use.
     * @return $this
     */
    public function setApiClient(ApiClientInterface $apiClient): self
    {
        $this->apiClient = $apiClient;

        return $this;
    }

    /**
     * Read a callback parameter from the HTTP request.
     *
     * Checks query (GET) first, then the request body (POST). Uses the
     * parameter bags directly because {@see HttpRequest::get()} was removed
     * in Symfony 7.
     */
    protected function getCallbackParameter(string $name): ?string
    {
        $value = $this->httpRequest->query->get($name) ?? $this->httpRequest->request->get($name);

        return is_string($value) && $value !== '' ? $value : null;
    }

    /**
     * Get the MakeCommerce API client.
     *
     * @throws InvalidRequestException When no client was injected and the credentials are missing.
     */
    protected function getClient(): ApiClientInterface
    {
        if ($this->apiClient !== null) {
            return $this->apiClient;
        }

        $shopId = (string) $this->getShopId();
        $secretKey = (string) $this->getKeySecret();

        if ($shopId === '' || $secretKey === '') {
            throw new InvalidRequestException(
                'Your shop ID and secret key are required to communicate with the MakeCommerce API.'
            );
        }

        return new MakeCommerceApiClient($shopId, $secretKey, (bool) $this->getTestMode());
    }
}
