# First-Run Checklist

Before approving the first real invoice:

- Dokploy domain works over HTTPS.
- Admin account exists.
- Admin app-authenticator 2FA is configured.
- Paraşüt OAuth is connected.
- Paraşüt `/me?include=companies` test shows the correct issuer company.
- Google OAuth is connected.
- Gmail sender account is correct.
- At least two recurring templates are cloned from latest Paraşüt invoices.
- Template recipients are confirmed.
- Schedule days are confirmed.
- Period rules are confirmed.
- Email subject/body previews are confirmed.
- Dry-run payloads are reviewed.
- Duplicate check shows no matching billing-period invoice.
- The first real run is approved explicitly from the invoice run table.

Do not run any of these before explicit approval:

- `POST /sales_invoices`
- `POST /e_invoices`
- `POST /e_archives`
- Customer invoice email delivery
