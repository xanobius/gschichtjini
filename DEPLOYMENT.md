# Deployment on shared hosting

**The host needs:** PHP 8.3+ (web and command line) with `gd`, `intl`, `zip` and `pdo_mysql`, MySQL, cron, SMTP,
SSH, and a document root that can point to the `public/` folder.

## First installation

1. Build locally: `composer install --no-dev --optimize-autoloader` and `npm run build`.
2. Upload everything except `.env`, `node_modules`, `tests`, `.git`, `database/*.sqlite*`, `public/hot`
   and the contents of `storage`. Keep the empty folder structure of `storage`; it must be writable, as must `bootstrap/cache`.
   Run `composer install` locally afterwards to get the development packages back.
3. Point the main domain to `public/`. **Never** to the project folder, that would expose `.env` and all audio files.
4. Create `.env` from `.env.example` and set at least:

   ```ini
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://example.com
   PLATFORM_DOMAIN=example.com
   DB_CONNECTION=mysql
   DB_HOST=…
   DB_DATABASE=…
   DB_USERNAME=…
   DB_PASSWORD=…
   MAIL_MAILER=smtp
   MAIL_HOST=…
   MAIL_PORT=587
   MAIL_USERNAME=…
   MAIL_PASSWORD=…
   MAIL_FROM_ADDRESS=…
   ```

5. Over SSH:

   ```sh
   php artisan key:generate
   php artisan migrate --force
   php artisan app:create-admin
   php artisan optimize
   ```

6. Add one cron job, every minute. If the host only allows every 5 minutes, that works too.

   ```
   * * * * * cd /path/to/project && php artisan schedule:run >> /dev/null 2>&1
   ```

Do not run the seeder in production (it refuses to).

## Adding a calendar

1. In the hosting panel, create the subdomain with **the same document root** as the main domain and issue its certificate.
2. In the admin, create the calendar with that subdomain, fill the doors, check the preview, publish.

For next year, use *Duplicate* with the new year. The subdomain switches as soon as the new calendar is published.

Redirect `www` to the main domain in the hosting panel.

## Updates

Upload as above, then `php artisan migrate --force && php artisan optimize`. Never overwrite `storage/` or `.env`.

## Passkeys

Passkeys need HTTPS and belong to `PLATFORM_DOMAIN`. **Settle on the final domain before inviting users:** after a
domain change all passkeys stop working (passwords do not). `APP_URL` must be exactly the address users see, without `www`.
If you ever replace `APP_KEY`, first set `PASSKEYS_USER_HANDLE_SECRET` to the old key.

## Backups

Back up **both** the database and `storage/app/private` (audio, covers, images), ideally to another place than the host.
Also keep a copy of `.env`.

## Audio delivery

Without `X-Sendfile`, each active stream keeps a PHP process busy, so the host's process limit is the limit for
simultaneous listeners. If the host supports `X-Sendfile`, allow it for `storage/app/private` and set `AUDIO_X_SENDFILE=true`.

## Check after going live

- `https://example.com/.env` and `/storage/app/private` return 404 or 403.
- Invite yourself with a second address and set a password.
- Play a long chapter on a real phone: seek to the end, lock the screen, let it move on to the next chapter.
- Open tomorrow's door: it must stay closed.
