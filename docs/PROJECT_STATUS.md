# Project Status

**Status:** The latest `master` commit (`43ea237`, “remove sku genration”) is deployed to the live server. Core administration, catalogue, customers, inventory, product imports, customer accounts, transactional POS sales, receipt printing, sale history, and cashier totals are implemented. Post-deployment smoke verification, hardware checks, client acceptance, POS tax breakup, online pricing/payments/shipping, and returns/refunds remain pending.

**Last updated:** 2026-12-20

**Delivery clock:** Start date and client milestone acceptance are not recorded; revalidate the 45-calendar-day estimate against remaining decisions and access requirements

## Summary

The local Laravel/MySQL application includes staff authentication and access control, an interactive Admin dashboard, category/collection/product management, size/colour variants with per-store inventory, unique variant-level SKUs/barcodes and printable labels, inventory corrections and movement history, customer administration/accounts, website settings, and staged XLSX imports with product approval and opening-stock reconciliation. The storefront home page and `/shop` use published catalogue data, and product detail and Admin preview pages show real products. The staff-authenticated POS supports exact barcode lookup, store-scoped sales, Admin-only discounts, printable 88 mm receipts, protected sale history, and cashier totals.

The storefront checkout saves basic Pending orders and item/customer/address snapshots. Staff can assign a fulfilment store, reserve stock, fulfil orders (deducting stock), and cancel orders (releasing reservations). Online payments and shipping are not integrated. POS prices are GST-inclusive; specific tax rates and HSN breakup are still unconfigured. POS payment methods represent staff-confirmed cash, card, or UPI receipts; card data is never stored. The successful GitHub Actions run for `43ea237` passed, and that commit is deployed to production. Post-deployment smoke verification is not recorded. Printer hardware acceptance, discount tax treatment, reservation expiry automation, returns/refunds, formal online/operational reports, release verification, and client acceptance remain open. Supplier purchasing and formal goods receipts are excluded from the current release.

## Implemented in the Repository

Implementation status here does not imply staging deployment or client acceptance.

- Commercial proposal covering scope, timeline, team, budget, exclusions, and support
- Proposal-aligned requirements, architecture, logical database design, security, testing, deployment, and project-status documentation
- Laravel 13.46 application scaffold with PHP 8.4-compatible dependencies
- MySQL environment defaults, Vite asset pipeline, PHPUnit, Laravel Pint, and Laravel Boost
- Composer/npm dependency installation and initial frontend build
- Baseline welcome-route smoke test
- Local MySQL connection and Laravel framework migrations for users, sessions, cache, and queues
- Ordered module implementation roadmap with dependencies and definitions of done
- Secure administrator login/logout, typed role foundation, admin middleware, and rate limiting
- Responsive Bootstrap administration shell plus an interactive, permission-aware dashboard with live catalogue, customer, two-store inventory, stock-alert, movement, and audit summaries
- Administrator authentication and access-control feature tests
- Staff login and password reset, four fixed roles, explicit permissions, disabled-account enforcement, and cashier store-assignment foundations
- Administrator staff-user management screens with audited access changes
- Administrator-only website settings with business/storefront identity, display defaults, two-store contact/receipt details, protected pending-provider placeholders, validation, audit history, and tests
- Admin category image uploads with home-page category cards, ordered category browsing, and an image-led category editor
- Storefront latest arrivals limited to eight published products plus a database-backed `/shop` page for the full published catalogue
- Dynamic Admin and customer product previews with saved product images, size/colour variants, original/MRP and selling prices
- Audited soft removal of imported Pending Review products only, with stock safeguards and retained variant and movement history; Draft and Published products are protected from deletion
- Transactional POS with exact barcode lookup, administrator store selection, cashier store scoping, atomic sale/payment/stock recording, duplicate-submit protection, and sale item snapshots
- Admin-only fixed and percentage POS discounts with server-side totals and immutable line discounts
- Searchable store-scoped sale history, sale details, 88 mm printable receipts using store receipt details, and date-filtered cashier totals
- Basic online order lifecycle: guest or account checkout, staff fulfilment-store assignment, atomic stock reservation, fulfilment, and cancellation/release; customer order history is available
- Product import review and batch-scoped reconciliation of approved opening-stock quantities against inventory movements
- Code 128 barcode labels in the selected 50 × 25 mm print layout; physical scanner/printer validation is still outstanding
- Latest `master` commit `43ea237` is deployed to the live server (reported 2026-12-20)

## In Progress / Not Yet Delivered

- Client confirmation of business rules and integration/hardware choices
- Client acceptance of the implemented Admin, storefront, and POS modules is not recorded
- POS GST rate/HSN breakup, discount tax treatment, physical 88 mm printer validation, and automated POS regression coverage
- Shared online pricing/coupons, payment/shipping/email integrations, returns/refunds, and formal transaction reports
- Online payment, shipping, and transactional email integrations; reservation expiry scheduling/automation
- Cancellation/return/refund workflows and their business rules
- Remaining business decisions, provider/hardware selection, post-deployment smoke verification, training, handover, and client acceptance

## Module Completion Roadmap

Complete modules in the order below unless a dependency explicitly allows parallel work. Update each checkbox when its work is verified, not merely started.

### Status Legend

- `[x]` Implemented in the application; automated verification and client acceptance are recorded separately
- `[ ]` Not completed
- **Blocked:** Cannot finish until a listed decision or external dependency is supplied
- **In progress:** Implementation has started but the module is not accepted

### Module 0 — Project Foundation

**Status:** Git remote and CI are in place; the latest GitHub Actions run passed and `43ea237` is deployed to production. Release smoke verification and acceptance remain pending.

- [x] Install Laravel 13 and lock Composer dependencies.
- [x] Configure the MySQL connection and application environment.
- [x] Run Laravel framework migrations for users, sessions, cache, and queues.
- [x] Install npm dependencies and build the initial Vite assets.
- [x] Configure PHPUnit, Laravel Pint, Laravel Boost, and project instructions.
- [x] Create requirements, architecture, database, security, testing, deployment, and status documentation.
- [x] Connect the Git repository to the configured `origin` remote and use the current `master` branch.
- [x] Configure GitHub Actions for Pint formatting, Laravel tests, the Vite build, and Composer/npm dependency audits on pushes and pull requests, with a weekly audit run.
- [x] Push the Composer lockfile and test fix, then complete a successful GitHub Actions run (passed for `43ea237`).

**Done when:** A new developer can install dependencies, connect MySQL, run migrations, build assets, execute tests, and follow the documented workflow.

### Module 1 — Requirements Decisions and UI/UX

**Status:** Partially approved; implementation-screen acceptance and dependent workflow decisions remain open

- [x] Approve variant-level barcode identity for every sellable size/colour combination (approved 2026-12-11).
- [x] Approve size/colour combinations with quantities tracked per store and stitched/unstitched product classification.
- [x] Keep size/colour as the only release-one product variant options; defer additional design options for maintainability.
- [x] Use one fulfilment store per online order, assigned by staff from a store with sufficient stock; do not split fulfilment.
- [x] Defer inter-store transfers from release one; revisit after the core inventory workflows are accepted.
- [ ] Select payment gateway, shipping provider, and transactional email provider.
- [x] Keep customer selling prices GST-inclusive.
- [ ] Confirm GST rates, HSN mapping, invoice breakup, and rounding with the business/accountant.
- [x] Use simple coupons: fixed or percentage discount, one coupon per order, no stacking, with optional minimum order, maximum discount, validity, and usage limits.
- [x] Allow return/refund requests within 7 calendar days of delivery (online) or purchase (in-store) when the item is unused and proof of purchase is available.
- [x] Allow cancellation requests within 7 calendar days of order placement while the order is not fulfilled/dispatched; after dispatch, use the return policy.
- [x] Assign return shipping costs to the customer.
- [x] Refund to the original payment source within 3 working days after an unfulfilled cancellation is accepted or a returned item is received and approved as unused.
- [ ] Define return/cancellation reasons, transaction permissions, and exception handling.
- [ ] Confirm barcode scanner and label/receipt printer models and receipt format; Code 128 and 50 × 25 mm barcode labels are selected.
- [ ] Approve the initial product/opening-stock import template and review source-data quality.
- [x] Confirm hosting, domain, production ownership, backups, and required credentials.
- [x] Produce and approve responsive wireframes for storefront, administration, and POS.
- [x] Record the approved release-one defaults in the requirements and project status documents.

**Done when:** All blocking decisions have written approval and the main screen flows are accepted.

### Module 2 — Core Domain Schema and Shared Conventions

**Status:** Catalogue, inventory, customer, import, POS sale/payment, online order/reservation, coupon, review, shipment, return, and refund schemas are present. Several transaction workflows (payments, shipments, returns/refunds) still need implementation.

**Depends on:** Module 1 decisions affecting variants, barcodes, transfers, and fulfilment

- [x] Define enums/statuses for implemented product, staff-role, stock-adjustment, and stock-movement workflows.
- [x] Define release-one statuses for purchases, reservations, sales, orders, payments, shipments, returns, and refunds; staged import statuses are implemented.
- [x] Defer transfer statuses with inter-store transfers from release one.
- [x] Create order and order-item tables for the current online order request flow.
- [x] Create staged product-import batch tables and link imported products to their batch.
- [x] Create migrations with keys/indexes for implemented staff, stores, catalogue, customers, settings, inventory, movements, coupons, and reviews.
- [x] Create POS sale/item, shared payment, shipment, return/item, and refund tables with status fields and transaction links.
- [x] Defer supplier purchasing and goods-receipt tables from the current release; use opening-stock imports and authorized inventory adjustments.
- [x] Create store/variant reservation tables and lifecycle constraints.
- [x] Defer row-level import error storage and downloadable reports; use validation feedback in the review screen.
- [x] Defer transfer tables; inter-store transfers are outside the simple release.
- [x] Defer report/export storage; generate reports from existing tables when those screens are implemented.
- [x] Create Eloquent models, relationships, casts, factories, and guarded/fillable attributes for implemented domains.
- [x] Seed the two protected stores, website settings, and development catalogue fixtures.
- [x] Generate unique order references for current online order requests.
- [x] Generate unique POS sale (`SAL`), return (`RET`), and refund (`RFD`) references; purchasing and receipts are excluded with the purchasing module.
- [x] Snapshot product name, variant, quantity, and price on online order items.
- [x] Define immutable transaction snapshots for POS sales, payments, returns, and refunds; enforce them in their transaction services as those workflows are built.
- [x] Verify fresh migrations and a safe rollback on an isolated SQLite database; verify the configured MySQL database has no pending migrations.

**Done when:** The approved logical design is represented by reversible migrations, models, factories, seeders, constraints, and schema tests.

### Module 3 — Staff Authentication, Roles, and Store Isolation

**Depends on:** Module 2

- [x] Implement administrator login/logout with session regeneration and rate limiting.
- [x] Add a typed role foundation and enforce administrator-only dashboard access.
- [x] Provide a secure interactive command for creating or promoting an administrator.
- [x] Implement staff login, logout, password reset, and account-status checks.
- [x] Create Admin, Inventory Manager, Cashier 1, and Cashier 2 roles.
- [x] Define permissions for catalogue, stock, discounts, refunds, returns, reports, users, and settings.
- [x] Assign each cashier account to exactly one store.
- [x] Implement policies/gates for every currently protected staff resource and action.
- [x] Derive cashier store scope from the authenticated user rather than request input.
- [x] Build staff-user administration and role/store assignment screens.
- [x] Audit login-sensitive and role/permission changes.
- [x] Add policy and feature tests for the currently implemented staff, catalogue, inventory, settings, customer, and POS routes.
- [ ] Extend cross-store authorization tests to future sales, orders, returns, refunds, and reports when those resources exist.

**Done when:** Staff can authenticate and every cashier request is restricted to the assigned store on the server.

The remaining cross-store endpoint matrix stays open for future sales, orders, returns/refunds, and report resources.

### Module 4 — Stores, Business Settings, and Administration Shell

**Depends on:** Modules 2–3

**Status:** Implemented; GST rate/breakup, fulfilment allocation, provider, label, and receipt-format decisions remain blocked.

- [x] Seed and protect exactly two physical store records.
- [x] Build the responsive administration layout, navigation, dashboard shell, and authorization-aware menus.
- [x] Manage business profile and store contact/receipt information.
- [x] Add settings for India/INR display, GST-inclusive product prices, low-stock default 5, and Pending → reserve → fulfil/cancel order stock behavior.
- [x] Add protected configuration placeholders for payment, shipping, mail, labels, and receipts.
- [x] Validate and audit sensitive setting changes.
- [x] Test Administrator access and Inventory Manager/Cashier restrictions.

**Done when:** Authorized staff can manage the two stores and approved business settings without exposing secrets.

### Module 5 — Catalogue, Categories, Collections, Products, and Variants

**Depends on:** Modules 1–4

**Status:** Core Admin catalogue and preview workflows are implemented; size and colour remain the only stock variants, with non-stock design details stored in the product description.

Size and colour combinations with per-store quantities were approved on 2026-12-06. Variant-level barcode identity was approved on 2026-12-11. For the simple release, use the product description for fabric, embroidery, fit, and other details that do not require separate stock.

- [x] Implement category management with ordering, active status, image upload, and home-page display.
- [x] Implement collection management, including new-arrival merchandising.
- [x] Implement product management with name, description, original/MRP and selling prices, stitched/unstitched classification, and publication state; manually created products start as Draft and imported products start as Pending Review.
- [x] Implement approved size/colour variant combinations with store-specific quantities.
- [x] Keep size and colour as the only stock options; use the product description for other design details.
- [x] Require and validate globally unique variant SKUs and barcodes.
- [x] Upload, validate, order, replace, and remove product images safely.
- [x] Implement catalogue search, filtering, pagination, and bulk Draft/Published status changes with audit records.
- [x] Add audited soft removal for imported Pending Review products only; block removal while stock is on hand or reserved and retain variant/inventory/movement history. Draft and Published products cannot be deleted.
- [x] Prevent category deletion through routes where it would invalidate existing catalogue references.
- [x] Add catalogue policies, validation, factories, seed data, and feature tests for current workflows.
- [x] Add feature coverage for category image upload/replacement/removal and storefront category/collection browsing.

**Current status:** Admin category, collection, product, pricing, image, variant, Pending Review import, approval, and safe pending-product removal workflows are implemented. The storefront uses published records and checkout saves validated order-item snapshots. Persistent carts, discounts/tax calculation, and online payment are not implemented.

**Done when:** Authorized staff can manage a complete sellable catalogue and historical references remain stable.

### Module 6 — Inventory, Movements, Adjustments, Alerts, and Transfers

**Depends on:** Modules 2–5 and approved transfer decision

- [x] Implement one inventory balance per store and sellable variant/item.
- [x] Centralize implemented stock mutations in an inventory action layer.
- [x] Track on-hand, reserved, and available quantities consistently.
- [x] Append movement records for opening stock, damage, and adjustments in implemented workflows.
- [x] Append movement records for POS sales, online reservations, releases, and fulfilment in implemented workflows.
- [ ] Append compensating movement records for returns when the return module is implemented.
- [x] Implement authorized stock adjustments with mandatory reason codes and notes.
- [x] Implement damaged-stock handling without deleting history.
- [x] Configure per-item/store reorder levels and low-stock indicators.
- [x] Build current-stock and movement-history screens with store/variant filters.
- [ ] If approved, implement requested, dispatched, received, rejected, and cancelled transfer states.
- [x] Use transactions and row locks for implemented opening-stock, adjustment, damage, and threshold workflows.
- [ ] Test concurrent mutations, compensating movements, authorization, and store isolation.

**Current status:** Current-stock visibility, low-stock indicators, corrections, damaged-stock handling, thresholds, and immutable movement history are implemented. POS sales and online reservation/fulfilment/cancellation movements are also implemented. Supplier receiving and inter-store transfers are excluded or deferred; broad concurrency and compensating-movement coverage remains open.

**Done when:** Every stock change is atomic, store-specific, explainable, and reproducible from its movement history.

### Module 7 — Initial Product and Opening-Stock Import

**Depends on:** Modules 5 and 6 plus approved import template

**Status:** XLSX upload validates the workbook and creates linked Pending Review products with zero on-hand stock. Staff can approve each product separately to move it to Draft and record audited opening stock, or remove it before approval. Batch discard removes only remaining Pending Review products and keeps approved Draft products. Batch-scoped reconciliation of approved quantities against inventory movements is implemented. Detailed row-error downloads are excluded from the simple release.

- [x] Publish an XLSX template with required and optional columns, instructions, and example rows.
- [x] Validate file type/size, sheet, headers, row values, product grouping, variants, SKU, barcode, stores, and quantities before writes.
- [x] Validate the complete workbook before creating Pending Review products; create the batch and product rows atomically with zero on-hand quantities.
- [x] Detect duplicate identifiers and size/colour combinations within the file and conflicts against existing records.
- [x] Create imported products as Pending Review and hold their opening quantities in the batch preview.
- [x] Approve products individually into Draft and write each store's opening quantities through the audited stock movement action.
- [x] Defer downloadable row-level validation error reports; show validation feedback during import review.
- [x] Persist import batches, link product records, and audit upload, approval, removal, and discard actions.
- [x] Provide a redesigned review screen with per-product details, approval progress, and Store 1 and Store 2 opening quantities.
- [x] Link opening-stock movements to their import batch for batch-scoped audit and reconciliation.
- [x] Reject existing slugs, SKUs, and barcodes before product records are created.
- [x] Reconcile imported product/variant records and approved opening-stock totals per store against batch-linked movements.
- [x] Cover pending review, individual/partial approval to Draft, opening stock, audit records, safe removal/discard, and legacy batch preparation in feature tests.
- [x] Test catalogue permission denial and prevent Draft/Published product deletion.
- [x] Test malformed workbook rejection and rollback after a simulated partial import failure.

**Done when:** The agreed initial data can be reviewed product by product, approved atomically with opening stock, audited, reconciled, and safely rejected when invalid. Pending Review approval/removal and import validation are implemented; detailed error workbooks are out of scope for the simple release.

### Module 8 — Barcode Generation, Labels, and Hardware Validation

**Depends on:** Modules 1, 5, and 6

- [x] Implement the approved variant-level barcode model.
- [x] Enforce SKU and barcode uniqueness in validation and the database.
- [x] Generate a unique SKU and internal barcode identifier automatically when adding Admin product variants.
- [x] Select Code 128 symbology and generate/print labels in the approved 50 × 25 mm format.
- [x] Support barcode/SKU search and manual entry in catalogue administration.
- [x] Add SKU/barcode search to the authenticated POS register.
- [x] Support barcode lookup and sale finalization in the transactional POS.
- [x] Design the 50 × 25 mm browser-print label template.
- [x] Support single and per-product multi-variant label printing with adjustable copies.
- [x] Include product, size/colour, SKU, barcode, and GST-inclusive price on labels.
- [ ] Test scan input from the selected USB/Bluetooth scanners.
- [ ] Test print alignment, scaling, and readability on the selected label printer.

**Done when:** Labels print accurately and every supported scanner resolves the correct sellable item.

### Module 9 — Customer Accounts and Address Management

**Depends on:** Module 2

- [x] Implement customer registration, login, logout, password reset, and account status.
- [x] Support guest customer identity during checkout.
- [x] Implement administrator-managed customer profiles and validated billing/shipping addresses.
- [x] Implement customer self-service profile and address management.
- [x] Build authorized staff customer search and detail views.
- [x] Restrict customer access to their own profile, addresses, and orders.
- [x] Define data retention/anonymization behavior without breaking transaction history.
- [x] Exclude raw customer PII from customer-management audit payloads and keep customer exports unavailable.
- [x] Test admin authorization, address ownership, mass assignment, and data escaping.
- [x] Test customer account security and self-service ownership after customer authentication is implemented.

**Current status:** Module 9 is implemented with a dedicated `customer` authentication guard, registration (including upgrading existing active guest records by email), rate-limited login, logout, customer-scoped password resets, guest vs authenticated checkout customer linkage, self-service profile/address CRUD (capped at 10 addresses), customer order history & isolated order detail views, privacy-safe auditing without PII, and both self-service and administrator-triggered anonymization that preserves orders, sales, and audit history. Customer exports remain intentionally unavailable.

**Done when:** Registered and guest customers can be represented securely without exposing another customer's data.

### Module 10 — Discounts, Coupons, and Pricing

**Depends on:** Modules 1, 4, and 5

- [x] Implement Admin-only fixed-amount and percentage manual discounts for POS sales.
- [ ] Apply approved online coupon rules in shared checkout pricing.
- [ ] Implement coupon codes with validity dates, limits, eligibility, and approved stacking behavior.
- [ ] Implement approved tax rules and rounding policy.
- [ ] Centralize server-side pricing calculations for POS and online checkout.
- [x] Enforce the approved Admin-only POS discount permission; cashier discounts are blocked.
- [x] Store immutable POS price, discount, and total snapshots on sale lines.
- [x] Audit POS discount type, entered value, total, and actor.
- [ ] Test boundary values, rounding, expired/exhausted coupons, stacking, and tampered client totals.

**Done when:** POS and online channels calculate the same approved totals entirely on the server.

### Module 11 — Store-Specific POS and Receipts

**Depends on:** Modules 3, 5, 6, 8, and 10

- [x] Build the responsive POS screen for barcode scan, manual barcode entry, and product search.
- [x] Restrict items and availability to the cashier's assigned store.
- [x] Add/remove quantities and revalidate availability during finalization.
- [x] Apply server-calculated Admin-only fixed and percentage discounts.
- [ ] Apply the accountant-approved GST rate, HSN breakup, and rounding policy; selling prices remain GST-inclusive.
- [x] Record staff-confirmed cash, card, or UPI payment amounts without raw card data.
- [x] Atomically create sale, immutable sale items, payment records, stock movements, and audit records.
- [x] Generate unique sale numbers.
- [x] Build printable 88 mm receipts using configured store details, sale snapshots, and payment records; physical printer alignment remains to be accepted.
- [x] Build store-scoped sale search, detail, receipt reprint, and date-filtered cashier totals.
- [x] Prevent double submission and duplicate sale finalization.
- [ ] Test insufficient stock, payment mismatch, rollback, cross-store access, receipt totals, and concurrent final-unit sales.

**Current status:** The live POS supports barcode lookup, basket editing, store-scoped availability, transactional sale finalization, Admin-only discounts, recent sales search, sale details, 88 mm receipt reprints, and cashier totals. Prices are GST-inclusive, but a GST amount/rate/HSN breakup cannot be recorded until the accountant-approved tax rules are supplied. Automated regression coverage, hardware acceptance, returns/refunds, and operational release acceptance remain open.

**Done when:** Each cashier can complete and receipt a sale only against the assigned store with consistent stock and totals; GST breakup and physical printer acceptance are confirmed.

### Module 12 — Responsive Online Storefront

**Depends on:** Modules 4–5 and inventory availability from Module 6

**Status:** Database-backed storefront browsing, customer accounts, basic checkout/order persistence, and staff-managed order reservation/fulfilment are implemented. Payment and shipping integrations remain pending.

- [x] Build the original branded responsive storefront layout and metadata.
- [x] Implement the home page, navigation, active category cards/images, category carousel, and latest arrivals (eight newest published products).
- [x] Implement the database-backed `/shop` page with category filtering and sorting for the published catalogue.
- [x] Implement product detail and Admin preview pages with images, variants, selling/MRP prices, and preview availability.
- [ ] Ensure unpublished/inactive products and variants cannot be purchased.
- [x] Add empty and unavailable-variant presentation states in previews.
- [x] Add website metadata and brand identity to storefront pages.
- [ ] Add remaining technical SEO and canonical URL behavior.
- [ ] Add automated coverage for the full shop page, category image cards, and eight-item home-page limit.

**Current status:** Browsing uses published catalogue records and stored images. Checkout saves Pending orders with snapshots; customer accounts/order history and staff order management are implemented. Reservations, fulfilment, and cancellation are available through staff order management. Payment processing, shipping, expiry automation, and returns/refunds are pending.

**Done when:** Customers can browse and select available products on approved mobile, tablet, and desktop layouts.

### Module 13 — Cart and Checkout

**Depends on:** Modules 6, 9, 10, and 12

**Status:** Guest/account checkout creates basic Pending orders and snapshots; persistent carts, full shared pricing, payment, shipping, and expiry policies remain pending

- [ ] Implement guest and authenticated carts with variant quantities.
- [ ] Merge or preserve carts safely through customer login as approved.
- [ ] Revalidate publication, pricing, coupon, tax, shipping, and stock at checkout.
- [ ] Capture validated customer contact, billing address, and shipping address.
- [x] Allow staff to assign one fulfilment store to the order before reserving stock.
- [ ] Calculate server-authoritative totals and display a final review.
- [ ] Prevent duplicate checkout submission.
- [ ] Expire abandoned carts according to the approved policy.
- [x] Save basic Pending orders and item snapshots using server-validated published products and database prices.
- [ ] Test guest/account carts, invalid quantities, price changes, coupon failure, address validation, and concurrent stock loss.

**Done when:** A valid guest or registered customer can produce a verified checkout ready for order/payment creation.

### Module 14 — Online Orders, Allocations, and Reservations

**Depends on:** Modules 6 and 13 plus approved fulfilment policy

- [ ] Define and enforce order and allocation status transitions.
- [x] Create unique order numbers and order-item, customer-contact, and delivery-address snapshots.
- [x] Assign one fulfilment store to an order before reserving its lines; split allocation is not used.
- [x] Create reservations atomically and reject unavailable quantities.
- [x] Fulfil, cancel, and release reservations; expiry fields are present, with expiry policy and automation still pending.
- [ ] Record append-only order status history with actor and timestamps.
- [x] Build a basic staff order list and status-management screen.
- [x] Build staff order management and customer order history/details.
- [ ] Schedule reservation expiry and monitor failed expiry jobs.
- [ ] Test state transitions, allocation, expiry, cancellation, overselling, replay, authorization, and customer ownership.

**Done when:** Orders have traceable store allocation and cannot oversell POS-shared inventory.

### Module 15 — Payments, Shipping, and Transactional Notifications

**Depends on:** Modules 1 and 14

- [ ] Implement the selected payment provider through a focused adapter.
- [ ] Use hosted/tokenized payment flow and store only safe provider references.
- [ ] Verify callback signature, timestamp, amount, currency, event ID, and expected order.
- [ ] Make callbacks idempotent and replay-safe.
- [ ] Handle pending, successful, failed, cancelled, and refunded payment states.
- [ ] Implement selected shipping rates, shipment creation, labels/tracking, and status synchronization as approved.
- [ ] Queue order confirmation and status-update emails.
- [ ] Configure retries, timeouts, backoff, failed jobs, and operational alerts.
- [ ] Test provider sandbox flows, bad signatures, duplicate callbacks, wrong totals, timeouts, retries, and mail content.

**Done when:** Approved payment, shipping, and email flows work reliably in staging without storing prohibited data.

### Module 16 — Cancellations, Returns, and Refunds

**Depends on:** Modules 1, 6, 11, 14, and 15

- [x] Define the initial return/refund request window: 7 calendar days from delivery online or purchase in-store; item must be unused and proof of purchase is required.
- [x] Make the customer responsible for return shipping and refund to the original payment source within 3 working days after cancellation approval or return inspection approval.
- [x] Limit cancellation requests to 7 calendar days after order placement and before fulfillment/dispatch; use the return workflow after dispatch.
- [ ] Define eligible transaction states, return quantities, reasons, and permissions.
- [ ] Support approved POS and online cancellation workflows.
- [ ] Support full and partial returns linked to original immutable items.
- [ ] Inspect and classify returned stock as sellable, damaged, or non-restockable.
- [ ] Create compensating inventory movements rather than rewriting history.
- [ ] Create full/partial refunds with provider or manual references as appropriate.
- [ ] Prevent cumulative returned/refunded quantity or amount from exceeding the source.
- [ ] Audit requester, approver, store, reason, amounts, and before/after state.
- [ ] Test duplicate requests, partial cases, cross-store access, failed provider refund, rollback, and stock restoration.

**Done when:** Approved post-sale actions preserve financial and inventory history and cannot over-refund or over-return.

### Module 17 — Reports, Exports, Dashboards, and Audit Log

**Depends on:** Transaction modules 6–16

**Status:** Admin dashboard summaries and audit activity are implemented; transaction reports and exports remain pending

- [ ] Implement sales reports by date, product, store, cashier, and channel.
- [ ] Implement current-stock and low-stock reports by store.
- [ ] Implement stock-movement and adjustment reports; add transfer reporting only if transfers are approved.
- [ ] Implement order, payment, return, refund, and daily cashier-total reports.
- [x] Build an interactive Admin dashboard with current catalogue, customer, store inventory, low-stock, movement, and audit summaries.
- [ ] Build operational dashboard summaries from future transactional modules and validate cashier-store scoping for those reports.
- [ ] Add validated filters, sorting, pagination, and export limits.
- [ ] Prevent spreadsheet-formula injection in CSV/Excel-compatible exports.
- [ ] Implement searchable protected audit-log views.
- [ ] Reconcile report totals against known transaction fixtures.
- [ ] Test permissions, store scope, filter injection, large datasets, and exports.

**Done when:** Authorized users can reproduce trusted operational totals while cashiers remain store-scoped.

### Module 18 — Security, Performance, and Operational Hardening

**Depends on:** All implemented modules; apply continuously

**Status:** Security controls are present in implemented modules; full production hardening and review remain pending

- [ ] Review every route for authentication, authorization, validation, rate limiting, and store scope.
- [ ] Review mass assignment, output escaping, uploads, import files, and dynamic query inputs.
- [ ] Configure production cookies, HTTPS, trusted proxies, CSP/security headers, CORS, and debug settings.
- [ ] Verify secrets and sensitive data are absent from source control and logs.
- [ ] Add indexes based on actual queries and remove N+1 behavior.
- [ ] Profile catalogue, POS, checkout, inventory, and report queries with representative data.
- [ ] Configure queue monitoring, scheduler monitoring, failed-job handling, logs, and alerts.
- [ ] Run the configured Composer/npm audits and complete secret scans.
- [ ] Review backup encryption, retention, access, restoration, and incident response.
- [ ] Complete the security checklist in `docs/SECURITY.md`.

**Done when:** Security review findings are resolved or explicitly accepted and critical workflows meet agreed performance expectations.

### Module 19 — Automated Testing, UAT, and Hardware Acceptance

**Depends on:** Tests are written with every module; final acceptance follows Modules 1–18

**Status:** CI passed for `43ea237`; future workflow tests, post-deployment smoke verification, UAT, and hardware acceptance remain pending

- [ ] Replace the placeholder unit test with business-value tests.
- [ ] Add feature tests for every request behavior, validation path, and write side effect.
- [ ] Add policy tests for the complete role/store permission matrix.
- [ ] Add calculation/state tests for pricing, inventory, orders, returns, and refunds.
- [ ] Add MySQL concurrency tests for final-unit POS/online sales and reservations.
- [ ] Prevent stray network calls and fake exact provider endpoints.
- [x] Complete a successful CI run covering tests, formatting, asset build, and dependency audits (passed for `43ea237`).
- [ ] Add migration checks and secret scans to release verification.
- [ ] Execute the manual acceptance checklist in `docs/TESTING.md`.
- [ ] Test the exact scanners, label printers, and receipt printers.
- [ ] Record client UAT findings, fixes, retests, and milestone approval.

**Done when:** Automated release gates pass and the client accepts every in-scope workflow on staging and approved hardware.

### Module 20 — Deployment, Training, Handover, and Support Start

**Depends on:** Modules 1–19 and production access

**Status:** Production deployment of `43ea237` is reported complete (2026-12-20); post-deployment smoke verification, client acceptance, training, and handover are not recorded.

- [ ] Provision staging and production with separate secrets and least-privilege credentials.
- [ ] Configure web server, HTTPS, database, storage, queue workers, scheduler, mail, payment, shipping, logs, and monitoring.
- [ ] Validate backups, restoration, migration procedure, rollback, and disaster-recovery ownership.
- [x] Deploy commit `43ea237` to the live server (reported 2026-12-20).
- [ ] Record and complete post-deployment smoke tests.
- [ ] Reconcile initial import and stock totals before launch.
- [ ] Train Admin, Inventory Manager, Cashier 1, and Cashier 2 on approved workflows.
- [ ] Deliver source, build/deployment instructions, operational runbooks, known limitations, and access ownership.
- [ ] Obtain final delivery and launch acceptance.
- [ ] Record the delivery date that starts the 60-day support period.
- [ ] Record the one-year technical-guidance period and support-contact workflow.

**Done when:** Production is accepted, ownership is transferred safely, staff training is complete, and support dates are recorded.

## Module Definition of Done

Every module must satisfy all applicable items before being marked complete:

- [ ] Requirements and unresolved decisions are approved.
- [ ] Migrations, models, relationships, factories, and seeders are complete where applicable.
- [ ] Business logic is placed in focused actions/services and uses transactions where required.
- [ ] Form Request validation and policy/gate authorization cover every write and sensitive read.
- [ ] Store isolation is enforced and tested where store data is involved.
- [ ] Responsive UI includes success, empty, loading, validation, permission, and failure states.
- [ ] Feature/unit tests cover success, failure, authorization, validation, concurrency, and side effects as applicable.
- [ ] Formatting, relevant tests, dependency/build checks, and migration checks pass.
- [ ] Security, audit, performance, logging, and operational behavior are reviewed.
- [ ] Documentation and `CHANGELOG.md` are updated.
- [ ] The module is demonstrated and accepted for its milestone.

## Blocking Decisions

| Decision                                                   | Required before                                                                              |
| ---------------------------------------------------------- | -------------------------------------------------------------------------------------------- |
| Online fulfilment store and possible split allocation      | Reservations, checkout, orders, returns                                                      |
| Whether inter-store transfers are in release one           | Transfer tables, permissions, workflow                                                       |
| Payment gateway and shipping provider                      | Checkout integration and deployment                                                          |
| Tax, discount, cancellation, return, and refund rules      | Calculation and post-sale implementation                                                     |
| Barcode scanner, label printer, and receipt printer models | Hardware compatibility and acceptance testing; barcode symbology and label size are selected |
| Initial product/opening-stock data quality and review      | Final import reconciliation and launch sign-off                                              |
| Hosting, domain, email, and operational ownership          | Staging/production deployment                                                                |

## 45-Day Delivery Plan

The schedule assumes timely consolidated feedback and on-time delivery of product content, images, data, hardware details, and integration accounts.

| Milestone          | Planned work                                                                                 | Deliverable                                      | Status                                                                                                                                                       |
| ------------------ | -------------------------------------------------------------------------------------------- | ------------------------------------------------ | ------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| Week 1, Days 1–7   | Confirm roles, variants, stock rules, barcode approach, fulfilment, and UI/UX                | Approved requirements and initial screen designs | Partially implemented decisions; remaining approvals and acceptance unrecorded                                                                               |
| Week 2, Days 8–14  | Laravel/MySQL foundation, login, permissions, stores, categories, and initial catalogue      | Working foundation and product setup             | Implemented; CI passed for current release; client acceptance pending                                                                                         |
| Week 3, Days 15–21 | Two-store inventory, adjustments, SKU, and barcode generation                                | Inventory and barcode demonstration              | Inventory balances, adjustments, movement history, and unique variant identifiers implemented; barcode labels and hardware review pending                    |
| Week 4, Days 22–28 | Labels, movement history, low-stock alerts, and stock adjustments                            | Inventory milestone review                       | Movement/low-stock screens implemented; supplier purchasing/receiving excluded; labels and hardware review pending                                           |
| Week 5, Days 29–35 | Store-specific POS, scanning, discounts, receipts, permissions, and approved returns/refunds | POS demonstration for both stores                | Transactional, store-scoped POS sales, Admin-only discounts, printable 88 mm receipts, and searchable sale history implemented; GST breakup, hardware checks, reports, and returns/refunds remain pending |
| Week 6, Days 36–42 | Responsive storefront, cart, checkout, orders, and shared-inventory rules                    | Online ordering/shared inventory demonstration   | Database-backed browsing, customer checkout/accounts, order snapshots, staff assignment, reservation, fulfilment, and cancellation implemented; payment/shipping and expiry automation remain pending |
| Week 7, Days 43–45 | Final fixes, client review, staff guidance, deployment, and handover                         | Final delivery and launch                        | Not started; start date and acceptance not recorded                                                                                                          |

Each milestone requires a client demonstration and prompt consolidated feedback.

## Team

| Role               | Responsibility                                                                                              |
| ------------------ | ----------------------------------------------------------------------------------------------------------- |
| Backend Developer  | Laravel, MySQL, identity/access, inventory, barcode, orders, store permissions, reporting, and integrations |
| Frontend Developer | Storefront, administration, POS interface, Bootstrap/jQuery implementation, and responsive behavior         |

Total planned team size: two.

## Commercial Baseline

| Payment milestone          |      Amount | Status                     |
| -------------------------- | ----------: | -------------------------- |
| Advance before work begins |     ₹20,000 | Not recorded in repository |
| At 50% completion          |     ₹25,000 | Not due                    |
| Final delivery             |     ₹20,000 | Not due                    |
| **Total**                  | **₹65,000** | Excludes GST               |

If a GST invoice is required, applicable GST is added. Payment state must be confirmed through the appropriate commercial channel rather than inferred from repository activity.

## Included Delivery Commitments

- Exactly two stores, separate inventory/sales, and store-specific cashier access
- Responsive mobile, tablet, and desktop application
- Standard USB/Bluetooth barcode-scanner support
- One agreed initial product and opening-stock import
- Testing, client feedback, deployment assistance, basic training, and handover
- 60 days of agreed-scope bug-fix/change support after delivery
- One year of technical guidance on application use

## Explicit Exclusions

- More than two stores, franchise/multi-company support, and advanced warehousing
- Hardware, hosting, domains, email, subscriptions, and provider transaction fees
- Native mobile applications and offline POS
- Marketplace, accounting/ERP, and automated GST filing integrations
- Product photography, copywriting, SEO campaigns, and ongoing product entry
- New features outside the approved proposal

## Next Milestone

1. Review and accept the implemented Admin catalogue, customer, inventory, settings, dashboard, storefront, transactional POS, receipts, and basic online order/reservation workflows.
2. Confirm GST/HSN breakup and discount tax treatment, payment/shipping/email providers, return/refund rules, and physical scanner/label/receipt hardware compatibility.
3. Approve and prepare the initial product/opening-stock data, then reconcile the reviewed import against physical stock.
4. Record post-deployment smoke-test results and complete remaining automated/manual release verification.
5. Implement the remaining online pricing, payment/shipping/email, reservation expiry, and return/refund workflows in dependency order; complete POS test coverage. Supplier purchasing/receiving remains excluded from the current release.
6. Confirm production ownership and backups, provider credentials, client UAT, training, and handover.

## Risks

- Delayed decisions, content, data, credentials, or consolidated feedback can move the 45-day schedule.
- Variant/barcode changes after schema implementation can require significant rework.
- Undefined fulfilment/reservation rules can cause overselling or inconsistent returns.
- Concurrent online and in-store sales require transactional locking and deliberate testing.
- Hardware output depends on exact scanner/printer models and browser/OS behavior.
- Payment, shipping, hosting, email, and production access depend on client-selected third parties.
- Poor initial data quality can delay import and stock reconciliation.
- The scope and budget do not include additional stores or excluded integrations.
