# API / Route Contract

This app is a private Laravel + Filament admin dashboard, not a public API product.

## Admin

- `GET /admin`: Filament admin panel. Requires authenticated admin.
- TOTP confirmation is mandatory before protected app routes and admin resources are usable.

## Health

- `GET /up`: Laravel health endpoint.

## Paraşüt OAuth

- `GET /oauth/parasut/start`: starts browser OAuth. Requires authenticated admin with confirmed TOTP.
- `GET /oauth/parasut/callback`: validates signed state, exchanges OAuth code, stores encrypted token metadata, redirects to integrations page.
- `POST /oauth/parasut/disconnect`: disconnects stored Paraşüt OAuth connection. Requires authenticated admin with confirmed TOTP.
- `POST /oauth/parasut/test`: calls read-only connection test. Requires authenticated admin with confirmed TOTP.

## Google OAuth

- `GET /oauth/google/start`: starts browser OAuth. Requires authenticated admin with confirmed TOTP.
- `GET /oauth/google/callback`: validates signed state, exchanges OAuth code, stores encrypted token metadata, redirects to integrations page.
- `POST /oauth/google/disconnect`: disconnects stored Google OAuth connection. Requires authenticated admin with confirmed TOTP.
- `POST /oauth/google/test-email`: sends Gmail API self-test email to the configured admin/sender. Requires authenticated admin with confirmed TOTP.

## Downloads

- `GET /admin/invoice-runs/{invoiceRun}/pdf`: authenticated admin PDF download for stored official PDFs.
- `GET /admin/backups/{backup}`: authenticated admin backup download.
