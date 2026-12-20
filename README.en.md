# Sample app: manage bookings and customers for a small shop; overlapping bookings cannot be registered

[![日本語](https://img.shields.io/badge/%E6%97%A5%E6%9C%AC%E8%AA%9E-57606a?style=for-the-badge)](./README.md) [![English](https://img.shields.io/badge/English-0969da?style=for-the-badge)](./README.en.md)

## What it is

A booking and customer management web app for small shops. It has an **admin screen** for staff (booking calendar, customer records, menus) and a **web booking page** for customers. Bookings from either side **follow the same rules, so double bookings are prevented**.
It is a sample for the problem "bookings are scattered across phone, paper, and LINE, so double bookings and missed bookings happen".

| Weekly booking calendar (admin) | Booking page for customers |
|---|---|
| ![Booking calendar](docs/screenshots/1-calendar.png) | ![Booking page](docs/screenshots/2-booking.png) |

| Overlapping bookings are rejected | Customer record (visit notes, booking history) |
|---|---|
| ![Double booking error](docs/screenshots/3-double-booking.png) | ![Customer detail](docs/screenshots/4-customer.png) |

## Who it is for

- Small shops that run on bookings, such as salons, chiropractic clinics, and classes
- People who want phone bookings and web bookings in one record

## What you can do

**For staff (login required)**
- Weekly booking calendar (closed days shown, staff-entered and web bookings in different colors)
- Register and cancel bookings taken by phone and other channels
- Customer records: search (name, kana reading, phone, email), add and edit, visit notes, booking history
- Menus: name, duration, price, show or hide on the booking page

**For customers (no login)**
- Choose menu → date → **only free times**, then book
- Confirmation email
- Customers with the same email address are merged into one customer record

## What it deliberately does not do

- No payment at booking time (no card prepayment).
- No per-staff assignment and no management of multiple seats or rooms (one slot holds one booking).
- **All data is fictional** ("Salon Komorebi (fictional)", customers, and bookings do not exist).

## Booking rules

The booking rules live in one place, `app/Services/ReservationService.php`. Both the admin screen and the booking page register bookings through it.

| Rule | Tests |
|---|---|
| A booking that **overlaps even partly** with another cannot be made | Overlapping booking / a long menu running into the next booking |
| A booking that starts exactly when the previous one ends **can** be made | 11:00 start after a booking ending at 11:00 |
| A booking that starts before opening or **ends after closing** cannot be made | A 60-minute menu can start at 18:00 at the latest; 18:30 is rejected |
| No bookings on the closed day (Tuesday) | Zero free slots on the closed day |
| No bookings in the past | |
| Start times are in 30-minute steps | 10:15 start is rejected |
| A cancelled slot can be booked again | |
| The booking page shows only times that meet the rules above | Taken times disappear from the list |

Opening hours, closed days, step size, and how many days ahead bookings are accepted can be changed in `config/shop.php`.

## Data structure

```mermaid
erDiagram
    customers ||--o{ reservations : "books"
    menus ||--o{ reservations : "menu"
    customers {
        bigint id
        string name "name"
        string kana "kana reading"
        string email
        string phone
        text note "visit notes"
    }
    menus {
        bigint id
        string name
        int duration_minutes "duration"
        int price "price (tax incl.)"
        bool is_active "shown on booking page"
    }
    reservations {
        bigint id
        bigint customer_id
        bigint menu_id
        datetime starts_at
        datetime ends_at
        string status "booked / cancelled"
        string source "admin / web"
        text note
    }
```

## Safety measures

| Measure | Reason |
|---|---|
| Checking and registering a booking happen in one transaction that locks that day's booking rows | Near-simultaneous requests do not create double bookings (effective on databases with row locks, such as MySQL) |
| Admin screen requires login; login and booking submissions are rate-limited | Prevents brute force and repeated submissions |
| Passwords are stored hashed (Laravel default) | |
| The booking-complete URL does not show the booking ID | Nobody can view another person's booking |
| A hidden menu is rejected even if submitted | Protects against tampered requests |
| Email addresses are stored in lowercase | The same person is not added as a second customer |
| Date-times are stored in UTC; only screens, emails and business-hour checks use Japan time (`timezone` in `config/shop.php`) | Booking times do not shift if the server or database time zone changes |

## Tests

[![tests](https://github.com/hrn-dev-work/portfolio-reservation-laravel/actions/workflows/tests.yml/badge.svg)](https://github.com/hrn-dev-work/portfolio-reservation-laravel/actions/workflows/tests.yml) [![secret-audit](https://github.com/hrn-dev-work/portfolio-reservation-laravel/actions/workflows/secret-audit.yml/badge.svg)](https://github.com/hrn-dev-work/portfolio-reservation-laravel/actions/workflows/secret-audit.yml)

```bash
php artisan test
```

| File | Contents |
|---|---|
| `tests/Feature/ReservationRulesTest.php` | Booking rules (13 tests) |
| `tests/Feature/AdminTest.php` | Login, customer search, add and edit, menus, booking registration and the double-booking error, calendar and cancellation (17 tests) |
| `tests/Feature/BookingTest.php` | Free times on the booking page, booking and confirmation email, same-customer matching, rejecting taken times and hidden menus (7 tests) |
| `tests/Feature/TimezoneTest.php` | Values go into the database in UTC and appear in Japan time; "today" on the booking page is the Japan date even when UTC is still on the previous day (4 tests) |

The tests fix "now" at 2026-12-21 (Monday) 9:00 Japan time, so they do not depend on the current date.

## Getting started

Requirements: PHP 8.3+, Composer (on Windows, [Laravel Herd](https://herd.laravel.com/windows) is the easy way)

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite   # Windows: type nul > database\database.sqlite
php artisan migrate --seed       # adds fictional menus, 30 customers, about 100 bookings
php artisan serve
```

- Booking page: http://localhost:8000
- Admin screen: http://localhost:8000/admin (demo login `demo@example.com` / `password`)
- With `MAIL_MAILER=log`, confirmation emails are written to `storage/logs/laravel.log`

## Boundaries for a real project

- By default, I hand over a deployment guide and the client deploys to the production server.
- Because it handles personal data, production assumes HTTPS, backups, and managed admin accounts (never the demo password).
- Payment (card prepayment) can be added using the mechanism from another sample, [portfolio-stripe-checkout-laravel](https://github.com/hrn-dev-work/portfolio-stripe-checkout-laravel).

## Technologies used

Laravel 13 / PHP 8.3 / SQLite (can switch to MySQL) / Blade / PHPUnit / GitHub Actions

## Main files

| File | Role |
|---|---|
| `app/Services/ReservationService.php` | Booking rules, free-time calculation, registration |
| `app/Http/Controllers/Booking/BookingController.php` | Booking page for customers |
| `app/Http/Controllers/Admin/*` | Admin screen (calendar, bookings, customers, menus, login) |
| `config/shop.php` | Opening hours, closed days, and other settings |
| `database/seeders/DatabaseSeeder.php` | Fictional data |

Notes for agents (AI) are in English only (`CONTEXT.md`, `docs/agents/`).

---

Author: HRN (portfolio sample)
