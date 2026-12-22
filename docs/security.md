# Security, privacy and email

## Implemented controls

- Session login uses hashed passwords, throttling, session regeneration, logout invalidation and CSRF.
- No self-registration or default account. Local Artisan provisioning intentionally marks synthetic users approved; it is not real email verification.
- Schedule D is gated by active/verified user, active customer, and explicit permissions. The account's customer ID scopes every query and insert. Unknown or other-customer record IDs return 404.
- Manager permission is required for resource mutations; import permission is separate. A viewer can read only own tenant.
- Blade escapes displayed values. File type and size restrictions, formula rejection, bounded ZIP expansion, row validation, transaction, unique DB index and scoped references reduce import risks.
- Temporary files are stored outside the web root and removed after processing. Keep private storage and session files inaccessible to the HTTP server.
- Sensitive module responses use no-store, no-frame, same-origin referrer and nosniff headers. Production HTTPS, secure cookies and server-level security headers are additional requirements.
- No plaintext passwords, archived database, legacy SMTP configuration, original logs or report screenshots included. Do not commit .env or tax data.
- Production deployments require supported framework/dependency patches, audit, security review, backups and retention controls.

## Local setup for permissions

`php artisan migrate --seed` creates permissions and manager/viewer roles. `schedule-d:demo-user` can create a new isolated synthetic customer and account only when APP_ENV=local. Password input is hidden. Production account provisioning and real email verification are not part of the portfolio.

For legacy integration, an authorized administrator must assign `schedule-d-viewer` or `schedule-d-manager` to approved users using the existing administration process. Do not expose a public user-role assignment endpoint. Review existing roles before enabling this module.

## Optional SMTP

Default `MAIL_MAILER=log` avoids sending email. The dedicated CLI mail check contains no tax data:

```bash
php artisan schedule-d:mail-check demo@example.test
```

For an authorized Gmail test, use a dedicated account that permits app passwords and has 2-Step Verification enabled. Google recommends OAuth where possible; do not enable a deprecated "less secure apps" setting. See [Google app passwords](https://support.google.com/accounts/answer/185833) and [Gmail SMTP settings](https://support.google.com/a/answer/176600).

Edit **your private local .env** (never paste real secrets in this repository):

```dotenv
MAIL_MAILER=smtp
MAIL_SCHEME=smtps
MAIL_HOST=smtp.gmail.com
MAIL_PORT=465
MAIL_USERNAME=your-authorized-account@example.com
MAIL_PASSWORD=your-generated-app-password
MAIL_FROM_ADDRESS=your-authorized-account@example.com
MAIL_FROM_NAME="Arada Schedule D"
```

The implicit-TLS port 465 configuration avoids relying on opportunistic upgrade of an unencrypted connection. Use OAuth or an approved transactional email service in production. Then:

```bash
php artisan config:clear
php artisan schedule-d:mail-check your-authorized-test-recipient@example.com --send
```

The command reports transport acceptance, not guaranteed delivery. Verify the recipient inbox. The demo does not send mail automatically on imports or record changes. Live SMTP delivery has not been verified.

## Outstanding security risks / release gates

- Run `composer audit --locked` after resolving dependencies and review advisories; no claim of vulnerability-free code.
- Test the application and import parsers on the chosen deployment runtime; consider sandboxed workers, CPU/memory limits, malware scanning, request limits and upload size at the web server.
- Review authorization and tenant boundaries end-to-end in the actual legacy platform, including routes not included here.
- Do not use real taxpayer data. Validate legal compliance, audit log/access retention, encryption at rest, and deletion rules.
- Add stronger audit events (who updated/archived and change history), concurrency protection for edits, monitoring and operational orphan-file cleanup before production.
- Keep user passwords, secret keys, taxpayer IDs and email credentials out of logs and screenshots.
- Remote sending is an explicit console operation; use an authorized recipient only.
