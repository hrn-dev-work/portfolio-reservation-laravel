# portfolio-reservation-laravel

Portfolio sample: booking and customer management for a small shop. Staff admin screen plus a public booking page. Both go through one rule service, so overlapping bookings cannot be registered.

Detailed human docs live in `README.md` (ja) and `README.en.md` (en). This file is the domain glossary and implementation traps for agents. Read it plus `docs/agents/` before non-trivial work.

---

## Domain Language

**Reservation**:
One booked time range (`starts_at`, `ends_at`) for one customer and one menu. Status `booked` or `cancelled`. Source `admin` or `web`.
_Avoid_: appointment, order

**Customer**:
A person in the customer record. Web bookings match an existing customer by lowercase email.
_Avoid_: user (users are staff accounts)

**Menu**:
A service with a duration and price. Only `is_active` menus appear on the booking page.

**Slot**:
A possible start time, in `slot_minutes` steps within opening hours from `config/shop.php`.

## Relationships

1 Customer → many Reservations. 1 Menu → many Reservations.

## System Architecture & Constraints

See [docs/agents/stack.md](docs/agents/stack.md).

## Implementation traps

- Every booking path must call `ReservationService::book`. Do not insert reservations directly.
- Overlap means `starts_at < other.ends_at AND ends_at > other.starts_at` among `booked` rows. Touching ends are allowed.
- Bookings must end by closing time, not just start before it.
- `book` locks that day's rows inside a transaction. Keep the lock when refactoring.
- The thanks page must not expose the reservation ID in the URL.
- Tests freeze now at 2026-12-21 09:00 (Monday). Tuesday is the closed day.
- All data is fictional. Use `@example.com` addresses.
