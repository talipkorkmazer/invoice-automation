# Dokploy Deployment Runbook

## Prerequisites

- A Git repository connected to Dokploy.
- A final HTTPS subdomain.
- Paraşüt OAuth client ID/secret with callback set to `/oauth/parasut/callback`.
- Google OAuth client ID/secret with callback set to `/oauth/google/callback`.
- Gmail sender account approved for the Google OAuth app.

## Stack

Use the repository `docker-compose.yml` as a Dokploy Compose stack.

Services:

- `app`: serves Laravel/Filament on port `8080`.
- `worker`: runs `php artisan queue:work database --sleep=3 --tries=3 --timeout=120`.
- `scheduler`: runs `php artisan schedule:work`.

Persistent mounts are relative and Dokploy-compatible:

- `../files/invoice/storage:/var/www/html/storage`
- `../files/invoice/bootstrap-cache:/var/www/html/bootstrap/cache`

## Environment

Copy `.env.example` to `.env` and set:

- `APP_KEY`
- `APP_URL=https://your-domain.example`
- `TRUSTED_PROXIES=*`
- `SESSION_SECURE_COOKIE=true`
- `DB_DATABASE=/var/www/html/storage/app/data/invoice.sqlite`
- `PARASUT_CLIENT_ID`
- `PARASUT_CLIENT_SECRET`
- `PARASUT_REDIRECT_URI`
- `GOOGLE_CLIENT_ID`
- `GOOGLE_CLIENT_SECRET`
- `GOOGLE_REDIRECT_URI`
- `GMAIL_SENDER_EMAIL`
- `ADMIN_EMAIL`
- `ADMIN_NAME`

Generate an app key before first deploy if needed:

```bash
php artisan key:generate --show
```

## First Deploy

1. Deploy the Compose stack.
2. Confirm `/up` returns healthy.
3. Create the admin:

```bash
php artisan app:create-admin --email=admin@example.com --name="Admin"
```

4. Sign in at `/admin`.
5. Complete app-authenticator 2FA setup.
6. Open `/admin/setup-wizard`.
7. Connect Paraşüt and run the connection test.
8. Connect Google and run a Gmail test after creating a dry-run invoice.
9. Clone at least two templates.
10. Force dry-runs and review payload/email previews.

## Operations

Create a backup:

```bash
php artisan backups:create
```

Run a due-run enqueue pass:

```bash
php artisan invoices:enqueue-due-runs --dispatch
```

Reconcile stale processing runs:

```bash
php artisan invoices:reconcile-stale-runs
```
