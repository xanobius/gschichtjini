# Deployment

GitHub Actions builds the application and [Deployer](https://deployer.org) copies the finished files to the server with
rsync. The server needs no Composer, Node or access to the repository. Each deployment is a new folder, and visitors
switch to it only after everything, including the database migration, has worked.

```
/var/www/webroot/deployments/
  current -> releases/20270101-120000   the live version
  releases/                             the last 5 versions
  shared/.env                           settings, never overwritten
  shared/storage/                       audio, images, logs, never overwritten
```

**The server needs:** PHP 8.3+ (web and command line) with `gd`, `intl`, `zip` and `pdo_mysql`, MySQL, cron, SMTP, SSH and rsync.

## One-time setup

### 1. GitHub

Create the environments `staging` and/or `production` under *Settings > Environments*. Each one needs:

| Kind | Name | Value |
|---|---|---|
| Secret | `SECRET_KEY` | Private SSH key. Use a new key pair just for deployments and add its public key on the server. |
| Variable | `DEPLOY_USER` | SSH user, e.g. `12345-678` |
| Variable | `APP_URL` | `https://example.com`, checked after each deployment |
| Variable | `DEPLOY_HOST` | optional, default `gate.trendhosting.cloud` |
| Variable | `DEPLOY_PORT` | optional, default `3022` |
| Variable | `DEPLOY_PATH` | optional, default `/var/www/webroot/deployments` |
| Variable | `KNOWN_HOSTS` | recommended: output of `ssh-keyscan -p 3022 gate.trendhosting.cloud`, so the server's identity is verified |

For `production`, consider adding yourself under *Required reviewers*: each deployment then waits for your click.

### 2. Server

1. Point the main domain to `<deploy path>/current/public`. **Never** to a folder above it, that would expose `.env` and all audio.
2. Start the deployment once (see below). It prepares the folders and then stops, asking for the `.env` file.
3. Fill in `<deploy path>/shared/.env` using `.env.production.example` as the template.
4. Deploy again, then create your admin account over SSH:

   ```sh
   cd <deploy path>/current && php artisan app:create-admin
   ```

5. Add one cron job, every minute (every 5 minutes works too):

   ```
   * * * * * cd <deploy path>/current && php artisan schedule:run >> /dev/null 2>&1
   ```

**Proxy:** if the host handles HTTPS on a proxy in front of the app, set `TRUSTED_PROXIES=*`. Otherwise all visitors seem to
have the same IP address and share one login limit. Leave it empty if visitors reach the app directly.

Changes to `.env` take effect after `php artisan optimize` in `current`, or with the next deployment.

## Deploying

*Actions > Deploy > Run workflow*, then choose the branch and the environment. The tests run first, on MySQL.

From your own computer, only for emergencies: `composer install --no-dev && npm run build`, then
`DEPLOY_USER=... dep deploy production` with a globally installed Deployer. Run `composer install` afterwards.

**Going back:** `DEPLOY_USER=... vendor/bin/dep rollback production` returns to the previous version within seconds.
It does not undo database migrations.

**"Deploy locked":** a deployment was interrupted. `DEPLOY_USER=... vendor/bin/dep deploy:unlock production`.

## Adding a calendar

1. In the hosting panel, create the subdomain with **the same document root** as the main domain (`current/public`) and issue its certificate.
2. In the admin, create the calendar with that subdomain, fill the doors, check the preview, publish.

For next year, use *Duplicate* with the new year. The subdomain switches as soon as the new calendar is published.

Redirect `www` to the main domain in the hosting panel.

## Passkeys

Passkeys need HTTPS and belong to `PLATFORM_DOMAIN`. **Settle on the final domain before inviting users:** after a
domain change all passkeys stop working (passwords do not). `APP_URL` must be exactly the address users see, without `www`.
If you ever replace `APP_KEY`, first set `PASSKEYS_USER_HANDLE_SECRET` to the old key.

## Backups

Back up **both** the database and `shared/storage/app/private` (audio, covers, images), ideally to another place than the host.
Also keep a copy of `.env`.

## Audio delivery

Without `X-Sendfile`, each active stream keeps a PHP process busy, so the host's process limit is the limit for
simultaneous listeners. If the host supports `X-Sendfile`, allow it for `shared/storage/app/private` and set `AUDIO_X_SENDFILE=true`.

## Check after going live

- `https://example.com/.env` returns 404 or 403.
- Invite yourself with a second address and set a password.
- Play a long chapter on a real phone: seek to the end, lock the screen, let it move on to the next chapter.
- Open tomorrow's door: it must stay closed.
