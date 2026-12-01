# Omnipay: MakeCommerce

**MakeCommerce (Maksekeskus) driver for the Omnipay PHP payment processing library**

[Omnipay](https://github.com/thephpleague/omnipay) is a framework-agnostic, multi-gateway payment
processing library for PHP. This package implements
[MakeCommerce](https://makecommerce.net/) — the payment platform of [Maksekeskus AS](https://maksekeskus.ee/) —
support for Omnipay, using the official
[`maksekeskus/makecommerce-php-sdk`](https://github.com/maksekeskus/makecommerce-php-sdk).

## Features

* Create payment transactions (bank links, cards, pay-later) with a redirect
  to the MakeCommerce payment page or a specific payment method.
* Verified handling of browser returns and server-to-server notifications
  (MAC signature verification on every callback).
* Transaction status mapping onto Omnipay response semantics
  (successful / pending / cancelled / refunded).
* Transaction retrieval (`fetchTransaction`) for reconciliation.
* Full and partial refunds.
* Test and production environments.
* All amounts are handled as strings — no floating-point arithmetic.

## Requirements

* PHP 8.1 or newer
* The `json` PHP extension
* [Omnipay Common](https://github.com/thephpleague/omnipay) 3.x

## Installation

The package is installed via [Composer](https://getcomposer.org/):

```bash
composer require nedarta/omnipay-makecommerce
```

## Getting credentials

1. Sign up at [MakeCommerce](https://merchant.maksekeskus.ee/) (production) or
   [merchant.test.maksekeskus.ee](https://merchant.test.maksekeskus.ee/) (test).
2. Create a shop in the merchant portal and copy the **Shop ID** and the
   **secret API key**.

For quick experiments you can use the public test credentials from the
[MakeCommerce PHP SDK](https://github.com/maksekeskus/makecommerce-php-sdk).

## Gateway registration and initialization

Register the gateway using its fully qualified class name (the package uses
its own `nedarta` namespace, so the short-name lookup `Omnipay::create('MakeCommerce')`
will not find it):

```php
use nedarta\Omnipay\MakeCommerce\Gateway;
use Omnipay\Omnipay;

$gateway = Omnipay::create(Gateway::class);
```

Or instantiate it directly:

```php
use nedarta\Omnipay\MakeCommerce\Gateway;

$gateway = new Gateway();
```

Then configure it:

```php
$gateway->setShopId('your-shop-id');
$gateway->setKeySecret('your-secret-api-key');
$gateway->setTestMode(true); // use the test environment
```

## Configuration options

| Parameter | Setter | Default | Description |
| --- | --- | --- | --- |
| `shopId` | `setShopId()` | `''` | Shop ID from the merchant portal. |
| `keySecret` | `setKeySecret()` | `''` | Secret API key from the merchant portal. |
| `keyPublishable` | `setKeyPublishable()` | `''` | **Deprecated.** Accepted for backwards compatibility; the current API integration does not use it. |
| `paymentMethod` | `setPaymentMethod()` | `'redirect'` | Preferred payment method for the redirect: `'redirect'` shows the MakeCommerce payment method selection page; any method name returned by the API (e.g. `'swedbank'`, `'liisi_ee'`) redirects straight to that method. Falls back to `'redirect'` when the preferred method is unavailable. |
| `testMode` | `setTestMode()` | `false` | `true` uses `https://api.test.maksekeskus.ee`, `false` uses `https://api.maksekeskus.ee`. |

## Supported Omnipay methods

| Method | Supported | Notes |
| --- | --- | --- |
| `purchase()` | yes | Creates a transaction and returns a redirect response. |
| `completePurchase()` | yes | Verifies the signed `payment_return` callback. |
| `acceptNotification()` | yes | Handles server-to-server notifications. |
| `fetchTransaction()` | yes | Retrieves transaction details from the API. |
| `refund()` | yes | Full and partial refunds. |
| `authorize()` / `capture()` / `void()` | no | Not offered by the MakeCommerce checkout API. |

---

## Complete end-to-end payment example

The payment flow has four parts: create a transaction, redirect the customer,
handle the browser return, and confirm via the server notification.

### 1. Create the payment (e.g. `checkout.php`)

```php
use nedarta\Omnipay\MakeCommerce\Gateway;
use Omnipay\Common\Exception\InvalidRequestException;
use Omnipay\Common\Exception\InvalidResponseException;
use Omnipay\Omnipay;

require __DIR__ . '/vendor/autoload.php';

$gateway = Omnipay::create(Gateway::class);
$gateway->setShopId(getenv('MC_SHOP_ID'));
$gateway->setKeySecret(getenv('MC_SECRET_KEY'));
$gateway->setTestMode(true);

try {
    $response = $gateway->purchase([
        'amount'        => '49.90',                    // string, never a float
        'currency'      => 'EUR',
        'transactionId' => 'ORDER-123',                // your order identifier
        'description'   => 'Order #123',
        'clientIp'      => $_SERVER['REMOTE_ADDR'],    // required by MakeCommerce
        'returnUrl'     => 'https://example.com/payment/return',
        'cancelUrl'     => 'https://example.com/payment/cancel',
        'notifyUrl'     => 'https://example.com/payment/notify',
        'card'          => [                           // optional customer information
            'email'           => 'customer@example.com',
            'billing_country' => 'EE',
        ],
        'language'      => 'en',                       // optional payment page language
    ])->send();

    if ($response->isRedirect()) {
        // Store the MakeCommerce transaction ID with your order:
        // $response->getTransactionReference()
        $response->redirect(); // sends the redirect and exits
    }

    // No payment methods available — show an error.
    http_response_code(503);
    echo 'Payment is currently unavailable.';

} catch (InvalidRequestException $e) {
    http_response_code(400);
    echo 'Invalid payment request: ' . htmlspecialchars($e->getMessage());
} catch (InvalidResponseException $e) {
    http_response_code(502);
    echo 'MakeCommerce error: ' . htmlspecialchars($e->getMessage());
}
```

### 2. Redirecting the customer

When `$response->isRedirect()` is `TRUE`, send the customer to the payment
page with `$response->redirect()` (a standard `Location` header redirect), or
read the URL yourself with `$response->getRedirectUrl()`:

```php
header('Location: ' . $response->getRedirectUrl());
exit;
```

### 3. Handling the return URL (`/payment/return`)

After the customer finishes (or cancels) the payment, MakeCommerce redirects
them to `returnUrl` / `cancelUrl` with `json` and `mac` parameters. The
signature **must** be verified before anything in the payload is trusted —
`completePurchase()` does this for you and throws on failure:

```php
use Omnipay\Common\Exception\InvalidRequestException;
use Omnipay\Common\Exception\InvalidResponseException;

try {
    $response = $gateway->completePurchase()->send();
} catch (InvalidRequestException $e) {
    // Callback is missing the "json" or "mac" parameter.
    exit;
} catch (InvalidResponseException $e) {
    // Invalid MAC signature or malformed payload — do not trust the data.
    http_response_code(400);
    exit;
}

if ($response->isSuccessful()) {
    // COMPLETED — the payment has been made. Deliver the goods *once*
    // (the same message can arrive more than once).
    markOrderPaid('ORDER-123', $response->getTransactionReference());
} elseif ($response->isPending()) {
    // CREATED / PENDING / APPROVED — payment still in progress.
} elseif ($response->isCancelled()) {
    // CANCELLED / EXPIRED.
} elseif ($response->isRefunded()) {
    // PART_REFUNDED / REFUNDED.
}
```

The browser return is a *convenience* only — always rely on the server
notification (or `fetchTransaction()`) as the authoritative confirmation,
because the customer may never reach the return URL.

### 4. Handling the server notification (`/payment/notify`, POST)

MakeCommerce POSTs the same signed `payment_return` message to
`notifyUrl`. Respond with HTTP 200 quickly; run your business logic after
sending the response. MakeCommerce retries once after 10 minutes if no 2xx
is returned within 30 seconds. If you restrict requests by IP, whitelist
`54.216.62.172` (production) or `52.16.36.6` (test).

```php
try {
    $notification = $gateway->acceptNotification()->send();
} catch (InvalidRequestException $e) {
    http_response_code(400);
    exit;
}

// Make sure the order is only processed once — notifications can repeat.
if ($notification->getTransactionStatus() === \Omnipay\Common\Message\NotificationInterface::STATUS_COMPLETED) {
    markOrderPaid($notification->getTransactionId(), $notification->getTransactionReference());
}

http_response_code(200); // always acknowledge, even for invalid signatures
```

## MAC verification

Every `payment_return` message carries two fields:

* `json` — the message payload (amount, currency, status, reference, transaction, ...).
* `mac` — `UPPERCASE(HEX(SHA-512(json + secret_key)))`.

The gateway verifies the MAC for you in `completePurchase()` and
`acceptNotification()`:

* The raw `json` string and the secret key are concatenated and hashed with
  SHA-512; the hash is compared with the received `mac` in constant time.
* The comparison is case-insensitive (incoming MACs are normalised).
* If the MAC is invalid, `completePurchase()` throws
  `Omnipay\Common\Exception\InvalidResponseException` and
  `acceptNotification()` reports an invalid signature — the payload must
  never be trusted or processed.

If you need to check a signature manually:

```php
use nedarta\Omnipay\MakeCommerce\MakeCommerceApiClient;

$client = new MakeCommerceApiClient($shopId, $secretKey, true);
$valid = $client->verifyMac($_GET['json'], $_GET['mac']);
```

## Checking transaction status

Use `fetchTransaction()` to retrieve the current state of a transaction
directly from the API — useful for reconciliation and for double-checking a
browser return:

```php
$response = $gateway->fetchTransaction([
    'transactionReference' => 'f291af44-8d3c-4dc8-b4a9-31592023aae3', // MakeCommerce transaction ID
])->send();

if ($response->isSuccessful()) {
    // Transaction status is COMPLETED.
}
$response->getCode(); // raw MakeCommerce status, e.g. "PENDING"
```

## Status mapping

| MakeCommerce status | `isSuccessful()` | `isPending()` | `isCancelled()` | `isRefunded()` | Notification status |
| --- | :---: | :---: | :---: | :---: | --- |
| `CREATED` | no | yes | no | no | `pending` |
| `PENDING` | no | yes | no | no | `pending` |
| `APPROVED` | no | yes | no | no | `pending` |
| `COMPLETED` | yes | no | no | no | `completed` |
| `CANCELLED` | no | no | yes | no | `failed` |
| `EXPIRED` | no | no | yes | no | `failed` |
| `PART_REFUNDED` | no | no | no | yes | `failed` |
| `REFUNDED` | no | no | no | yes | `failed` |

> Refunded transactions report the notification status `failed` because the
> Omnipay `NotificationInterface` has no dedicated refund status. Use
> `isRefunded()` to distinguish refunds from real failures.

## Refunds

`refund()` creates a full or partial refund for a completed transaction:

```php
// Full refund
$response = $gateway->refund([
    'transactionReference' => 'f291af44-8d3c-4dc8-b4a9-31592023aae3',
    'amount'               => '49.90',
    'comment'              => 'Customer returned the goods', // required by the API
])->send();

// Partial refund
$response = $gateway->refund([
    'transactionReference' => 'f291af44-8d3c-4dc8-b4a9-31592023aae3',
    'amount'               => '10.00',
    'comment'              => 'One item returned',
])->send();

if ($response->isSuccessful()) {
    // Refund accepted; `isPending()` is TRUE until it has been settled.
    $response->getTransactionReference(); // MakeCommerce refund ID
}
```

The `comment` parameter falls back to the request `description` and defaults
to an empty string. Refund statuses are `CREATED`, `PENDING`, `SETTLED`,
`CANCELLED` and `FAILED`; a refund that is not accepted raises an exception.

## Error handling

All failures surface as Omnipay exceptions:

| Exception | When |
| --- | --- |
| `Omnipay\Common\Exception\InvalidRequestException` | Missing or invalid request parameters (amount, currency, URLs, credentials, callback parameters). |
| `Omnipay\Common\Exception\InvalidResponseException` | API errors (invalid credentials, validation failure, HTTP 4xx/5xx), invalid MAC signature, malformed callback payload. |

```php
try {
    $response = $gateway->purchase([...])->send();
} catch (InvalidRequestException $e) {
    // Fix your request.
} catch (InvalidResponseException $e) {
    // Inspect $e->getCode() (HTTP status) and $e->getMessage().
}
```

## Gateway parameters

Parameters can be set on the gateway (they are inherited by every request) or
passed per request:

```php
$gateway->purchase([
    'amount'               => '49.90',   // decimal string, required
    'currency'             => 'EUR',     // ISO 4217, required
    'transactionId'        => 'ORDER-123', // your reference, required
    'description'          => 'Order #123', // optional, sent as merchant_data
    'clientIp'             => '203.0.113.10', // required
    'returnUrl'            => 'https://example.com/payment/return', // required
    'cancelUrl'            => 'https://example.com/payment/cancel',  // required
    'notifyUrl'            => 'https://example.com/payment/notify',  // required
    'card'                 => ['email' => '...', 'billing_country' => 'EE'], // optional
    'language'             => 'en',      // optional (or `locale` => 'et_EE')
    'transactionReference' => '...',     // fetchTransaction / refund only
    'comment'              => '...',     // refund only
]);
```

The return and cancel URLs receive the callback as **GET** query parameters;
the notification URL receives it as a form-encoded **POST** body.

## Troubleshooting

**"Your shop ID and secret key are required"** — `setShopId()` /
`setKeySecret()` were not called (or the credentials are empty strings) before
sending a request that talks to the API.

**"MakeCommerce API request failed"** — the API rejected the request. Check
the HTTP status in the exception code: `401` wrong credentials, `400` invalid
payload (remember: amounts are strings, `customer.ip` is required). Test your
credentials against the test environment with `setTestMode(true)`.

**"The payment callback MAC signature is invalid"** — the `json`/`mac` pair
does not match your secret key. Verify that you are using the secret key of
the *same shop/environment* the transaction was created in, and that nothing
(mod proxies, re-encoding, framework request handling) altered the raw
`json` parameter. Never trust callback data after this error.

**Notification never arrives** — MakeCommerce must receive an HTTP 2xx within
30 seconds; long-running business logic belongs after the response. Check IP
whitelisting (`54.216.62.172` production / `52.16.36.6` test) and that the
notification URL is reachable from the internet.

**Same callback received twice** — this is expected; MakeCommerce may deliver
the `payment_return` message multiple times. Make your handling idempotent.

## Official documentation

* [MakeCommerce developer portal](https://developer.makecommerce.net/)
* [MakeCommerce API reference](https://developer.makecommerce.net/api/)
* [Regular payment flow](https://developer.makecommerce.net/guides/custom-api/RegularPaymentFlow)
* [Refunds guide](https://developer.makecommerce.net/guides/custom-api/refunds)
* [MakeCommerce PHP SDK](https://github.com/maksekeskus/makecommerce-php-sdk)
* [Merchant portal (production)](https://merchant.maksekeskus.ee/) ·
  [Merchant portal (test)](https://merchant.test.maksekeskus.ee/)

## Support

For general Omnipay questions, post on
[Stack Overflow](https://stackoverflow.com/questions/tagged/omnipay) with the
[`omnipay`](https://stackoverflow.com/questions/tagged/omnipay) tag. Bugs and
feature requests for this driver go to the
[GitHub issue tracker](https://github.com/nedarta/omnipay-makecommerce/issues).

## Credits

This driver is a complete modernisation of the original Omnipay Maksekeskus
package — original idea by [Stanislav Prokopov](https://github.com/ophpl/omnipay-maksekeskus).

## License

This package is released under the [MIT license](LICENSE).
