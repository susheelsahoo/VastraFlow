# Testing

## Strategy

Use PHPUnit with behavior-focused feature tests for request, database, authorization, and workflow contracts. Use unit tests only for framework-independent calculations, value objects, and state-transition rules.

Every proposal requirement should map to automated coverage where practical and a manual/client acceptance check where hardware, responsive rendering, or third-party systems are involved.

## Test Conventions

- Prefer a feature test first for behavior reachable through an HTTP request.
- Name files `{ClassName}Test.php` and test methods by observable result and condition.
- Keep arrange, act, and assert sections clear and self-contained.
- Use Laravel response, database, model, queue, notification, mail, and storage assertions.
- For a write, assert the response, database state, and relevant side effects; assert no changes on failure.
- Use `assertSame()` for plain value comparisons.
- Keep the full permission matrix in policy tests and one denied case at the endpoint to prove authorization is invoked.
- Test validation through actual requests and assert user-visible messages.
- Do not test Laravel framework behavior or duplicate the same defect detection across layers.

## Required Automated Coverage

### Identity, Authorization, and Store Isolation

- Staff and customer authentication, password reset, session security, and disabled accounts
- Admin, Inventory Manager, Cashier 1 (Store 1), and Cashier 2 (Store 2) policy matrix
- Cashier access restricted to the assigned store for inventory, sales, returns, refunds, cashier totals, reports, and exports
- Cross-store direct object requests return a response that does not disclose record existence
- Privileged discount, price override, adjustment, cancellation, return, refund, import, setting, and user-management permissions

### Catalogue, Variants, SKU, and Barcode

- Category, collection, product, image, and stitched/unstitched behavior
- Approved size, colour, design, and variant combinations
- Unique SKU and barcode validation at request and database boundaries
- Barcode lookup and not-found/duplicate handling
- Publication and availability behavior on storefront lists/details
- Pending Review-only product removal, stock/reservation rejection, audit retention, and denial for Draft/Published products and cashiers
- Escaping of user-managed names and descriptions in pages, receipts, labels, and mail

The focused catalogue feature suite covers Pending Review import products, individual and partial approval to Draft, opening-stock movements, batch auditing, pending-only removal, safe batch discard, legacy batch preparation, and denial of Draft/Published product deletion.

### Purchasing, Import, and Inventory

- Supplier, purchase, receipt, and stock-receiving workflows
- Opening-stock import validation, duplicate detection, row error reporting, atomicity, and safe rerun behavior
- Store/variant inventory creation and low-stock calculation
- Adjustment reason and authorization requirements
- Available, reserved, sold, returned, and damaged movement behavior
- Movement immutability and compensating corrections
- Approved transfer workflow if transfers enter scope
- Concurrent reservation/POS attempts cannot oversell the final unit

Current automated inventory coverage includes permission checks, current-stock filtering, output escaping, correction and damage movements, reserved-stock protection, threshold audits, movement filtering, and posted-movement immutability. The XLSX importer has feature coverage for Pending Review product creation, review, partial approval, opening stock, auditing, safe removal/discard, legacy batch preparation, and cashier denial. Malformed workbook variants and approval rollback after a simulated partial failure still need dedicated coverage. Receiving, sales/reservations/returns, transfers, and concurrency tests remain tied to their future workflows.

### POS

- Scan/manual barcode entry uses only the cashier's store
- Server-side price, tax, discount, and total calculation
- Authorized and unauthorized discounts
- Successful finalization atomically writes sale, immutable items, payment, stock movement, and audit records
- Insufficient stock or payment failure leaves no partial sale or movement
- Receipt content and store/cashier identity
- Cancellation, partial/full return, and refund behavior under approved rules
- Daily cashier totals and store/channel reporting

### Online Store and Orders

- Catalogue search, category/collection browsing, new arrivals, details, cart, and responsive route behavior
- Registered customer and guest checkout validation
- Address and customer data access boundaries
- Approved fulfilment-store selection and reservation lifecycle
- Coupon eligibility, limits, validity, and stacking rules
- Tax, shipping, totals, and currency calculations
- Payment success, failure, cancellation, duplicate/replayed callbacks, wrong signature, wrong amount, and wrong currency
- Order confirmation, status history, customer history, transactional email, cancellation, return, refund, and stock restoration
- Reservation expiry and release jobs

### Reports, Settings, and Security

- Sales, stock, low-stock, movement, return, refund, and cashier-total filters and totals
- Store and role scope on every report and export
- Dynamic sort/filter fields reject injection attempts
- Unexpected payload keys cannot change protected attributes
- Upload type, size, content, and path validation
- Secrets and sensitive customer/payment data are absent from logs and exports
- Provider calls have exact HTTP fakes and tests prevent stray network requests

## Calculation and State Tests

Use data providers for approved boundary matrices:

- Prices, percentage/fixed discounts, coupons, tax, shipping, refunds, and rounding
- Stock availability and reservations
- Sale, order, payment, shipment, return, refund, and import transitions
- Fulfilment-store selection after its policy is approved
- Barcode/SKU format and uniqueness rules
- Role and permission combinations

Expected values must be fixed known results, not recomputed by the same implementation logic.

## Test Data and Isolation

- Use factories with named states for stores, roles, variants, customers, orders, sales, and inventory conditions.
- Each test creates the mutable records it reads; do not depend on seed order or another test.
- Use `LazilyRefreshDatabase` for database tests.
- Use synthetic data only; never copy production personal or payment information.
- Freeze time for coupon validity, reservation expiry, order status timing, and report periods.
- Control random identifiers when they are asserted.
- Fake mail, notifications, queues, storage, events, HTTP, exceptions, and sleep using Laravel facilities.
- Match exact outbound endpoints and prevent stray HTTP requests.
- Use the real test database rather than mocking Eloquent/query builders.
- Ensure tests pass individually, in random order, and eventually in parallel.

The test environment uses SQLite in memory for the scaffold. Before release, run database-sensitive migration and concurrency tests against the supported MySQL version as well.

## Commands

```bash
# Complete suite
composer test

# Focused suites or behavior
php artisan test --testsuite=Unit
php artisan test --testsuite=Feature
php artisan test --filter=Inventory

# Formatting and dependency checks
vendor/bin/pint
composer audit --locked
npm audit
```

Use `--parallel` only after the suite has isolated databases, files, cache keys, queues, and other shared resources. Profile before applying suite-wide performance changes.

## Manual and Client Acceptance

- Complete a barcode sale and print a receipt in Store 1 and Store 2 with approved scanners/printers.
- Confirm each cashier cannot discover or access the other store's records.
- Receive stock, adjust it with a reason, view its history, and trigger a low-stock alert.
- Import the agreed initial catalogue/opening-stock template and review invalid-row reporting.
- Place registered and guest online orders and verify approved fulfilment, reservation, confirmation, and history behavior.
- Exercise cancellation, return, and refund cases and confirm inventory restoration.
- Verify daily cashier totals and reports against known transaction fixtures.
- Test payment, shipping, and email providers in their sandbox/staging environments.
- Review storefront, administration, and POS on approved mobile, tablet, and desktop sizes.
- Validate label and receipt output using the exact selected hardware.
- Complete basic staff training and handover checks.

Real-browser automation is not currently installed. Add a browser-test dependency only when separately approved; until then, responsive and hardware interactions remain manual acceptance work.

## Release Gate

A release requires:

- Passing feature and unit suites
- MySQL migration and rollback validation
- Successful formatting, dependency audit, and secret scan
- Authorization and cross-store isolation review
- Inventory and payment concurrency/idempotency tests
- Staging smoke test with queue and scheduler running
- Backup/restore and rollback evidence
- Client acceptance of the applicable weekly/final milestone

Known failures require documented risk, owner, and explicit approval before release.

## Current Test-Suite Status

Feature and policy tests currently cover staff authentication/password reset/account status, role and store policies, staff-user management, customer administration, catalogue and variants, product preview, inventory adjustments and movement history, website settings, the Admin dashboard, POS login/preview, storefront home/product/checkout previews, catalogue seeding, output escaping, and administrator provisioning. The suite was not run as part of the latest catalogue update.

Dedicated tests for category image upload/replacement/removal, bulk product status changes, the full `/shop` page, and the eight-product home-page limit are not yet present. Transactional POS sales, checkout persistence, orders/reservations, providers, returns/refunds, importing, purchasing, concurrency, and hardware behavior remain unimplemented and therefore lack workflow coverage. The two `ExampleTest` files are framework placeholders.
