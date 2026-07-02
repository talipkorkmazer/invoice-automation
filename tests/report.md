# Test Report

Generated: 2026-07-02 08:59:55 Europe/Istanbul

## Summary

Fresh comprehensive runtime status: passing.

- App server: running at `http://127.0.0.1:8080` via `php artisan serve --host=127.0.0.1 --port=8080`.
- Queue worker: running via `php artisan queue:work database --sleep=1 --tries=1 --timeout=120`.
- Scheduler: running via `php artisan schedule:work`.
- `php artisan test`: passed, 12 tests, 40 assertions.
- `vendor/bin/pint --test`: passed.
- `php artisan migrate --force`: passed, nothing pending.
- `php artisan route:list --path=admin`: passed, 20 admin/Filament routes registered.
- `php artisan route:list --path=oauth`: passed, 8 OAuth routes registered.
- `php artisan schedule:list`: passed, invoice enqueue, stale-run reconciliation, and backup schedules registered.
- `curl http://127.0.0.1:8080/up`: passed, HTTP 200.
- `curl -I http://127.0.0.1:8080/admin`: passed, HTTP 302 to `/admin/login` for anonymous requests.
- `php artisan backups:create`: passed, created `storage/app/backups/2026-07-02/invoice-automation-backup-2026-07-02-055455.tar.gz`.
- `php artisan invoices:enqueue-due-runs --dispatch`: passed, created 0 new runs on repeat execution, confirming idempotency after the seeded due run.
- SQLite queue state: passed, 0 pending jobs and 0 failed jobs.
- Runtime invoice run state: passed, 1 seeded dry-run invoice run in `awaiting_approval` for `Haziran 2026`.
- `composer check-platform-reqs`: passed.
- `docker compose config`: passed.
- `docker compose build`: passed for `app`, `worker`, and `scheduler`.

## Browser QA

Authenticated desktop browser sweep: passing, 0 fresh console warnings/errors.

| Page | Result | Evidence |
| --- | --- | --- |
| Dashboard | Pass | Brand is `Invoice Automation`; default Filament info card removed; stats render for active templates, held/failed runs, Paraşüt, and Gmail. |
| Integrations | Pass | Paraşüt and Google cards render connected seeded OAuth state without triggering external OAuth flows. |
| Settings | Pass | Runtime settings and backup action surface render. |
| Setup Wizard | Pass | First-run readiness checks render with seeded runtime state. |
| Audit Logs | Pass | Audit log resource renders empty state/table controls. |
| Customers list | Pass | `QA Customer` seeded record appears. |
| Customer create | Pass | Create form renders issuer/customer fields. |
| Customer edit | Pass | Saved form values include `QA Customer`. |
| Invoice Runs list | Pass | Seeded `QA Customer` run appears for `Haziran 2026`. |
| Invoice Run create | Pass | Create form renders template and issuer selections. |
| Invoice Run edit | Pass | Saved run values render in the edit form. |
| Recurring Invoice Templates list | Pass | `QA Monthly 1` and `QA Monthly 15` appear. |
| Template create | Pass | Create form renders customer, schedule, line, and email fields. |
| Template edit | Pass | Saved form values include `QA Monthly 1`. |
| Profile | Pass | Profile and authenticator app MFA controls render; saved name is `QA Admin`. |
| Mobile dashboard, 390px viewport | Pass | Authenticated dashboard renders brand and stats in local Chrome with no console issues. |

Screenshots were captured under `/tmp/invoice-runtime-qa/`.

## Test Coverage

- OAuth state signing, expiry, tamper detection, and user binding.
- Paraşüt token expiry buffer and refresh-token rotation.
- Paraşüt error parsing.
- Turkish period label rendering.
- Template token rendering.
- Template hash changes when line items or recipients change.
- e-Fatura relationship key is `invoice`.
- e-Arşiv relationship key is `sales_invoice`.
- PDF `204` readiness status is retryable.
- Final e-document failure status mapping.
- Admin/OAuth route protection with mandatory 2FA.
- Template cloning from a fake Paraşüt invoice payload.
- Dry-run rendering without remote invoice creation.
- Auto-send when unchanged with fake Paraşüt/Gmail clients.
- Auto-send hold when template hash changes.
- Duplicate billing period hold.
- Scheduler idempotently queues a due dry-run once.

## Historical Failures Fixed

- First full test run failed because Laravel inferred `o_auth_connections` for `OAuthConnection`. Fixed by pinning the model table to `oauth_connections`.
- First Pint check failed on generated/import formatting. Fixed with `vendor/bin/pint`, then reran tests.
- First Docker build passed but included local `vendor/` in context. Fixed with `.dockerignore` and rebuilt successfully.
- A local QA command used unsupported `php artisan route:list --compact`, which logged an error. Fixed by using supported route-list commands; final route checks passed.
- During live browser testing after `config:clear`, an old Livewire request produced a transient JSON parse console error. Fresh desktop and mobile browser sweeps after reload had 0 console warnings/errors.
- Dashboard originally showed scaffold branding/default Filament content and then a blank stats panel after cleanup. Fixed by setting the panel brand to `Invoice Automation`, removing the default Filament info widget, and registering `InvoiceStatusOverview` explicitly.

## Non-Blocking Known Issues

- No known local runtime bugs remain from this pass.
- Live Dokploy deployment was not executed from this local workspace because production subdomain, VPS/Dokploy project selection, Paraşüt OAuth credentials, Google OAuth credentials, and Gmail sender authorization are environment inputs the plan says the user must provide.
- Live Paraşüt `/me?include=companies`, read-only invoice clone lookup, Gmail OAuth, and Gmail self-test were not run for the same credential/subdomain reason.
- No real Paraşüt invoice, e-Fatura/e-Arşiv formalization, or customer email send was attempted. This is intentional and required before explicit first-run approval.
