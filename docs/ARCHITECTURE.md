# Architecture

## Overview

Gurniwaz Boutique is a modular Laravel 13 monolith backed by MySQL. The online storefront, administration area, and two store POS interfaces run in one application and share catalogue, customer, authorization, inventory, sales, and reporting services.

## Current Implementation Boundary

The local app has working staff authentication/permissions, Admin catalogue and customer management, website settings, inventory balances and adjustment history, a live Admin dashboard, and database-backed product previews. The storefront home page and `/shop` render published products; the home page shows eight latest products. Product detail pages display saved images, variants, prices, and preview availability. The staff-authenticated POS register finalizes store-scoped sales and stock movements, applies Admin-only discounts, and provides sale history and printable receipts. Cashier access is limited to the assigned store; `/pos/preview` remains a compatibility URL for `/pos/register`.

The storefront checkout creates basic Pending orders without online payments or stock reservation. POS records staff-confirmed cash, card, or UPI payments, but GST rate/HSN breakup, discount tax treatment, returns/refunds, receipt-printer acceptance, and formal reporting remain open. The conceptual boundaries below describe the approved target system; they do not mean every module is implemented.

A modular monolith keeps the 45-day, two-developer delivery practical while providing clear domain boundaries that can be extracted later if scale requires it. The first deployment needs one web application, MySQL, a queue worker, a scheduler, and persistent product-image storage.

## System Context

| Actor or system | Interaction |
|---|---|
| Admin | Manages both stores, users, settings, catalogue, inventory, sales, orders, and reports |
| Inventory Manager | Manages products, receiving, stock, labels, and inventory history across both stores |
| Store Cashier | Uses the POS and permitted post-sale workflows for the assigned store only |
| Customer or Guest | Browses the storefront and places online orders |
| Payment provider | Hosted/tokenized payment flow and signed callbacks after provider selection |
| Shipping provider | Rates, shipment creation, and tracking after provider selection |
| Mail provider | Queued transactional order notifications |
| Barcode/receipt hardware | Browser/OS printing and scanners that normally provide keyboard input |

The storefront may take visual inspiration from design.machine1, but no third-party code, content, branding, or proprietary design assets should be copied.

## Logical Layers

1. **Presentation:** Blade views, Bootstrap, jQuery, Form Requests, controllers, policies, and provider callback endpoints.
2. **Application:** Focused actions/services for receiving, adjustments, reservations, checkout, POS finalization, returns, refunds, imports, and reporting.
3. **Domain:** Products, variants, stores, inventory, movements, suppliers, purchases, sales, orders, payments, discounts, returns, and permissions.
4. **Infrastructure:** Eloquent, MySQL, cache, queues, mail, filesystem/object storage, exports, and payment/shipping adapters.

## Bounded Modules

- **Identity and access:** staff authentication, roles, permissions, cashier store assignment, and customer authentication.
- **Stores and settings:** exactly two store records, business settings, tax, shipping, payment, and notification configuration.
- **Catalogue:** categories, collections, products, variants, images, new arrivals, prices, SKU, and barcode identity.
- **Purchasing and receiving:** suppliers, purchase records, received quantities, initial import, and opening balances.
- **Inventory:** store/variant balances, reservations, low-stock thresholds, movements, damage, and optional transfers.
- **POS:** barcode lookup, store cart, sale finalization, payments, receipts, cashier totals, cancellations, returns, and refunds.
- **Commerce:** storefront, customer cart, checkout, order allocation, status history, payment, shipping, and emails.
- **Promotions:** fixed and percentage discounts, coupons, eligibility, limits, and authorization.
- **Reporting and audit:** operational reports, exports, inventory history, and privileged-action audit logs.

Modules may share the same database but must communicate through clear application services and stable model relationships rather than duplicating business rules in controllers.

## Request and Authorization Flow

1. Authenticate the staff member or customer where required.
2. Validate input with a Form Request or equivalent structured validator.
3. Authorize the action with a policy or gate.
4. Resolve the permitted store context; never accept an untrusted store identifier as authorization.
5. Execute the use case through an application action/service.
6. Commit inventory and financial writes in one database transaction.
7. Dispatch notifications or other retryable work only after commit.
8. Return an encoded Blade response or a consistent JSON response where an endpoint requires it.

## Store Isolation

- Admin and Inventory Manager may operate across both stores according to permissions.
- Each cashier has one assigned store and every cashier query must be scoped to it.
- Policies must reject cross-store record access even when a user guesses an identifier.
- Reports, exports, sale lookups, returns, and refunds must follow the same scope as their source records.
- Store context must be included in inventory movements and transaction audit records.

## Inventory Consistency

Use a single inventory application service for all stock mutations. Each mutation must:

1. Begin a database transaction.
2. Lock or atomically update the relevant store/variant inventory row.
3. Validate on-hand, reserved, and available quantities against the approved rule.
4. Write the sale/order/receiving/return source record and its immutable line snapshots.
5. Append one or more stock movements referencing the source.
6. Commit before emitting downstream events.

Available stock is `quantity_on_hand - quantity_reserved`. An approved online order starts as Pending and reserves stock; fulfilment deducts the reservation from on-hand stock, while cancellation releases it. Reservation allocation, expiry, split fulfilment, payment-failure handling, and return-to-store rules remain design decisions until approved.

## POS Finalization

POS finalization must recheck stock rather than relying on the UI cart. In one transaction it creates the sale, immutable sale items, payment records, inventory movements, and an audit entry. Receipt generation uses the committed snapshots. Authorized cancellations, returns, and refunds add reversing records and movements; they never delete the original sale.

## Online Checkout

Checkout validates the cart, customer/guest data, addresses, pricing, coupon, tax, shipping, and availability. The chosen fulfilment rule allocates a store and creates reservations. Payment adapters must verify signed callbacks and process them idempotently. Order state changes are appended to status history, and queued notifications run after commit.

## Initial Data Import

The Admin implementation provides an XLSX template, validation, and product-by-product review. Upload creates linked catalogue products in `PendingReview` with zero on-hand stock. Staff can approve each item separately, which changes it to Draft and records its opening quantities as audited stock movements in a transaction, or remove it while it is still pending. Draft and Published products cannot be deleted. New upload files are not retained after parsing; earlier staged files can be prepared for the new review flow or discarded. Downloadable error workbooks and batch-scoped stock reconciliation remain future controls. A failed approval must not leave partial stock or status changes.

## External Integrations

Payment, shipping, mail, media storage, and export implementations must sit behind interfaces or focused adapters. Credentials live outside source control. Provider callbacks require signature verification, idempotency keys, and replay protection. No raw payment-card data may enter the application.

## Background Work

Use queues for transactional email, large imports/exports, image processing, and retryable provider calls. Configure retry limits, backoff, timeouts, failure storage, and operational alerts. Use the scheduler for reservation expiry, low-stock notifications, maintenance, and recurring operational jobs.

## Deployment and Scaling

The initial topology is:

- Web application serving storefront, admin, POS, and callbacks
- MySQL database
- Queue worker and scheduler
- Persistent media storage
- Mail and approved payment/shipping services

Application nodes should remain stateless so additional instances can later sit behind a load balancer. Shared sessions/cache and object storage become necessary when scaling beyond one node.

## Architecture Decisions Still Open

- Product option model
- Online fulfilment and reservation policy
- Inter-store transfer workflow
- Payment, shipping, tax, return, and refund behavior
- Exact printing and scanner compatibility targets

Record approved decisions before implementing dependent modules; do not hide them as code defaults.

Variant-level barcode and inventory identity was approved on 2026-12-11. `product_variants` is the sellable identity boundary; individual physical units are not serialized.
