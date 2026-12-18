# CN5006 – Municipal Library "Σελιδοδείκτης / Bookmark" (Parts A and B)

## Setup
1. Import `prototype/database/library_db.sql` as root (phpMyAdmin → Import, or
   `mysql -u root -p < prototype/database/library_db.sql`). It creates the `library_db` database,
   the demo data and the `library_app` account that `prototype/includes/config.php` already uses,
   so no settings need changing. (If MySQL is not on 127.0.0.1:3306, change `DB_HOST`/`DB_PORT` there.)
2. Serve the `prototype/` folder with PHP 8.1+ (e.g. `php -S localhost:8000 -t prototype`)
   and open `index.php`.

## Demo accounts
| Role      | Email                 | Password       |
|-----------|-----------------------|----------------|
| Member    | member@library.gr     | Member123!     |
| Librarian | librarian@library.gr  | Librarian123!  |
| Member    | eleni@library.gr      | Member123!     |
| Member    | nikos@library.gr      | Member123!     |

The demo data includes 30 books, open loans (one overdue), loan history and reservations.

Registration codes: members use **MEMB2026**, librarians use **LIBR2026**. A wrong code, or the other role's code, is rejected.

Lending rules (`includes/config.php`): up to 3 books per member (reservations + loans), loan period 15 days by default.

## What to check
- Public page: info, images, Leaflet map with a marker, EL/EN switch, responsive layout.
- Register / login: validation in the browser (JS) and on the server (PHP), hashed passwords.
- Session holds `user_id`, `username`, `role_id`; logout destroys it and returns to the public page.
- `dashboard.php` without a session → redirect to `login.php`.
- Member opening `librarian/books.php` (or librarian opening `member/catalog.php`) → **Forbidden Action** (HTTP 403).

## Synchronisation, security, errors
- Dashboard pages refresh themselves when the data changes: `assets/js/sync.js` asks `api/version.php`
  every 4 seconds (`includes/Sync.php` fingerprints the tables) and replaces only the page content.
- After 5 wrong passwords an account waits 60 seconds (`LOGIN_MAX_FAILURES`, `LOGIN_LOCK_SECONDS`).
- `404.php` is the "page not found" page. On Apache the `.htaccess` files enable it and block
  `logs/`, `database/`, `includes/` and `lang/`. Other web servers need the same rules in their own config.
- Tests and results: `notes/TEST_PLAN.md`.

## Structure
```
prototype/
  index.php, register.php, login.php, logout.php, dashboard.php, forbidden.php
  404.php
  api/         version.php (JSON for the live refresh)
  member/      catalogue and reservations, my loans, history
  librarian/   book management, reservations, new loan, returns
  includes/    config, classes (Database, Auth, Validator, Lang, Csrf), helpers, views/
  lang/        el.php, en.php
  assets/      css/style.css, js/main.js, js/validation.js, js/sync.js, js/map.js
  pictures/    logo, fallback drawing; photos/ = library photos shown on the home page
  database/    library_db.sql
notes/
  er_diagram.svg, er_diagram.mmd (Mermaid source), README.md
```

## Database notes
- One row in `books` = one physical copy.
- `reservations.active_book_id` / `loans.active_book_id` are stored generated columns
  (book_id while the reservation is active / the loan is open, otherwise NULL) with UNIQUE
  indexes, so the database itself prevents two active reservations or two open loans for the same copy.
- View `v_book_availability` returns each copy as `available`, `reserved` or `on_loan` (used by the catalogue).

## Screenshots for the report
Public page, register form (with validation errors), login form, member dashboard,
librarian dashboard, Forbidden Action page — each on desktop and on mobile (DevTools device mode, 375px).

## Photos
Put library photos (jpg/png/webp) in `prototype/pictures/photos/`. The first one (by file name) is the main
home-page image, the rest appear in a small gallery. Use plain English file names, e.g. `1-reading-room.jpg`;
the caption comes from `photo.reading-room` in `lang/el.php` and `lang/en.php` (or from the file name if there is no entry).
Resize them to about 1600px wide first so the zip stays under 20MB.
