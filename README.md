# Audio platform

- **Advent calendars**: public, one subdomain each, 24 doors that open at midnight on their day.
- **Audiobook library**: login by invitation, each user sees only the books assigned to them.
- **Admin** at `/admin`: calendars, doors, books, chapters, users and access.

Laravel 13, Filament 5, Livewire 4 (Alpine), Tailwind 4. No Redis, no S3, no ffmpeg.

## Local setup

```sh
composer install && npm install --ignore-scripts
cp .env.example .env && php artisan key:generate
touch database/database.sqlite && php artisan migrate --seed
npm run build
herd link advent && herd secure advent
```

The seeder (local only) creates `admin@example.com` and `user@example.com`, both with the password `password`,
and the calendars `classic`, `winter-night` and `minimal` at `https://<name>.advent.test`.
Mails are written to `storage/logs/laravel.log`.

Tests: `php artisan test`. Code style: `vendor/bin/pint`.

## Where things are

| Topic | File |
|---|---|
| Door locking (the only place) | `app/Models/CalendarDoor.php` `isOpen()` |
| Who may hear a book | `app/Policies/AudiobookPolicy.php` |
| Audio streaming with ranges | `app/Services/AudioResponse.php` |
| Chunked uploads | `app/Services/ChunkedUpload.php`, `resources/js/admin.js` |
| Player | `resources/js/player.js` |
| Passkeys (package `laravel/passkeys`) | `config/passkeys.php`, `resources/js/passkeys.js`, `resources/views/account.blade.php` |
| Calendar themes | `app/Enums/CalendarTheme.php`, `resources/views/calendar/themes`, `resources/css/calendar.css` |
| Deployment (guide: `DEPLOYMENT.md`) | `deploy.php`, `.github/workflows/deploy.yml`, `.env.production.example` |
| Domain, timezone, reserved subdomains | `config/platform.php` |

**New theme:** add a case with defaults to `CalendarTheme`, a label in `lang/*/admin.php`, a view in
`calendar/themes`, and its CSS under `[data-theme='…']`.

## Known exemption

`composer.json` ignores advisory `PKSA-fzw3-cjhk-3239` (openspout, memory exhaustion when *reading* crafted
XLSX/ODS files). Filament needs openspout 4.x, which had no fix on 2026-12-23, and only uses its writer.
Remove the exemption once Filament allows a fixed version, and do not add spreadsheet imports before that.
