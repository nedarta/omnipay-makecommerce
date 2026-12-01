<?php

declare(strict_types=1);

namespace nedarta\Omnipay\MakeCommerce\Message;

use Omnipay\Common\Message\RedirectResponseInterface;

/**
 * MakeCommerce purchase request.
 *
 * Creates a transaction on the MakeCommerce API. The returned response points
 * to the payment page or a specific payment method where the customer must be
 * redirected to complete the payment.
 */
class PurchaseRequest extends AbstractRequest
{
    /**
     * @inheritDoc
     *
     * @return array<string, mixed>
     */
    public function getData(): array
    {
        $this->validate('amount', 'currency', 'transactionId', 'returnUrl', 'cancelUrl', 'notifyUrl', 'clientIp');

        $data = [
            'transaction' => [
                'amount' => $this->getAmount(),
                'currency' => strtoupper((string) $this->getCurrency()),
                'reference' => $this->getTransactionId(),
                'transaction_url' => [
                    'return_url' => [
                        'url' => $this->getReturnUrl(),
                        'method' => 'GET',
                    ],
                    'cancel_url' => [
                        'url' => $this->getCancelUrl(),
                        'method' => 'GET',
                    ],
                    'notification_url' => [
                        'url' => $this->getNotifyUrl(),
                        'method' => 'POST',
                    ],
                ],
            ],
            'customer' => [
                'ip' => $this->getClientIp(),
            ],
        ];

        $description = $this->getDescription();

        if ($description !== null && $description !== '') {
            $data['transaction']['merchant_data'] = $description;
        }

        $language = $this->getLanguage();

        if ($language !== null) {
            $data['customer']['locale'] = $language;
        }

        $card = $this->getCard();

        if ($card !== null) {
            $email = $card->getEmail();

            if ($email !== null && $email !== '') {
                $data['customer']['email'] = $email;
            }

            $country = $card->getBillingCountry();

            if ($country !== null && $country !== '') {
                $data['customer']['country'] = strtoupper($country);
            }
        }

        return $data;
    }

    /**
     * @inheritDoc
     *
     * @param array<string, mixed> $data
     * @return PurchaseResponse|RedirectResponseInterface
     */
    public function sendData($data)
    {
        $transaction = $this->getClient()->createTransaction($data);

        return $this->response = new PurchaseResponse($this, $transaction, $this->getPaymentMethod());
    }
}
