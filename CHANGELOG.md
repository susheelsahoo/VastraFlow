# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the project intends to follow [Semantic Versioning](https://semver.org/spec/v2.0.0.html) after its first release.

## [Unreleased]

### Fixed

- Fixed Admin primary and outline-primary maroon button hover, focus, and active contrast states (`#fff` text on `--admin-primary-dark`) across all administration pages.
- Fixed the storefront category carousel left/right arrow controls by querying the section container rather than only `[data-category-carousel]`.
- Updated storefront product preview, card, and hero image containers (`3:4` and `4:4.3` with `top center` positioning) so portrait garment images do not crop.
- Switched Admin pagination to Bootstrap 5 markup and added responsive, brand-aligned pagination controls.
- Restored the dark desktop admin sidebar background overridden by Bootstrap's responsive offcanvas styles.

### Added

- Added `GET /storefront/catalogue.json` (`StorefrontController::catalogueJson`) returning published products, galleries, variants, and category cards.
- Added dedicated storefront pages for `/collections` (`storefront.collections`) and `/stitched-unstitched` (`storefront.stitched-unstitched`) linked from **View All Collection** and **Explore Stitched & Unstitched**.
- Added **View** preview action and description summaries in the Admin catalogue table, product thumbnails in the Edit Product banner, and category product management inside Admin Categories (`View products` link and product list on Edit Category).
- Connected the POS preview to published Admin products and active variant inventory, showing store-scoped stock for cashiers, live SKU/barcode search, variant cards, and current catalogue pricing.
- Published Admin catalogue products dynamically on the storefront collection, with database-backed product cards, images, categories, variant swatches, MRP/selling prices, and public published-only product detail pages.
- Interactive, permission-aware Admin dashboard with live catalogue/customer metrics, two-store stock summaries, low-stock and movement filters, recent products and audit activity, quick actions, and clear module-readiness states.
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
- XLSX product import template download and Admin upload for grouped products, size/colour variants, SKUs/barcodes, and per-store opening stock, with complete-file validation, duplicate checks, atomic writes, Draft-by-default products, and importable sample rows on the Products sheet.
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

- Updated storefront home hero CTAs (**Shop New Arrivals** and **Explore Shop**) to link to `/shop`, moved **View all styles** centered below the arrivals grid, updated category filter tabs to a single-row layout, removed storefront **Sort by** dropdowns, and updated fallback/hero storefront imagery to use real product photos.
- New products now always start as Draft; catalogue users can manually review and publish products individually or apply Draft/Published status changes to selected products in bulk, with audited changes.
- Moved product uploads from the Catalogue listing into a dedicated Upload Products screen with a Catalogue submenu link, template download, and step-by-step workbook guidance.
- Removed the duplicate template download action from the upload panel and added a direct link to Draft products in the catalogue.
- Made the Products, Published, and Drafts catalogue summary cards open the corresponding catalogue filter.
- Added audited soft deletion for Draft products with stock/reservation safeguards; deleted products leave active catalogue/inventory views while stock movement history remains readable.
- Redesigned the Admin staff directory with account summaries, clearer role/store/access indicators, improved filters, responsive table styling, and a guided empty state.
- Updated the Admin catalogue so a product's name opens its storefront preview without a separate View button; reconciled implementation boundaries, approved decisions, and remaining work across the project documentation.
- Limited the storefront home page's latest arrivals section to eight published products and added a dedicated shop page for the full published catalogue.
- Redesigned the Admin category manager with image-led category cards, summary counts, responsive filtering, and a structured category editor; added category image uploads, replacement, removal, and dynamic home page category cards.
- Added an original/MRP price alongside selling price for products, including backfill, validation, Admin entry, and crossed-out pricing in product previews.
- Made variant Size and Colour fields more compact, reserving more width for SKU and barcode values.
- Replaced product-preview colour-name pills with accessible visual colour swatches and shade-aware palette mapping.
- Replaced product variant generator colour and size text inputs with multi-select dropdowns, including custom values and preselected values on edit; made the customer product preview directly accessible from the edit summary.
- Redesigned the Admin product editor with a clearer edit summary, grouped product details and variant setup, an image upload panel, existing gallery controls, and sticky save actions.
- Redesigned the Admin Catalogue landing page with section navigation, live product/publishing/variant totals, clearer product filters, image-led rows, variant summaries, available stock, price/status hierarchy, and improved empty states.
- Restyled Stock Movements as a readable inventory ledger with clearer quantity changes, before/after balances, movement type, store, reason, staff attribution, responsive filters, and SKU/barcode search.
- Redesigned the Admin inventory overview with clearer summary cards, identifier-aware search, stock-health filters, richer variant rows, responsive navigation, and improved empty states.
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

