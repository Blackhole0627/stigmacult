# Stigmacult deploy kit

How to put Stigmacult on a Hetzner VPS (staging first, then production).

| File | What it is |
| --- | --- |
| `provision.sh` | One-time server setup for Ubuntu 24.04. It is safe to run again. |
| `nginx.conf` | The nginx site template. `DOMAIN` gets replaced during provisioning. |
| `supervisor-queue.conf` | The queue worker for emails and notifications. |
| `deploy.sh` | A zero-downtime release. CI runs it on every deploy. |
| `../../.github/workflows/deploy.yml` | Tests, then deploys over SSH from GitHub. |
| `../../.github/workflows/tests.yml` | Runs the test suite on every push and PR. |

## 1. What the client does

1. **Create a Hetzner Cloud project.** The account is in the client's name.
2. **Add the server.**
   - Type: CX22 or CPX21 (2 vCPU, 4 GB)
   - Image: Ubuntu 24.04
   - Location: Nuremberg, Falkenstein or Helsinki
   - Turn on **Backups** (about 20% of the server price).
3. **Invite the developer as a project Member.** Use Security, then Members. Never share passwords.
4. **Add a DNS A record** pointing to the server IP, for example `staging.stigmacult.com`. Later, add `stigmacult.com` and `www` for launch.

## 2. Provision (once)

Use the Hetzner web console, or SSH with a key added through the project.

```bash
git clone <repo> /root/stigmacult-src   # or upload docs/deploy/ with scp
cd /root/stigmacult-src/docs/deploy
bash provision.sh staging.stigmacult.com you@example.com
```

The script does three things:

- It generates the MySQL password. It writes the password to `/root/stigmacult-db.txt` (root only) and to `/var/www/stigmacult/shared/.env`. Nothing is hardcoded, and nothing gets pasted anywhere.
- It requests the HTTPS certificate, but only if DNS already points to the server. If DNS isn't ready yet, it prints the `certbot` command to run later.
- It installs the scheduler cron for the `deploy` user:

  ```
  * * * * * cd /var/www/stigmacult/current && php artisan schedule:run >> /dev/null 2>&1
  ```

## 3. Connect GitHub (once)

1. Create a key pair that is used only for deploys:

   ```bash
   ssh-keygen -t ed25519 -f stigmacult-deploy -N ""
   ```

2. Put `stigmacult-deploy.pub` in `/home/deploy/.ssh/authorized_keys` on the server.
3. In GitHub, go to Settings, Secrets, Actions and add these secrets:
   - `SSH_HOST`: the server IP
   - `SSH_USER`: `deploy`
   - `SSH_KEY`: the private key
   - `SSH_KNOWN_HOSTS` (optional): the output of `ssh-keyscan <ip>`

The connection always goes from GitHub's runner to the server. The developer's own machine never connects to the VPS.

Every push to `main` runs the tests and then deploys. To deploy by hand, use **Actions, Deploy, Run workflow**. Until `SSH_HOST` is set, the deploy step just skips.

## 4. Environment (`/var/www/stigmacult/shared/.env`)

Edit this file on the server only. Secrets never go in chat, email threads or the repo.

| Key | Staging | Production |
| --- | --- | --- |
| `APP_ENV` | `staging` (robots.txt blocks everything, nothing gets indexed) | `production`, only on real launch day |
| `APP_DEBUG` | `false` | `false` |
| `APP_URL` | `https://staging.stigmacult.com` | `https://stigmacult.com` |
| `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS` | Provider SMTP (or `log` while testing) | Provider SMTP |
| `STRIPE_KEY`, `STRIPE_SECRET` | Test keys `pk_test_` / `sk_test_` | Live keys |
| `STRIPE_WEBHOOK_SECRET` | `whsec_` from the test webhook | `whsec_` from the live webhook |
| `ADMIN_EMAIL`, `ADMIN_PASSWORD` | First admin account | Same, or remove after the first seed |

`APP_KEY` is generated on the first deploy. Each time you change `.env`, run this:

```bash
cd /var/www/stigmacult/current && php artisan optimize && sudo systemctl reload php8.3-fpm
```

## 5. First data (once, after the first deploy)

```bash
cd /var/www/stigmacult/current
php artisan migrate --force
php artisan db:seed --force                       # creates the admin from ADMIN_EMAIL / ADMIN_PASSWORD
php artisan stigmacult:import-base --open=BR,PT   # taxonomy + geography, opens Brazil and Portugal
php artisan db:seed --class=DemoSeeder --force    # STAGING ONLY: 13 demo profiles with artwork
php artisan optimize
```

## 6. Stripe webhook

In the Stripe Dashboard, go to Developers, Webhooks and add an endpoint:

- URL: `https://DOMAIN/stripe/webhook`
- Events:
  - `checkout.session.completed`
  - `checkout.session.async_payment_succeeded`
  - `checkout.session.async_payment_failed`
  - `charge.refunded`

Copy the signing secret into `STRIPE_WEBHOOK_SECRET`. Test mode and live mode each have their own endpoint and their own secret.

## 7. Backups

The scheduler runs `php artisan stigmacult:backup` every day at 03:30 and keeps 14 days (`BACKUP_KEEP_DAYS`). It saves the database plus the uploaded images in `storage/app/backups` (shared, so releases keep it). The admin can also make one and download it from Admin > Backups. Set `BACKUP_DISK` to copy each zip to another filesystem disk (an S3 compatible bucket needs `league/flysystem-aws-s3-v3`).

Renewal reminders (`stigmacult:subscription-reminders`) also run from the scheduler, every day at 10:00.

Also turn on **Hetzner automatic backups** on the server. That gives you a full off-site copy of the whole machine, 7 days back.

To restore a single backup, unzip it. Then import the SQL with `mysql stigmacult < database.sql` and copy the contents of its `files/` folder back into `shared/storage/app/public`.

## 8. Day to day

- **Logs:**
  - `shared/storage/logs/laravel-*.log`
  - `shared/storage/logs/queue.log`
  - `/var/log/nginx/error.log`
- **Roll back:** point `current` to the previous release, then reload PHP:

  ```bash
  ln -sfn /var/www/stigmacult/releases/<previous> /var/www/stigmacult/current.tmp \
    && mv -Tf /var/www/stigmacult/current.tmp /var/www/stigmacult/current \
    && sudo systemctl reload php8.3-fpm
  ```

  A release that included migrations may also need `php artisan migrate:rollback`.
- **Queue:** check it with `sudo supervisorctl status`. It restarts by itself on every deploy.
- **Launch:**
  1. Add the `stigmacult.com` A record.
  2. Run `certbot --nginx -d stigmacult.com -d www.stigmacult.com`.
  3. Set `APP_ENV=production`, the `APP_URL`, and the Stripe live keys.
  4. Run `php artisan optimize`.
