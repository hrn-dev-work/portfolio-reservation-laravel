# Stack

| Layer | Choice |
|-------|--------|
| Backend | PHP 8.3, Laravel 13 |
| Views | Blade |
| DB | SQLite locally; MySQL works for real row locks |
| Auth | Laravel session auth for staff (`users`), rate-limited login |
| Mail | `MAIL_MAILER=log` locally |
| Config | `config/shop.php` (hours, closed weekdays, slot size, days ahead); app timezone `UTC` (stored values); shop time zone `Asia/Tokyo` in `config/shop.php`, applied by `App\Casts\ShopDateTime` |
| Tests | PHPUnit (`php artisan test`), Feature tests only |
| CI | GitHub Actions: `tests.yml`, `secret-audit.yml` |

## Commands

```bash
composer install
php artisan migrate --seed
php artisan test
php artisan serve
```

Demo login: `demo@example.com` / `password` (seeded, local only).

## Formatting and conventions

Laravel Pint with `pint.json` = `{"preset": "laravel"}`; CI runs `./vendor/bin/pint --test`. Own PHP files start with `declare(strict_types=1);`. `Model::shouldBeStrict()` outside production. Tests use `#[Test]` with Japanese names in the form "〜とき、〜になる", one behavior per test, and `Http::preventStrayRequests()` in `tests/TestCase.php`.
