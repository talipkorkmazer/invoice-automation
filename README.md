# Invoice Automation

Private Laravel 13 + Filament 5 dashboard for recurring Paraşüt invoice automation.

## Local Run

```bash
composer install
cp .env.example .env
php artisan key:generate
mkdir -p storage/app/data storage/app/private/invoices storage/app/private/oauth storage/app/backups
touch storage/app/data/invoice.sqlite
php artisan migrate
php artisan app:create-admin --email=admin@example.com --name="Admin"
php artisan serve --host=127.0.0.1 --port=8080
```

Open `http://127.0.0.1:8080/admin`.

## Test

```bash
php artisan test
```

## Queue and Scheduler

```bash
php artisan queue:work database --sleep=3 --tries=3 --timeout=120
php artisan schedule:work
```

## Dokploy

Use `docker-compose.yml` as a Dokploy Compose stack. See `docs/runbooks/dokploy-deployment.md`.
