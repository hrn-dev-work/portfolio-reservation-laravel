# Stack

| Layer | Choice |
|-------|--------|
| Backend | PHP 8.3, Laravel 13 |
| Views | Blade |
| DB | SQLite locally; MySQL works for real row locks |
| Auth | Laravel session auth for staff (`users`), rate-limited login |
| Mail | `MAIL_MAILER=log` locally |
| Config | `config/shop.php` (hours, closed weekdays, slot size, days ahead); `APP_TIMEZONE=Asia/Tokyo` |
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
