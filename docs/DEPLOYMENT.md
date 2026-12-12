# Deployment

## Scope and Responsibilities

The proposal includes deployment assistance, basic staff training, and handover. It does not include hosting, domain registration, email-service fees, third-party subscriptions, payment/shipping transaction charges, or hardware. The client must provide approved infrastructure and provider accounts in time for staging and production setup.

## Environments

- **Local:** Developer environment with synthetic data and local services.
- **Staging:** Production-like environment for integrations, hardware checks where possible, client review, and acceptance testing.
- **Production:** Restricted live environment containing customer, inventory, sales, and order data.

Use separate credentials, databases, storage, mail, payment, and shipping configuration in each environment. Never copy production customer/payment data into local or routine test environments.

## Current Deployment Readiness

The application is currently developed against a local Laravel/MySQL environment. No staging or production deployment, production domain, CI workflow, provider credentials, or client release acceptance is recorded. The local schema includes catalogue, store inventory, customer administration, audit, and website-settings foundations; transactional checkout/POS and external integrations are not release-ready. Do not use this preview as a live sales system.

## Runtime Prerequisites

- PHP 8.3 or newer with Laravel 13 extensions
- Composer 2
- Supported MySQL version
- Node.js/npm for build jobs; production needs only built assets
- Web server whose document root is Laravel's `public` directory
- HTTPS certificate and secure DNS/domain configuration
- Long-running queue worker and one-minute scheduler trigger
- Persistent product-image/media storage
- Cache/session service if required by the chosen topology
- Approved mail, payment, and shipping credentials
- Centralized logs, uptime/error monitoring, and backup storage

The initial scaffold uses Laravel 13.45, PHPUnit 12.5, Node.js 25, and npm 11. Production/CI versions must remain supported by the committed lock files. Node 25 is suitable for the current local scaffold but production build infrastructure should prefer a supported stable/LTS line compatible with Vite.

## Required Configuration

- `APP_ENV=production`, `APP_DEBUG=false`, canonical `APP_URL`, locale, and timezone/display policy
- Stable `APP_KEY` stored in an approved secret manager
- Least-privilege database credentials and TLS where supported
- Production cache, session, queue, mail, filesystem, logging, and trusted proxy settings
- Secure cookies, HTTPS enforcement, CORS/CSP/security headers, and rate limits
- Two protected store records and approved staff role/permission seeds
- Business profile, taxes, discounts, payment, shipping, email, returns/refunds, receipt, and label settings
- Provider callback URLs, signing secrets, and idempotency behavior
- Queue retry/backoff/failure policy and scheduled reservation-expiry behavior

Do not run `key:generate` during routine deployments. Losing or rotating the application key without a migration plan can make encrypted data unreadable.

## Build and Initial Release

```bash
composer install --no-dev --classmap-authoritative --no-interaction
npm ci
npm run build
php artisan migrate --force
php artisan storage:link
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Generate and securely register the production `APP_KEY` before the first release only. Run approved role, permission, and store seeders explicitly; never run demo/customer fixtures in production.

Configure:

```cron
* * * * * cd /path/to/vastra-flow && php artisan schedule:run >> /dev/null 2>&1
```

Supervise queue workers with automatic restart, bounded retries, timeouts, graceful shutdown, and failed-job alerts. Run `php artisan queue:restart` after a release when required.

## Database and Initial Data

- Back up the database before migrations or initial import.
- Validate migrations against a production-like copy or schema.
- Use the agreed template for the one included product/opening-stock import.
- Run a dry validation and resolve duplicate SKU/barcode and invalid-row errors before applying the batch.
- Record opening balances as auditable movements.
- Reconcile imported product counts and per-store quantities with signed-off source totals.
- Keep the source file, sanitized error report, import checksum, and reconciliation evidence under approved access controls.

## Release Procedure

1. Confirm the release scope, changelog, client milestone approval, and unresolved risks.
2. Pass automated tests, MySQL migration checks, asset build, formatting, vulnerability, and secret scans.
3. Verify a recent restorable database/media backup.
4. Deploy an immutable release artifact and install locked dependencies.
5. Enable maintenance mode only if the migration/release requires it.
6. Run migrations and approved one-time commands.
7. Clear and rebuild caches and restart queue workers.
8. Disable maintenance mode.
9. Run post-deployment smoke tests.
10. Monitor logs, queues, callbacks, checkout, POS, and inventory consistency.

## Post-deployment Smoke Tests

- Admin and Inventory Manager login and authorization
- Store 1 and Store 2 cashier isolation
- Barcode lookup and one controlled POS sale/receipt per store
- Catalogue, product detail, cart, registered/guest checkout, and order confirmation
- Payment/shipping sandbox or controlled production-health checks
- Transactional email delivery
- Queue, scheduler, failed jobs, logs, and monitoring
- Stock reservation/release and sale/order movement consistency
- Sales and inventory report totals
- Product images and other persistent media

## Rollback

- Keep the previous application artifact and configuration reference available.
- Prefer backward-compatible expand/migrate/contract schema changes.
- Roll back application code first when the deployed schema remains compatible.
- Use migration rollback only after reviewing data written since deployment.
- Restore a database backup only when necessary and with explicit business approval because it discards subsequent writes.
- Reconcile external payment/shipping events and inventory movements after any partial incident.
- Document the rollback decision, affected interval, and follow-up corrections.

## Backups and Recovery

- Back up MySQL and persistent media on an approved schedule.
- Encrypt backups, restrict access, and store copies in a separate failure domain.
- Define retention, recovery point objective, and recovery time objective with the client/host.
- Test restoration before launch and periodically afterward.
- Include database, media, environment/secret references, scheduler/worker configuration, and deployment instructions in recovery documentation.

## Training and Handover

Handover should include:

- Admin, inventory, POS, online-order, return/refund, report, and user-management walkthroughs
- Selected scanner, label printer, and receipt printer operating guidance
- Initial import result and stock reconciliation
- Production URLs, provider ownership, credential-transfer procedure, and access list
- Backup, restoration, monitoring, incident, release, and rollback procedures
- Known limitations, unresolved decisions, and support-contact process
- Source code and applicable build/deployment instructions

Do not place live secrets in handover documents.

## Post-delivery Support

- For 60 days after delivery, cover bug fixes and changes to the agreed features.
- Provide one year of technical guidance on application use.
- Treat new features and out-of-scope work as separate estimates.
- Record delivery/acceptance date because support periods start from delivery.
- Use a reproducible issue report containing environment, role/store, steps, expected result, actual result, and safe logs/screenshots.

## Production Readiness Blockers

Production release cannot be finalized until the client confirms:

- Hosting, domain, HTTPS, mail, and operational ownership
- Payment and shipping providers and credentials
- Tax, discount, cancellation, return, and refund rules
- Online fulfilment/reservation policy
- Selected scanner/printer hardware and tested formats
- Initial data template and reconciled source data
- Backup/retention requirements and authorized production users
