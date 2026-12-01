# Contributing Guidelines

Thank you for considering contributing to `nedarta/omnipay-makecommerce`!

* Fork the project and create a feature branch.
* Make your feature addition or bug fix.
* Add tests for it. This is important so we don't break it in a future version
  unintentionally. Tests must not require real credentials or network access —
  mock the `ApiClientInterface`.
* Ensure your code follows the [PSR-12](https://www.php-fig.org/psr/psr-12/)
  coding style and passes all quality checks:

  ```bash
  composer install
  composer check   # syntax, composer validation, style, phpstan, phpunit
  ```

  Individual steps: `composer test`, `composer lint`, `composer fix`,
  `composer stan`.

* Update the documentation (README, CHANGELOG) when behaviour or the public
  API changes.
* Submit a pull request.
