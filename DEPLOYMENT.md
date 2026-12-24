# Deployment

GitHub Actions builds the application and [Deployer](https://deployer.org) copies the finished files to the server with
rsync. The server needs no Composer, Node or access to the repository. Each deployment is a new folder, and visitors
switch to it only after everything, including the database migration, has worked.

```
<deploy path>/
  current -> releases/20270101-120000   the live version
  releases/                             the last 5 versions
  shared/.env                           settings, never overwritten
  shared/storage/                       audio, images, logs, never overwritten
```

**The server needs:** PHP 8.5 (web and command line) with `gd`, `intl`, `zip` and `pdo_mysql`, MySQL, cron, SMTP, SSH and rsync.
PHP must run as the SSH user, as is usual on shared hosting. Otherwise it can't write to `storage`; then change
`writable_mode` in `deploy.php`.

## One-time setup

### 1. GitHub

Create the environment `production` under *Settings > Environments* with:

| Kind | Name | Value |
|---|---|---|
| Secret | `SECRET_KEY` | Private SSH key. Use a new key pair just for deployments and add its public key on the server. |
| Variable | `DEPLOY_HOST` | SSH host name of the server |
| Variable | `DEPLOY_USER` | SSH user |
| Variable | `DEPLOY_PATH` | Absolute folder on the server for the deployments, e.g. `/home/user/deployments` |
| Variable | `APP_URL` | `https://example.com`, checked after each deployment |
| Variable | `DEPLOY_PORT` | SSH port, only needed if it is not 22 |
| Variable | `DEPLOY_PHP` | Full path of PHP 8.5 on the server, only needed if `php -v` over SSH shows an older version |
| Variable | `KNOWN_HOSTS` | recommended: output of `ssh-keyscan -p <port> <host>`, so the server's identity is verified |

Optional: limit the environment to the branch `main` under *Deployment branches*, so nothing else can go live by accident.

### 2. Server

If you set `DEPLOY_PHP`, also use that path instead of `php` in every command below, including the cron job.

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

*Actions > Deploy > Run workflow*, on the branch `main`. The tests run first, on MySQL.

From your own computer, the commands below need `DEPLOY_HOST`, `DEPLOY_USER`, `DEPLOY_PATH` and, if it is not 22,
`DEPLOY_PORT` as environment variables, plus `DEPLOY_PHP` if you use it (e.g. `export DEPLOY_HOST=...`).

**Deploying without GitHub,** only for emergencies: `composer install --no-dev && npm run build`, then
`dep deploy` with a globally installed Deployer. Run `composer install` afterwards.

**Going back:** `vendor/bin/dep rollback` returns to the previous version within seconds.
It does not undo database migrations.

**"Deploy locked":** a deployment was interrupted. `vendor/bin/dep deploy:unlock`.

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
