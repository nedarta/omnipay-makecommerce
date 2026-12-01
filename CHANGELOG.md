# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [2.0.1] - 2026-12-01

### Fixed

- Symfony 7 compatibility: `Symfony\Component\HttpFoundation\Request::get()`
  was removed in Symfony 7 (which `omnipay/common` permits); callback
  parameter handling now reads the `json`/`mac` parameters from the query and
  request parameter bags directly. Previously `acceptNotification()` (and
  `completePurchase()` on Symfony 7 installs) could fatal when instantiated.

## [2.0.0] - 2026-12-01

Complete modernisation of the package. **This is a breaking release** — see
the migration notes below.

### Added

- Full and partial refunds via the standard Omnipay `refund()` interface.
- Transaction retrieval via `fetchTransaction()` for reconciliation.
- Support for the server-to-server notification (`acceptNotification()`)
  with MAC verification and explicit `isSignatureValid()` signalling.
- Shared MakeCommerce status mapping (`TransactionStatuses`) used by all
  responses: successful / pending / cancelled / refunded.
- Injectable API client (`ApiClientInterface`) so gateway messages can be
  tested without network access and stay decoupled from SDK internals.
- Automated test suite (PHPUnit 10) covering purchase, complete purchase,
  notifications, refunds, transaction fetching, MAC verification
  (including tampered payloads, wrong secrets and malformed callbacks),
  missing credentials and API error mapping.
- PHPStan (level 5) and PHP-CS-Fixer (PSR-12) configurations.
- CI workflows for PHP 8.1–8.4 (tests, style, static analysis).
- Complete developer documentation in the README.

### Changed

- **Namespace** migrated from `Omnipay\Maksekeskus` to
  `nedarta\Omnipay\MakeCommerce` (PSR-4: `src/`, PSR-12 coding style,
  strict types, English PHPDoc).
- **Package name** changed from `ophpl/omnipay-maksekeskus` to
  `nedarta/omnipay-makecommerce`.
- **Payment SDK** migrated from the deprecated
  [`maksekeskus/maksekeskus-php`](https://github.com/maksekeskus/maksekeskus-php)
  to the official
  [`maksekeskus/makecommerce-php-sdk`](https://github.com/maksekeskus/makecommerce-php-sdk)
  (PHP ^8.1, Guzzle 7).
- Gateway display name changed from `Maksekeskus` to `MakeCommerce`.
- Return and cancel URLs now receive the callback as GET query parameters;
  the notification URL keeps receiving a form-encoded POST body (matches the
  current official API integration examples).
- Minimum PHP version raised to 8.1; PHPUnit 10, PHPStan 2 and PHP-CS-Fixer 3
  added as development dependencies.
- The publishable key (`keyPublishable`) is accepted but deprecated — the
  current API integration only uses the shop ID and secret key.

### Fixed

- `completePurchase()` no longer emits an undefined-variable warning and
  silently processes forged callbacks when MAC verification fails; it now
  throws before the payload is trusted.
- Refunded transactions (`PART_REFUNDED` / `REFUNDED`) are no longer reported
  as *cancelled*; they map to `isRefunded()` and the notification status
  `failed`.
- API and network failures are reported as
  `Omnipay\Common\Exception\InvalidResponseException` instead of being
  mislabelled as invalid requests.

### Removed

- Dependency on the deprecated `maksekeskus/maksekeskus-php` SDK.
- References to the obsolete `Omnipay\Maksekeskus` namespace throughout the
  source, tests and documentation.

### Migration notes

1. Change the Composer requirement to `nedarta/omnipay-makecommerce`.
2. Replace all `Omnipay\Maksekeskus\...` occurrences in your code with
   `nedarta\Omnipay\MakeCommerce\...`.
3. Replace `Omnipay::create('Maksekeskus')` with
   `Omnipay::create(\nedarta\Omnipay\MakeCommerce\Gateway::class)`.
4. The publishable key is no longer used and can be removed from your
   configuration (the setter still exists for compatibility).
5. If your return/cancel endpoints read POST parameters, switch to reading
   GET query parameters (or handle both).
6. PHP 8.1 or newer is required.
