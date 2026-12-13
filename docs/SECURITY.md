# Security

## Security Objectives

- Prevent a cashier from accessing the other store's records.
- Protect customer, staff, inventory, sales, order, and payment information.
- Preserve trustworthy audit history for financial and stock changes.
- Prevent overselling, duplicate provider callbacks, and unauthorized discounts/refunds.
- Keep production credentials and personal data out of source control and non-production fixtures.

## Current Implemented Controls

The local application uses server-side staff authentication, role policies, cashier store assignment, Form Request validation, escaped Blade output, audited catalogue/settings/customer and inventory writes, rate-limited staff authentication, and disabled-account checks. Product and category image uploads validate image content, supported JPG/PNG/WebP types, and a 5 MB size limit, and use generated paths on the public storage disk. These controls cover implemented modules only; a complete production security review, infrastructure hardening, and transactional payment/order protections remain pending.

## Identity and Access Control

- Use Laravel authentication and server-side policies/gates for every protected action.
- Apply least privilege to Admin, Inventory Manager, Store Cashier, and Customer access.
- Assign each cashier to exactly one store and derive store scope from the authenticated account.
- Do not authorize access from a request-provided `store_id`.
- Require explicit permissions for discounts, price overrides, cancellations, refunds, returns, stock adjustments, imports, user management, settings, and reports/exports.
- Reauthorize privileged actions on the server even when controls are hidden in the interface.
- Define session timeout, password, reset, lockout, and optional MFA policies before production.
- Immediately revoke access for disabled staff accounts and invalidate active sessions where supported.

## Store Isolation

- Apply store scope to list, detail, create, update, delete, export, report, return, and refund operations.
- Test direct identifier manipulation and nested-resource access across stores.
- Return responses that do not reveal whether an unauthorized cross-store record exists.
- Include store identity in sales, inventory movements, audits, receipts, and operational logs.
- Review background jobs and scheduled tasks for the same scoping rules as web requests.

## Input, Output, and Browser Security

- Validate input with Form Requests or structured validators and use allowlists for statuses and transitions.
- Encode output in Blade and sanitize only the rich-text fields the application explicitly permits.
- Use Laravel CSRF protection for state-changing browser requests.
- Use Eloquent/query bindings; never concatenate untrusted SQL.
- Protect mass assignment with explicit fillable fields, DTOs, or mapped input.
- Rate-limit login, password reset, coupon checks, barcode/product lookup where abuse is possible, checkout, and provider callbacks.
- Regenerate sessions after authentication and privilege changes.
- Use Secure, HttpOnly, and appropriate SameSite cookies in production.
- Set a restrictive Content Security Policy and standard security headers compatible with selected payment/shipping providers.

## File and Import Security

- Validate image and import file extension, MIME type, size, and actual content.
- Store uploads outside executable paths and generate server-controlled filenames.
- Prevent path traversal and executable uploads.
- Limit image dimensions and processing resources.
- Treat spreadsheet cells and CSV exports as untrusted; mitigate formula injection.
- Validate every initial-import row, enforce SKU/barcode uniqueness, and avoid partial application.
- Restrict import and error-report downloads to authorized users.

The current product importer accepts `.xlsx` files up to 10 MB, requires the expected `Products` sheet and exact headers, rejects formulas, limits imports to 500 variant rows, and validates catalogue names, identifiers, prices, and quantities before creating Pending Review products. Upload, review, approval, removal, and template routes require catalogue permissions. Pending products are excluded from storefront and POS publication; stock stays at zero until each product is approved. Approval checks batch ownership and product state, then applies status and stock changes transactionally. Only imported Pending Review products can be removed; Draft and Published products cannot. Batch and product lifecycle actions are audited. Downloadable error reports remain pending.

## Payments and Provider Integrations

- Use hosted or tokenized payment flows; never collect or store raw card numbers or CVV.
- Keep provider credentials in environment configuration or an approved secret manager.
- Verify callback signatures, timestamps, source requirements, and expected amount/currency.
- Store unique provider event IDs and make callbacks idempotent and replay-safe.
- Do not mark an order paid solely from browser redirect parameters.
- Use timeouts, bounded retries, and safe error handling for payment, shipping, email, and storage calls.
- Redact credentials, tokens, payment payload secrets, and excessive personal information from logs.

## Inventory and Financial Integrity

- Use database transactions and row locks or atomic updates for receiving, reservations, checkout, POS finalization, cancellations, returns, and refunds.
- Recalculate authoritative totals on the server; never trust prices, discounts, taxes, shipping, or totals submitted by the browser.
- Preserve original sales/orders and use compensating records for cancellation, return, refund, and stock correction.
- Require reason codes and actor identity for privileged inventory and financial changes.
- Enforce unique business references and provider-event identifiers at database level.

## Sensitive Data and Privacy

- Never commit `.env`, credentials, production dumps, API keys, or customer information.
- Minimize collected customer data and restrict search, display, exports, and retention.
- Mask customer and payment identifiers in logs, exceptions, screenshots, and support materials.
- Hash passwords only through Laravel's supported password hashing.
- Encrypt sensitive data at rest when its risk and access pattern justify field-level encryption.
- Define approved retention, anonymization, and deletion behavior before production.

## Audit Requirements

Audit at least:

- Authentication failures and relevant login/session security events
- User, role, permission, and cashier-store assignment changes
- Product price and sensitive setting changes
- Receiving, imports, stock adjustments, damage, and transfers if enabled
- Discounts, cancellations, returns, refunds, and manual order/payment transitions
- Reports or exports containing sensitive or financial data

Each event should include actor, store where applicable, action, affected entity, timestamp, request/correlation ID, and safe before/after values. Protect audit records from ordinary editing and deletion.

## Infrastructure and Operations

- Enforce HTTPS and redirect HTTP in staging/production.
- Expose only the Laravel `public` directory through the web server.
- Disable debug mode and detailed exception output in production.
- Use separate least-privilege database, mail, storage, and provider credentials per environment.
- Patch PHP, Laravel, Composer/npm dependencies, MySQL, and server software.
- Run Composer and npm vulnerability checks in CI and before release.
- Restrict administrative endpoints by authentication and, where appropriate, network controls.
- Back up database and media, encrypt backups, restrict access, and test restoration.
- Monitor failed jobs, authentication anomalies, provider callback failures, unusual refunds, and unusual stock adjustments.

## Secure Delivery Checklist

- Authorization and cross-store isolation tests pass.
- Secrets and production data scans pass.
- Dependency audits have no unapproved high-risk findings.
- Payment/shipping callback validation is tested against replay and tampering.
- Production debug, cookie, HTTPS, CORS/CSP, queue, and logging settings are reviewed.
- Backup restoration and rollback are demonstrated.
- Staff training covers account security, refund permissions, and handling customer information.

## Incident Response

1. Contain the affected account, integration, service, or environment.
2. Preserve logs, audit records, affected identifiers, and a timeline.
3. Rotate exposed credentials and invalidate compromised sessions/tokens.
4. Patch the root cause and test the correction.
5. Assess affected records and any legal/customer notification obligations.
6. Restore service from a trusted state and monitor closely.
7. Document corrective and preventive actions.
