# Paraşüt Invoice Automation Implementation Plan

Date: 2026-07-02

Project directory: `/Users/talip/Projects/PersonalProjects/invoice`

Target deployment: Existing VPS through Dokploy

Primary implementation stack: Laravel + Filament

## 1. Purpose

Build a private invoice automation system for the owner of one Paraşüt issuer company account.

The owner currently creates two recurring invoices manually:

- Every month on the 1st day, create and send an invoice for one customer.
- Every month on the 15th day, create and send an invoice for another customer.

The system must automate this recurring workflow while keeping enough safeguards around official invoice creation.

The system must:

- Connect to Paraşüt through OAuth.
- Clone existing Paraşüt invoices into recurring templates during setup.
- Own the templates after cloning.
- Schedule monthly invoice runs.
- Prevent duplicate billing periods.
- Create Paraşüt sales invoices.
- Formalize them as e-Fatura or e-Arşiv.
- Download the official PDF.
- Send the official PDF through Gmail API.
- Keep PDF/history/log records.
- Expose a private admin dashboard through Dokploy.

## 2. Hard Rule For Future Implementation Threads

Do not inspect `/Users/talip/Projects/PersonalProjects/moel-shop` during implementation.

The existing `moel-shop` Paraşüt integration has already been inspected while preparing this plan. All reusable details from that implementation are documented here. If a future implementation thread needs to verify Paraşüt behavior, use the official Paraşüt API documentation and this plan, not the `moel-shop` repository.

This rule exists because the new project must be implementable from this plan alone.

## 3. Confirmed Product Decisions

Use these decisions directly. Do not ask the user again unless implementation finds a contradiction in live Paraşüt data.

- The two companies mentioned by the user are two recurring invoice recipients/customers.
- There is one Paraşüt issuer company account.
- The app should support more than two recurring templates, but initial setup targets two templates.
- The issuer is registered in the e-Fatura system.
- Recipient/customer records already exist in Paraşüt.
- Product/service items already exist in Paraşüt.
- The app should clone the latest existing invoices from Paraşüt to create templates.
- After cloning, the app owns template changes.
- Do not keep syncing template fields automatically from the latest Paraşüt invoice.
- Provide a manual "re-clone from latest Paraşüt invoice" action only if clearly labeled and audited.
- Invoice amounts and currency are mostly fixed.
- Currency is fixed unless the user edits the template.
- Period text should render automatically per run.
- Period rule is per template.
- Customer email recipients should be confirmed during setup and editable later.
- The app should run on a small cloud VPS.
- The VPS already has Dokploy installed.
- Deployment source should be a Git repository.
- The user will choose a subdomain before production OAuth setup.
- Dashboard should be a small private web dashboard.
- Dashboard should be protected by a single admin login and mandatory TOTP 2FA.
- Dashboard does not need a marketing page.
- Storage should be SQLite.
- Backups should be local plus downloadable from the dashboard.
- PDFs and logs should be retained until manually deleted.
- No payment/collection should be added in Paraşüt.
- Schedule should run on the same calendar date even if it is a weekend or holiday.
- Scheduled run time should default to 09:00 Europe/Istanbul.
- If app/VPS is down at the scheduled time, the due run should be queued and processed once after recovery.
- First activation for each template must be dry-run plus manual approval.
- Future runs can auto-send only if unchanged and warning-free.
- Gmail is acceptable for delivery because Paraşüt's public API does not document invoice email sending.

## 4. Non-Goals For Version 1

Do not build these in v1:

- Multi-user team roles beyond one admin.
- Native mobile app.
- Payment/collection recording.
- Accounting reconciliation beyond invoice/send history.
- Paraşüt browser automation.
- Sending invoice email from `postaci@portal.parasut.com`.
- A separate React/NestJS API and frontend.
- PostgreSQL.
- Redis.
- MinIO/S3.
- Multi-issuer Paraşüt company support.
- Automatic contact creation in Paraşüt.
- Automatic product/service creation in Paraşüt.
- Automatic cancellation of Paraşüt e-documents.
- Automatic holiday/business-day shifting.
- Import of historic invoices beyond cloning latest template invoices.

## 5. Technology Stack

Use:

- Laravel 13 if available from the current Laravel installer.
- Otherwise use the latest stable Laravel version compatible with Filament 5.
- PHP 8.3 or newer.
- Filament `^5.0`.
- SQLite.
- Laravel database queue.
- Laravel scheduler.
- Laravel HTTP client.
- Laravel Mail/MIME helpers where useful for Gmail MIME generation.
- Laravel Storage local disk.
- Laravel encryption/encrypted casts for OAuth tokens.
- Docker Compose stack managed by Dokploy.
- Dokploy/Traefik for HTTPS and domain routing.

Do not use:

- NestJS.
- Express.
- React dashboard.
- Redis.
- BullMQ.
- Postgres.
- Drizzle.
- MinIO.
- Caddy.
- Password-grant Paraşüt auth.

Reasoning:

- This is a private admin workflow, not an API product.
- Filament fits CRUD-heavy internal screens: templates, runs, logs, integrations, settings.
- Laravel gives built-in scheduler, queue, auth, storage, migrations, mail/MIME support, and tests.
- The user has deep Laravel/Filament experience.

## 6. Expected Repository Structure

After implementation, the repo should look like:

```text
/Users/talip/Projects/PersonalProjects/invoice
├── app/
│   ├── Console/
│   ├── Enums/
│   ├── Filament/
│   ├── Jobs/
│   ├── Models/
│   ├── Services/
│   │   ├── Google/
│   │   ├── InvoiceRuns/
│   │   ├── Parasut/
│   │   └── Templates/
│   └── Support/
├── bootstrap/
├── config/
├── database/
│   ├── factories/
│   ├── migrations/
│   └── seeders/
├── docker/
│   └── entrypoint.sh
├── docs/
│   ├── plans/
│   │   └── 2026-07-02-parasut-invoice-automation-dokploy.md
│   └── runbooks/
│       ├── dokploy-deployment.md
│       └── first-run-checklist.md
├── public/
├── resources/
├── routes/
├── storage/
├── tests/
│   ├── Feature/
│   └── Unit/
├── Dockerfile
├── docker-compose.yml
├── .env.example
├── composer.json
├── package.json
├── phpunit.xml
└── README.md
```

## 7. Dokploy Deployment Design

Deploy from a Git repository through Dokploy.

Use a Dokploy Docker Compose stack.

Services:

```text
app
worker
scheduler
```

### `app` Service

Responsibilities:

- Serve Laravel/Filament admin dashboard.
- Handle OAuth callback routes.
- Serve authenticated PDF downloads.
- Expose one internal HTTP port to Dokploy/Traefik.

Command:

```bash
php artisan serve --host=0.0.0.0 --port=8080
```

Production alternative:

- FrankenPHP, RoadRunner, or nginx/php-fpm is acceptable if implemented cleanly.
- Keep v1 simple unless the chosen Laravel Docker template already provides production php-fpm/nginx.

### `worker` Service

Command:

```bash
php artisan queue:work database --sleep=3 --tries=3 --timeout=120
```

Responsibilities:

- Process invoice run jobs.
- Process email sending jobs.
- Process backup jobs if queued.
- Process alert jobs.

### `scheduler` Service

Command:

```bash
php artisan schedule:work
```

Responsibilities:

- Run `invoices:enqueue-due-runs` every minute.
- Run stale-run reconciliation every five minutes.
- Run nightly backups.

### Persistent Mounts

Use Dokploy-compatible relative mounts:

```yaml
volumes:
  - ../files/invoice/storage:/var/www/html/storage
  - ../files/invoice/bootstrap-cache:/var/www/html/bootstrap/cache
```

Do not use absolute host paths in the Compose file.

Do not set `container_name`.

### Storage Directories

The app entrypoint must create these directories if missing:

```text
storage/app/data
storage/app/private/invoices
storage/app/private/oauth
storage/app/backups
storage/logs
bootstrap/cache
```

SQLite database path:

```text
/var/www/html/storage/app/data/invoice.sqlite
```

PDF path pattern:

```text
storage/app/private/invoices/{template_id}/{billing_period}/{invoice_number_or_run_id}.pdf
```

Backup path pattern:

```text
storage/app/backups/YYYY-MM-DD/invoice-automation-backup-YYYY-MM-DD-HHMMSS.tar.gz
```

## 8. Required Environment Variables

`.env.example` must include:

```env
APP_NAME="Invoice Automation"
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_URL=https://invoices.example.com
APP_TIMEZONE=Europe/Istanbul
LOG_CHANNEL=stack
LOG_LEVEL=info

DB_CONNECTION=sqlite
DB_DATABASE=/var/www/html/storage/app/data/invoice.sqlite

CACHE_STORE=database
SESSION_DRIVER=database
QUEUE_CONNECTION=database
FILESYSTEM_DISK=local

PARASUT_API_BASE_URL=https://api.parasut.com
PARASUT_CLIENT_ID=
PARASUT_CLIENT_SECRET=
PARASUT_REDIRECT_URI=https://invoices.example.com/oauth/parasut/callback

GOOGLE_CLIENT_ID=
GOOGLE_CLIENT_SECRET=
GOOGLE_REDIRECT_URI=https://invoices.example.com/oauth/google/callback
GMAIL_SENDER_EMAIL=

ADMIN_NAME=
ADMIN_EMAIL=

INVOICE_DEFAULT_TIMEZONE=Europe/Istanbul
INVOICE_DEFAULT_RUN_TIME=09:00
INVOICE_MAX_MISSED_RUN_AGE_DAYS=45
PARASUT_REQUEST_LIMIT=10
PARASUT_REQUEST_WINDOW_SECONDS=10
PARASUT_POLL_INTERVAL_SECONDS=5
PARASUT_JOB_MAX_POLLS=60
PARASUT_PDF_MAX_POLLS=60
```

Do not keep a permanent admin password in env.

Create admin through:

```bash
php artisan app:create-admin --email=admin@example.com --name="Admin"
```

The command must either:

- Prompt for a password interactively, or
- Generate a one-time password and require change on first login.

Do not print secrets into Dokploy deployment logs unless clearly unavoidable.

## 9. OAuth Routes

Paraşüt:

```text
GET  /oauth/parasut/start
GET  /oauth/parasut/callback
POST /oauth/parasut/disconnect
POST /oauth/parasut/test
```

Google:

```text
GET  /oauth/google/start
GET  /oauth/google/callback
POST /oauth/google/disconnect
POST /oauth/google/test-email
```

All start/disconnect/test routes require authenticated admin with confirmed TOTP.

Callback routes must validate signed OAuth state and then redirect back to the Filament integrations page with success/error status.

## 10. Paraşüt OAuth Specification

Use browser OAuth authorization-code flow only.

Do not implement password-grant fallback in v1.

### Authorization URL

Base:

```text
https://api.parasut.com/oauth/authorize
```

Query params:

```text
client_id={PARASUT_CLIENT_ID}
redirect_uri={PARASUT_REDIRECT_URI}
response_type=code
state={signed_state}
```

### Token URL

```text
https://api.parasut.com/oauth/token
```

Authorization-code request fields:

```text
grant_type=authorization_code
client_id={PARASUT_CLIENT_ID}
client_secret={PARASUT_CLIENT_SECRET}
code={returned_code}
redirect_uri={PARASUT_REDIRECT_URI}
```

Refresh request fields:

```text
grant_type=refresh_token
client_id={PARASUT_CLIENT_ID}
client_secret={PARASUT_CLIENT_SECRET}
refresh_token={stored_refresh_token}
```

### Token Rules

Paraşüt access tokens are valid for 2 hours.

Compute stored expiry as:

```text
now + max(expires_in - 60 seconds, 60 seconds)
```

Paraşüt refresh responses can rotate refresh tokens.

Always persist the newest refresh token atomically with the newest access token.

If token refresh fails:

- Mark Paraşüt connection as `expired` or `error`.
- Hold scheduled runs.
- Send an admin alert through Gmail if Gmail is available.
- Show the error on the integrations page.

## 11. OAuth State Security

Implement signed OAuth state for both Paraşüt and Google.

State payload:

```json
{
  "provider": "parasut",
  "userId": "admin-user-id",
  "nonce": "random-base64url",
  "exp": 1780000000000
}
```

Rules:

- Expiry: 10 minutes.
- Encode JSON payload as base64url.
- Sign encoded payload with HMAC-SHA256 using `APP_KEY` or a derived Laravel secret.
- Format: `{base64url_payload}.{base64url_signature}`.
- Validate signature using timing-safe comparison.
- Validate current authenticated admin user matches `userId`.
- Reject missing state, expired state, invalid signature, mismatched provider, and mismatched user.

## 12. Paraşüt API Client

Create:

```text
App\Services\Parasut\ParasutAuthService
App\Services\Parasut\ParasutClient
App\Services\Parasut\ParasutInvoiceService
App\Services\Parasut\ParasutEDocumentService
```

### Base URLs

API base:

```text
https://api.parasut.com/v4
```

Company-scoped request:

```text
{PARASUT_API_BASE_URL}/v4/{companyId}{path}
```

Global request:

```text
{PARASUT_API_BASE_URL}/v4{path}
```

### Headers

For all authenticated API requests:

```text
Accept: application/vnd.api+json, application/json
Authorization: Bearer {accessToken}
```

For JSON:API create/update:

```text
Content-Type: application/vnd.api+json
```

For e-Arşiv, use `application/vnd.api+json` unless Paraşüt rejects it in live testing. The existing integration used `application/json`; the official API accepts JSON-style body. Prefer the documented JSON:API content type first.

### Throttling

Respect Paraşüt's documented rate guidance:

```text
10 requests per 10 seconds
```

Implement per-connection throttle in `ParasutClient`.

Acceptable implementation:

- Database-backed lightweight throttle using cache/database store.
- Queue-level serialized Paraşüt requests for invoice jobs.
- Sleep/backoff when the limit is reached.

Do not allow worker concurrency to bypass the limit.

### Retry Rules

Retry once after `401` by refreshing the token.

Retry transient network/server errors with bounded backoff only for safe GET requests.

Do not automatically retry non-idempotent create calls (`POST /sales_invoices`, `POST /e_invoices`, `POST /e_archives`) unless a saved local remote ID proves where to resume.

For create failures after unknown remote state:

- Hold the run.
- Show the error and context.
- Require manual review.

### Error Parsing

Parse Paraşüt errors in this order:

1. If `errors` array exists, join each error's `code`, `title`, `detail`, `source.pointer`, and `message`.
2. Else use `error_description`.
3. Else use `message`.
4. Else use generic `Paraşüt isteği başarısız oldu`.

Never log access tokens, refresh tokens, client secrets, Gmail tokens, or temporary PDF URLs.

## 13. Paraşüt Connection Test

Implement connection test using:

```text
GET /v4/me?include=companies
```

Parse included `companies`.

Store:

- Paraşüt company ID.
- Company name.
- Legal name.
- Tax number.
- App URL.
- `accessible`.
- `e_invoicing_activated_at`.

If the configured company ID is not found, show available companies and hold setup until the admin selects one.

## 14. e-Fatura / e-Arşiv Selection

For every real invoice run:

1. Use customer tax number from the cloned/confirmed customer record.
2. Query:

```text
GET /{companyId}/e_invoice_inboxes?filter[vkn]={taxNumber}&page[size]=1
```

3. If the response includes an e-Fatura inbox address, create e-Fatura.
4. Otherwise create e-Arşiv.

For this B2B recurring app:

- Require recipient tax number.
- Do not silently use final-consumer TCKN `11111111111`.
- If no tax number exists, hold the run and ask the admin to fix the customer/template.

Store on customer:

- `e_invoice_status`: `unknown`, `e_invoice_available`, `e_archive_required`.
- `e_invoice_inbox_address`.
- `e_invoice_checked_at`.

## 15. Paraşüt Sales Invoice Creation

Endpoint:

```text
POST /{companyId}/sales_invoices
```

Payload shape:

```json
{
  "data": {
    "type": "sales_invoices",
    "attributes": {
      "item_type": "invoice",
      "issue_date": "2026-07-15",
      "description": "Rendered description",
      "invoice_note": "Rendered note",
      "billing_address": "...",
      "billing_postal_code": "...",
      "billing_phone": "...",
      "tax_office": "...",
      "tax_number": "...",
      "country": "Türkiye",
      "city": "...",
      "district": "...",
      "cash_sale": false,
      "currency": "TRL"
    },
    "relationships": {
      "contact": {
        "data": {
          "id": "parasut-contact-id",
          "type": "contacts"
        }
      },
      "details": {
        "data": [
          {
            "type": "sales_invoice_details",
            "attributes": {
              "quantity": 1,
              "unit_price": 1000,
              "vat_rate": 20,
              "description": "Rendered line description"
            },
            "relationships": {
              "product": {
                "data": {
                  "id": "parasut-product-id",
                  "type": "products"
                }
              }
            }
          }
        ]
      }
    }
  }
}
```

Template cloning must preserve useful source invoice fields:

- Contact relationship.
- Detail line descriptions.
- Product relationships.
- Quantity.
- Unit price.
- VAT rate.
- Discount fields.
- Currency.
- Invoice note.
- Billing fields.
- Tax number/tax office.
- Any e-document-relevant attributes available from the source invoice.

Do not auto-create contacts/products in v1.

If source invoice detail has no product relationship, allow product relationship to be omitted only if Paraşüt accepted that shape in cloned source data; otherwise hold run.

## 16. e-Fatura Creation

Endpoint:

```text
POST /{companyId}/e_invoices
```

Important confirmed API detail:

e-Fatura uses `relationships.invoice`, not `relationships.sales_invoice`.

Payload:

```json
{
  "data": {
    "type": "e_invoices",
    "attributes": {
      "scenario": "basic",
      "to": "recipient-e-invoice-inbox-address"
    },
    "relationships": {
      "invoice": {
        "data": {
          "id": "sales-invoice-id",
          "type": "sales_invoices"
        }
      }
    }
  }
}
```

Scenario:

- Default to `basic`.
- Preserve the source/cloned scenario if the cloned latest invoice indicates a different valid scenario.
- Valid scenario values from docs include `basic` and `commercial`.

## 17. e-Arşiv Creation

Endpoint:

```text
POST /{companyId}/e_archives
```

Important confirmed API detail:

e-Arşiv uses `relationships.sales_invoice`.

Payload:

```json
{
  "data": {
    "type": "e_archives",
    "attributes": {
      "note": "Optional rendered note"
    },
    "relationships": {
      "sales_invoice": {
        "data": {
          "id": "sales-invoice-id",
          "type": "sales_invoices"
        }
      }
    }
  }
}
```

Do not port `moel-shop` e-commerce `internet_sale`, shipment, cargo VKN, or payment-platform fields unless the cloned source invoice has equivalent required e-Arşiv attributes.

This app is for recurring service/company invoices, not e-commerce order invoices.

## 18. Trackable Job and PDF Reconciliation

Formalization returns a trackable job.

Store:

- `parasut_trackable_job_id`
- `parasut_sales_invoice_id`
- `parasut_e_document_type`
- `parasut_e_document_id` once known

Poll:

```text
GET /{companyId}/trackable_jobs/{jobId}
```

Job status handling:

- `pending`: keep waiting.
- `running`: keep waiting.
- `done` or any non-error final success state: continue to active document lookup.
- `error`: mark run `held` or `failed` with Paraşüt error details.

After job success, fetch:

```text
GET /{companyId}/sales_invoices/{salesInvoiceId}?include=active_e_document
```

Resolve active e-document:

1. Prefer `data.relationships.active_e_document.data`.
2. Fallback to included resource where `type` is `e_invoices` or `e_archives`.

Fetch document:

```text
GET /{companyId}/e_invoices/{id}
GET /{companyId}/e_archives/{id}
```

Final document failure statuses:

- e-Fatura: `failed`.
- e-Arşiv: `bounced`.

PDF endpoints:

```text
GET /{companyId}/e_invoices/{id}/pdf
GET /{companyId}/e_archives/{id}/pdf
```

PDF handling:

- Paraşüt can return HTTP `204` while PDF is not ready.
- Treat `204` as retryable, not failure.
- Poll every 5 seconds up to 60 times.
- On `200`, parse the temporary PDF URL from response.
- Download the PDF immediately.
- Store the PDF locally.
- Store SHA-256 hash.
- Do not expose or email Paraşüt's temporary URL.

## 19. Gmail Sending

Use Gmail API OAuth, not SMTP.

Services:

```text
App\Services\Google\GoogleAuthService
App\Services\Google\GmailSender
```

Email requirements:

- Sender: configured Gmail account.
- To/CC/BCC: from template recipients.
- Subject: rendered template.
- Body: rendered template.
- Include HTML body and plain-text fallback.
- Attach official PDF.
- Store Gmail message ID.
- Store delivery attempt.

If Gmail send fails:

- Do not recreate Paraşüt invoice.
- Keep PDF.
- Mark run `held` or `failed` at `sending_email`.
- Retry only the email phase.

## 20. Template Tokens

Support these tokens in line descriptions, invoice notes, email subject, and email body:

```text
{{customer.name}}
{{customer.tax_number}}
{{invoice.period_label}}
{{invoice.period_start}}
{{invoice.period_end}}
{{invoice.issue_date}}
{{invoice.due_date}}
{{invoice.total}}
{{invoice.currency}}
{{parasut.sales_invoice_id}}
{{parasut.e_document_type}}
{{parasut.e_document_id}}
{{parasut.invoice_number}}
```

Render period labels in Turkish by default:

```text
Ocak 2026
Şubat 2026
Mart 2026
Nisan 2026
Mayıs 2026
Haziran 2026
Temmuz 2026
Ağustos 2026
Eylül 2026
Ekim 2026
Kasım 2026
Aralık 2026
```

Use `Europe/Istanbul` for date rendering.

## 21. Data Model

Use Laravel migrations and Eloquent models.

### `users`

Use Laravel default users table plus:

```text
two_factor_secret encrypted nullable
two_factor_recovery_codes encrypted nullable
two_factor_confirmed_at timestamp nullable
must_change_password boolean default false
last_login_at timestamp nullable
```

### `oauth_connections`

Fields:

```text
id
provider enum: parasut, google
label nullable
provider_account_id nullable
provider_email nullable
access_token encrypted nullable
refresh_token encrypted nullable
token_type nullable
scopes json nullable
expires_at timestamp nullable
status enum: disconnected, connected, expired, error
last_connected_at timestamp nullable
last_refreshed_at timestamp nullable
last_error text nullable
created_at
updated_at
```

Constraint:

- One row per provider.

### `issuer_companies`

Fields:

```text
id
parasut_company_id string unique
name string nullable
legal_name string nullable
tax_number string nullable
app_url string nullable
e_invoicing_activated_at timestamp nullable
accessible boolean nullable
timezone string default Europe/Istanbul
is_active boolean default true
raw_payload json nullable
created_at
updated_at
```

Constraint:

- Only one active issuer in v1.

### `customers`

Fields:

```text
id
issuer_company_id foreign key
parasut_contact_id string
name string
tax_number string nullable
tax_office string nullable
email_snapshot string nullable
e_invoice_status enum: unknown, e_invoice_available, e_archive_required
e_invoice_inbox_address string nullable
e_invoice_checked_at timestamp nullable
raw_contact_payload json nullable
created_at
updated_at
```

Unique:

```text
issuer_company_id + parasut_contact_id
```

### `recurring_invoice_templates`

Fields:

```text
id
issuer_company_id foreign key
customer_id foreign key
name string
is_active boolean default false
schedule_day unsignedTinyInteger
schedule_time string default 09:00
timezone string default Europe/Istanbul
period_rule enum: previous_month, current_month, custom
period_offset_months integer default 0
auto_send_policy enum: dry_run_only, auto_if_unchanged, always_manual
first_real_run_requires_approval boolean default true
duplicate_strategy enum: block_same_period
e_document_strategy enum: auto_check_recipient
source_sales_invoice_id string nullable
source_invoice_date date nullable
last_cloned_at timestamp nullable
template_version integer default 1
template_hash string
currency string
expected_total decimal(12,2) nullable
invoice_payload_template json
email_subject_template text
email_body_template text
to_recipients json
cc_recipients json nullable
bcc_recipients json nullable
notes text nullable
created_at
updated_at
```

Validation:

- `schedule_day` between 1 and 31.
- `schedule_time` HH:mm.
- Recipients must include at least one To email before activation.
- Active template requires customer tax number.

### `template_line_items`

Fields:

```text
id
template_id foreign key
sort_order integer
parasut_product_id string nullable
description_template text
quantity decimal(12,4)
unit_price decimal(12,4)
vat_rate decimal(5,2) nullable
discount_type string nullable
discount_value decimal(12,4) nullable
currency string nullable
raw_detail_payload json nullable
created_at
updated_at
```

### `invoice_runs`

Fields:

```text
id
template_id foreign key
issuer_company_id foreign key
customer_id foreign key
idempotency_key string unique
scheduled_for timestamp
billing_period_start date
billing_period_end date
billing_period_label string
mode enum: dry_run, real
status enum
hold_reason text nullable
warnings json nullable
template_hash string
rendered_invoice_payload json nullable
rendered_email_subject text nullable
rendered_email_body text nullable
amount_total decimal(12,2) nullable
currency string nullable
parasut_sales_invoice_id string nullable
parasut_trackable_job_id string nullable
parasut_e_document_type enum nullable: e_invoice, e_archive
parasut_e_document_id string nullable
parasut_invoice_number string nullable
parasut_uuid string nullable
pdf_storage_path string nullable
pdf_sha256 string nullable
gmail_message_id string nullable
duplicate_check_payload json nullable
approved_by foreign key nullable
approved_at timestamp nullable
started_at timestamp nullable
finished_at timestamp nullable
failed_at timestamp nullable
failure_code string nullable
failure_message text nullable
retry_count integer default 0
created_at
updated_at
```

Statuses:

```text
queued
dry_run_ready
awaiting_approval
approved
creating_sales_invoice
formalizing_e_document
waiting_pdf
sending_email
sent
held
failed
cancelled
```

Idempotency key:

```text
template:{template_id}:period:{YYYY-MM}:scheduled:{YYYY-MM-DD}
```

### `invoice_run_events`

Fields:

```text
id
invoice_run_id foreign key
level enum: debug, info, warning, error
event string
message text
context json nullable
created_at
```

Append-only.

### `email_deliveries`

Fields:

```text
id
invoice_run_id foreign key
provider enum: gmail
to_recipients json
cc_recipients json nullable
bcc_recipients json nullable
subject text
body text
attachment_path string nullable
provider_message_id string nullable
status enum: queued, sent, failed
failure_message text nullable
sent_at timestamp nullable
created_at
updated_at
```

### `audit_logs`

Fields:

```text
id
actor_user_id foreign key nullable
action string
auditable_type string nullable
auditable_id integer nullable
before_values json nullable
after_values json nullable
ip_address string nullable
user_agent text nullable
created_at
```

### `app_settings`

Fields:

```text
id
key string unique
value json nullable
is_encrypted boolean default false
created_at
updated_at
```

## 22. Scheduler Logic

Command:

```bash
php artisan invoices:enqueue-due-runs
```

Schedule:

```php
Schedule::command('invoices:enqueue-due-runs')->everyMinute();
```

Algorithm:

1. Load active templates.
2. For each template, compute the scheduled datetime in template timezone.
3. If now is before due datetime, skip.
4. If due datetime is older than `INVOICE_MAX_MISSED_RUN_AGE_DAYS`, skip and emit warning event.
5. Compute billing period from template period rule.
6. Build idempotency key.
7. If an invoice run exists with that idempotency key, skip.
8. Create invoice run in `queued`.
9. Dispatch `ProcessInvoiceRunJob`.

Missed run behavior:

- If app was down at 09:00, the next scheduler tick after recovery enqueues once.
- Idempotency key prevents duplicates.

## 23. Run State Machine

Normal first-run dry-run:

```text
queued
-> dry_run_ready
-> awaiting_approval
-> approved
-> creating_sales_invoice
-> formalizing_e_document
-> waiting_pdf
-> sending_email
-> sent
```

Future auto-send:

```text
queued
-> approved
-> creating_sales_invoice
-> formalizing_e_document
-> waiting_pdf
-> sending_email
-> sent
```

Hold:

```text
any processing state -> held
```

Failure:

```text
any processing state -> failed
```

Manual:

```text
queued|dry_run_ready|awaiting_approval|held|failed -> cancelled
```

Rules:

- `held` means user action is required and retry may be possible.
- `failed` means unexpected system/API failure occurred.
- `cancelled` is manual only.
- Never create a second Paraşüt sales invoice for a run after `parasut_sales_invoice_id` is saved.
- If sales invoice exists but e-document failed, retry from e-document formalization.
- If e-document exists but PDF failed, retry from PDF polling.
- If PDF exists but Gmail failed, retry email only.

## 24. Duplicate Prevention

Before any real Paraşüt create call:

1. Check local `invoice_runs` for same template/customer/billing period with statuses:
   - `sent`
   - `approved`
   - `creating_sales_invoice`
   - `formalizing_e_document`
   - `waiting_pdf`
   - `sending_email`
   - `held` when a remote sales invoice/e-document ID exists
2. Check local runs with any Paraşüt remote ID for the same billing period.
3. Search Paraşüt sales invoices for the same customer and relevant date/period markers.
4. If likely duplicate exists, move run to `held`.
5. Store duplicate evidence in `duplicate_check_payload`.

Duplicate detection must not rely only on invoice issue date.

Use billing period rendered by the template as primary duplicate marker.

## 25. Auto-Send Safety

First run per template:

- Always dry-run.
- Require manual approval.
- Do not create anything in Paraşüt before approval.

Future `auto_if_unchanged` run can proceed only if all are true:

- Template hash matches last approved/sent hash.
- Rendered total matches expected total.
- Currency matches expected currency.
- Tax fields match template.
- Recipients match template.
- Billing period is new.
- No local duplicate.
- No Paraşüt duplicate evidence.
- Paraşüt OAuth is connected.
- Gmail OAuth is connected.
- No unresolved previous held/failed run for the same template.

If any check fails:

- Set run to `held`.
- Store warning.
- Send admin alert if possible.
- Show required action in Filament.

## 26. Setup Wizard

Build a guided Filament setup wizard.

Steps:

1. System check:
   - App URL is set.
   - HTTPS domain is available.
   - Timezone is Europe/Istanbul.
   - SQLite path exists/writable.
   - Storage paths writable.
   - Queue table exists.
   - Scheduler/worker health is visible.
2. Admin security:
   - Admin account exists.
   - TOTP is confirmed.
3. Paraşüt OAuth:
   - Show callback URL.
   - Connect browser OAuth.
   - Store encrypted tokens.
   - Test `/me?include=companies`.
4. Issuer company:
   - Select configured company from available companies.
   - Store one active issuer company.
5. Google/Gmail OAuth:
   - Show callback URL.
   - Connect Google OAuth.
   - Send self-test email to admin.
6. Clone templates:
   - Admin chooses customer/contact or source latest invoice.
   - Fetch latest Paraşüt invoice for customer.
   - Store raw invoice payload and normalized line items.
7. Confirm recipients:
   - Pre-fill from Paraşüt contact/email if available.
   - Admin confirms To/CC/BCC.
8. Configure schedules:
   - First default template: day 1, 09:00.
   - Second default template: day 15, 09:00.
9. Configure period rule:
   - `previous_month` or `current_month` per template.
10. Configure email template:
   - Subject/body with tokens.
11. Dry-run preview:
   - Render invoice payload.
   - Render email.
   - Show PDF not created yet.
   - Require explicit approval before real run.

Setup is complete only when all required connections/templates/security checks pass.

## 27. Filament Dashboard

Admin path:

```text
/admin
```

Navigation groups:

- Dashboard
- Templates
- Runs
- Customers
- Integrations
- Settings
- Audit

### Dashboard

Widgets:

- Next scheduled runs.
- Last successful sends.
- Held/failed runs needing attention.
- Paraşüt connection status.
- Gmail connection status.
- Queue worker health.
- Scheduler health.
- Backup status.

### Templates Resource

Table columns:

- Name.
- Customer.
- Schedule.
- Period rule.
- Expected total.
- Currency.
- Auto-send policy.
- Active.
- Last run status.
- Updated at.

Actions:

- Edit.
- Preview next run.
- Force dry-run.
- Activate/deactivate.
- Recompute template hash.
- Manually re-clone from latest Paraşüt invoice, with confirmation and audit log.

### Runs Resource

Table columns:

- Scheduled date.
- Template.
- Customer.
- Billing period.
- Status.
- Amount.
- Currency.
- E-document type.
- Paraşüt invoice number.
- Sent at.
- Hold/failure reason.

Actions:

- View.
- Approve.
- Retry.
- Cancel.
- Download PDF.
- Resend email.

No "regenerate remote invoice" action in v1.

### Customers Resource

Fields:

- Paraşüt contact ID.
- Name.
- Tax number.
- Tax office.
- Email snapshot.
- e-Fatura inbox status.
- Last e-Fatura check.
- Raw contact payload.

Actions:

- Refresh from Paraşüt.
- Re-check e-Fatura inbox.

### Integrations Page

Cards:

- Paraşüt OAuth status.
- Google OAuth status.
- Redirect URIs.
- Connect/disconnect buttons.
- Test buttons.
- Last refresh time.
- Last error.

### Settings Page

Fields/actions:

- Default timezone.
- Default run time.
- Admin alert email.
- Backup creation.
- Backup download.
- PDF/log retention manual delete tools.

### Audit Log

Read-only table:

- Timestamp.
- Actor.
- Action.
- Entity.
- Before/after summary.
- IP.
- User agent.

## 28. Backup Design

Nightly backup command:

```bash
php artisan backups:create
```

Backup includes:

- SQLite database.
- Stored PDFs.
- App settings export without raw OAuth token plaintext.
- Run logs/events.

Backup archive:

```text
storage/app/backups/YYYY-MM-DD/invoice-automation-backup-YYYY-MM-DD-HHMMSS.tar.gz
```

Do not auto-delete backups in v1.

Dashboard must allow authenticated backup downloads.

## 29. Security Requirements

- Force HTTPS via Dokploy/Traefik.
- Filament admin requires login.
- TOTP 2FA is mandatory before accessing app pages.
- OAuth start/disconnect/test routes require confirmed 2FA.
- Store OAuth tokens encrypted.
- Store Google and Paraşüt client secrets in env, not database.
- Do not log secrets.
- Do not expose local storage files publicly.
- PDF downloads require authenticated admin.
- Use CSRF protection for all admin actions.
- Mask secrets in UI.
- Show token presence/expiry, not token values.
- Use signed internal routes only for temporary admin downloads if needed.
- Do not log email bodies by default.
- Do not log Paraşüt temporary PDF URLs.

## 30. Tests

Use Laravel test suite.

Use fake Paraşüt and Gmail clients.

No automated test may create/formalize real Paraşüt invoices.

### Unit Tests

- OAuth state signing.
- OAuth state expiry.
- OAuth state tamper detection.
- OAuth state user binding.
- Token expiry calculation.
- Refresh token rotation.
- Paraşüt error parsing.
- Turkish period label rendering.
- Previous/current month period calculation.
- Template hash generation.
- Template hash changes when line item changes.
- Template hash changes when recipient changes.
- Duplicate idempotency key generation.
- Email token rendering.
- e-Fatura inbox selection.
- e-Fatura relationship key is `invoice`.
- e-Arşiv relationship key is `sales_invoice`.
- PDF `204` is retryable.
- Final failure status mapping.

### Feature Tests

- Admin login requires 2FA.
- Setup cannot complete without Paraşüt OAuth.
- Setup cannot complete without Gmail OAuth.
- Setup can store issuer company from `/me?include=companies`.
- Template can be cloned from fake Paraşüt invoice payload.
- Dry-run renders invoice and email without remote create.
- Approval transitions run to approved.
- Auto-send proceeds when unchanged.
- Auto-send holds when template hash changed.
- Duplicate period holds run.
- Gmail failure retries email only.
- PDF failure retries PDF only.
- E-document failure does not recreate sales invoice.
- Stale processing reconciliation requeues/resumes.

### Deployment Smoke Checks

- Docker image builds.
- Dokploy deploy succeeds.
- `app` service healthy.
- `worker` service healthy.
- `scheduler` service healthy.
- SQLite file created in mounted volume.
- Storage persists after redeploy.
- `/admin` loads over HTTPS.
- Queue processes a test job.
- Scheduler enqueues a fake due dry-run.
- Backup can be created and downloaded.

## 31. Implementation Order

1. Save this plan file.
2. Scaffold Laravel app in `/Users/talip/Projects/PersonalProjects/invoice`.
3. Install and configure Filament.
4. Configure SQLite, database queue, database cache/session.
5. Add auth and mandatory TOTP.
6. Add Dockerfile, entrypoint, and Dokploy-compatible `docker-compose.yml`.
7. Add migrations/models/enums.
8. Add audit logging.
9. Implement OAuth state helper.
10. Implement Paraşüt OAuth.
11. Implement Paraşüt request wrapper.
12. Implement Paraşüt connection test.
13. Implement e-Fatura inbox lookup.
14. Implement sales invoice creation from rendered template.
15. Implement e-Fatura/e-Arşiv formalization.
16. Implement trackable job polling.
17. Implement PDF polling/download/storage.
18. Implement Google OAuth.
19. Implement Gmail sender.
20. Implement setup wizard.
21. Implement template clone service.
22. Implement template renderer.
23. Implement duplicate detector.
24. Implement scheduler command.
25. Implement invoice run processor job.
26. Implement stale-run reconciliation.
27. Implement Filament resources/pages/widgets.
28. Implement backups.
29. Write tests.
30. Write runbooks:
    - `docs/runbooks/dokploy-deployment.md`
    - `docs/runbooks/first-run-checklist.md`
31. Deploy through Dokploy.
32. Run read-only Paraşüt smoke test.
33. Run Gmail self-test.
34. Run first dry-run.
35. Require user approval for first real run.

## 32. First-Run Checklist

Before first real invoice:

1. Dokploy domain works over HTTPS.
2. Admin TOTP enabled.
3. Paraşüt OAuth connected.
4. Paraşüt connection test shows correct issuer company.
5. Google OAuth connected.
6. Gmail self-test email received.
7. Two templates cloned from latest Paraşüt invoices.
8. Recipients confirmed.
9. Period rules confirmed.
10. Email subject/body preview confirmed.
11. Dry-run payload reviewed.
12. Duplicate check shows no matching period invoice.
13. User explicitly approves first real run.

## 33. Live Smoke Tests

Allowed live smoke tests before first real run:

- Paraşüt OAuth connect.
- Paraşüt `/me?include=companies`.
- Read-only fetch latest invoices for selected customers.
- e-Fatura inbox lookup.
- Gmail OAuth connect.
- Gmail test email to admin.
- Dry-run rendering.

Not allowed before explicit approval:

- `POST /sales_invoices`.
- `POST /e_invoices`.
- `POST /e_archives`.
- Real invoice email to customer.

## 34. Official API Details Already Confirmed

Paraşüt:

- API host: `api.parasut.com`.
- Scheme: HTTPS.
- Base path: `/v4`.
- Access token sent as `Authorization: Bearer {token}`.
- Access token lifetime: 2 hours.
- Refresh token request returns a new refresh token.
- e-Fatura create endpoint: `POST /{companyId}/e_invoices`.
- e-Fatura relationship key: `invoice`.
- e-Arşiv create endpoint: `POST /{companyId}/e_archives`.
- e-Arşiv relationship key: `sales_invoice`.
- e-Fatura PDF endpoint: `GET /{companyId}/e_invoices/{id}/pdf`.
- e-Arşiv PDF endpoint: `GET /{companyId}/e_archives/{id}/pdf`.
- PDF endpoint can return `204` until ready.
- PDF URL is temporary and should be downloaded, not shared with the customer.

Dokploy:

- Use Docker Compose stack.
- Use Dokploy/Traefik domain routing.
- Avoid `container_name`.
- Use relative persistent mounts under `../files/...`.

Filament:

- Filament 5 requires PHP 8.2+, Laravel 11.28+, Livewire 4+, Tailwind 4+.
- Use current stable Laravel/Filament compatible versions at implementation time.

## 35. Extracted Existing Integration Summary

The existing local Paraşüt integration that was inspected had these useful behaviors:

- Signed OAuth state with user binding and 10-minute TTL.
- Browser OAuth start/callback.
- Token exchange with `expires_in - 60` expiry buffer.
- Refresh token rotation persistence.
- Stored active Paraşüt connection.
- Env credential fallback for diagnostics.
- `/me?include=companies` connection test.
- Error parsing from Paraşüt JSON/API responses.
- 401 refresh-and-retry.
- e-Fatura inbox lookup by VKN.
- Sales invoice creation.
- e-Fatura formalization with `relationships.invoice`.
- e-Arşiv formalization with `relationships.sales_invoice`.
- Trackable job polling.
- Active e-document lookup through `include=active_e_document`.
- Document status failure detection.
- PDF URL retrieval/download.
- Stale invoice reconciliation every 5 minutes.
- Admin UI warning that creating another remote invoice does not cancel old Paraşüt records.

The new app must reuse the behavior, not the code.

## 36. Differences From Existing Integration

The new app must intentionally differ from the inspected integration:

- Use Laravel/Filament instead of NestJS/React admin.
- Use SQLite instead of Postgres.
- Use Laravel database queue instead of BullMQ/Redis.
- Use local Storage instead of MinIO.
- Use browser OAuth only, no password grant fallback.
- Do not store Paraşüt username/password.
- Do not create contacts/products by default.
- Do not include e-commerce internet-sale/shipment/payment fields unless cloned source invoice requires them.
- Do not allow casual regeneration of real remote invoices.
- Treat PDF `204` as retryable, not immediate failure.
- Add explicit Paraşüt rate throttling.
- Add richer invoice run events and audit logs.

## 37. Open Decisions

No product or stack decisions are intentionally left open.

The only deployment values the user must provide during setup are:

- Final app subdomain.
- Paraşüt client ID.
- Paraşüt client secret.
- Google OAuth client ID.
- Google OAuth client secret.
- Gmail sender account.
- Which latest Paraşüt invoice should seed each initial template, if automatic search returns more than one plausible candidate.

If more than one latest invoice candidate exists for a customer during setup, show candidates in the dashboard and ask the admin to choose. This is a setup-time selection, not an implementation ambiguity.

## 38. Acceptance Criteria

Implementation is complete when:

- App is deployed through Dokploy.
- `/admin` works over HTTPS.
- Admin login and TOTP work.
- Paraşüt OAuth connects and tests the correct issuer company.
- Gmail OAuth connects and sends a self-test email.
- At least two recurring templates can be cloned from Paraşüt.
- Template recipients and email templates are editable.
- Dry-run renders exact invoice payload and email preview.
- First real run requires approval.
- Future unchanged runs can auto-send.
- Duplicate billing periods are blocked.
- e-Fatura/e-Arşiv selection works from recipient VKN inbox lookup.
- PDF polling handles `204`.
- Official PDFs are stored locally.
- Gmail sends PDF attachments.
- Runs/events/audit logs are visible.
- Retry resumes from saved remote IDs.
- Backup can be created and downloaded.
- Full test suite passes.

## 39. References

Use these references if needed:

- Paraşüt API docs: `https://apidocs.parasut.com/`
- Paraşüt OpenAPI repository: `https://github.com/parasutcom/api-doc`
- Dokploy docs: `https://docs.dokploy.com/`
- Laravel docs: `https://laravel.com/docs`
- Filament docs: `https://filamentphp.com/docs`

Do not use the inspected `moel-shop` repository during implementation.
