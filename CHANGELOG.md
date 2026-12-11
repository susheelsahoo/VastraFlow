# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the project intends to follow [Semantic Versioning](https://semver.org/spec/v2.0.0.html) after its first release.

## [Unreleased]

### Fixed

- Restored the dark desktop admin sidebar background overridden by Bootstrap's responsive offcanvas styles.

### Added

- Approved variant-level barcode identity with required globally unique SKU/barcode fields, database backfill and constraints, catalogue entry/search/display, seeded identifiers, and validation coverage.
- Rerunnable catalogue demo seeder with design-matched categories, collections, products, trusted local images, variants, and audited opening inventory for both stores.
- Administrator-only customer management with search/status filters, ULID public identifiers, validated customer profiles, multiple billing/shipping addresses, active-status control, privacy-safe audit records, retention-safe no-delete routing, and authorization/validation tests.
- Dedicated POS staff login design with active-account authentication, cashier store-assignment enforcement, POS permission middleware, session-safe login/logout, audited access, and authenticated staff/store identity in the preview header.
- Responsive, presentation-only Laravel POS preview with shared layout partials, barcode/search presentation, product filtering, browser-local basket interactions, payment-method presentation, and explicit non-persistence notices.
- Laravel-rendered client-review storefront preview with responsive home, product-detail, cart, and checkout presentation pages based on the supplied Gurniwaz design; ordering, payment, and stock persistence remain intentionally disabled.
- Inventory dashboard with store, product, and stock-status filters; on-hand, reserved, available, and reorder-level visibility; and low/out-of-stock indicators.
- Authorized, audited stock corrections and damaged-stock write-offs with mandatory reasons, row locking, reserved-stock protection, and immutable movement history.
- Per-store/variant reorder-level management plus permission-aware Inventory navigation for current stock and movement history.
- Administrator-only website settings for business identity, storefront metadata, INR/display defaults, low-stock defaults, and the two protected stores' contact and receipt details.
- Audited settings updates with strict allowlists and non-secret placeholders for unresolved payment, shipping, tax, fulfilment, email, label, and receipt decisions.
- Size/colour product variants with separate Store 1 and Store 2 quantities, locked balance updates, and immutable opening/adjustment stock movements.
- Catalogue management for categories, collections, stitched/unstitched products, INR pricing, draft/published status, and ordered product images.
- Permission-aware catalogue navigation and the `/admin/catalogue` entry point.
- Catalogue validation, authorization policies, audit records, filtering, output escaping, and automated tests.
- Staff-user management with search, fixed role assignment, account activation/deactivation, and mandatory cashier store assignment.
- Typed least-privilege permissions for Admin, Inventory Manager, Cashier 1, and Cashier 2, including reserved sensitive permissions that remain ungranted until business rules are approved.
- Staff password recovery, disabled-account enforcement, sensitive session revocation, and audited authentication/access changes.
- Protected Store 1 and Store 2 seed records plus reusable authenticated-user store-access checks.
- Authorization, validation, password-reset, audit, output-escaping, account-status, and store-isolation tests for staff access.
- Secure administrator login/logout with rate limiting, role enforcement, and session regeneration.
- Responsive Bootstrap administration dashboard and navigation shell.
- Interactive `admin:create` command for provisioning administrators without committed credentials.
- Administrator authentication, authorization, output-escaping, throttling, and command feature tests.
- Laravel 13.45 application scaffold with MySQL configuration.
- Composer and npm dependency locks, Vite asset pipeline, and PHPUnit test setup.
- Laravel Boost project guidance and agent configuration.
- Initial project documentation structure.
- Requirements, architecture, database, security, testing, deployment, and status documents.

### Changed

- Renamed the application and visible administration/POS branding to Gurniwaz Boutique, with `GB` brand marks and the concise `GNB-{product}-{size}-{colour}` SKU convention.
- Added an authenticated storefront preview for real catalogue products, available from the Admin product list.
- Added website logo upload and storefront metadata output, India-only INR/timezone display defaults, GST-inclusive product pricing, low-stock default 5, and the approved Pending order stock-reservation policy.
- Added real colour/size combination selection with per-variant availability to product previews and a colour × size combination generator to Admin product creation.
- Expanded the administration login and dashboard from administrator-only access to role-aware active staff access; staff-user management remains Administrator-only.
- Replaced the provisional generic cashier role with the approved Cashier 1 (Store 1) and Cashier 2 (Store 2) roles.
- Confirmed the administration UI on the latest stable Bootstrap release, version 5.3.9.
- Refactored the admin panel into reusable responsive header, sidebar, and content partials with active navigation and flash-message support.
- Reconciled all project documentation with the commercial proposal.
- Expanded delivery scope, exclusions, unresolved assumptions, milestones, team, commercial terms, and support commitments.
- Detailed functional requirements and architecture, database, security, testing, deployment, and status guidance for the agreed two-store system.
- Expanded project status into an ordered, checkable module roadmap with dependencies and definitions of done.

