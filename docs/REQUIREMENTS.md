# Requirements

## Purpose

Build Gurniwaz Boutique, a responsive Laravel and MySQL system for CMR Clothing to manage ladies' clothing inventory and sales across exactly two physical stores and one online storefront.

The system must provide a common catalogue and shared inventory model while preserving store-specific stock, cashier access, sales, returns, and reporting. The storefront may use [design.machine1](https://designmachine.in/) as a visual reference for collections, new arrivals, category browsing, product pages, and the cart, but must use original branding, content, design, and code.

## Approved Decisions and Current Implementation Boundary

- Size and colour form each sellable variant, with separate inventory quantities for each of the two stores.
- Each sellable variant has a globally unique barcode and SKU. The SKU identifies the product, size, and colour; the Admin generates it when left blank. For example, an Emerald Embroidered Suit in S, M, and L has three variants (`GNB-EMSUIT-S-EM`, `GNB-EMSUIT-M-EM`, and `GNB-EMSUIT-L-EM`), each with its own barcode; units of the same variant share that barcode. The Admin generates a unique internal barcode identifier when left blank. Code 128 and a 50 × 25 mm browser-print label are selected; final printer alignment awaits hardware acceptance.
- Customer-facing prices include GST. The applicable GST percentage, HSN mapping, invoice breakup, and rounding rules remain unset pending confirmation.
- Storefront currency is INR, display timezone is India, and the default low-stock threshold is 5.
- New online orders start as Pending and use one staff-assigned fulfilment store with enough stock; split fulfilment and inter-store transfers are deferred from release one. Orders reserve stock when placed, deduct the reservation on fulfilment, and release it on cancellation. Reservation expiry and payment-failure behavior remain unresolved.
- Release-one product variants use size and colour only. Additional design options are deferred until the core catalogue workflows are accepted.
- The local app provides database-backed storefront browsing. The checkout creates a basic Pending order and item snapshots from published products, but payment processing, stock reservation/deduction, shipping, and customer order history are not implemented yet.
- Admin product, category, collection, inventory, customer-management, settings, dashboard, product-preview, and POS screens are implemented locally. POS finalizes store-scoped sales and stock movements, supports Admin-only discounts, sale history, cashier totals, and printable 88 mm receipts. GST is included in the selling price, but rate/HSN breakup and rounding rules are pending confirmation.
- Admin provides an XLSX import template and product/variant/opening-stock upload. Each row represents a variant; products are grouped by a repeated Product Code, category/collection names must match existing records, and Store 1 and Store 2 quantities are whole numbers. Upload validates the workbook and creates linked products in Pending Review with zero on-hand stock. Staff approve products individually; approval moves each product to Draft and records its listed opening quantities as audited stock movements atomically. Pending Review products can be removed after a mistake, while Draft and Published products cannot be deleted. Downloadable row-error workbooks and batch-scoped stock reconciliation remain pending.
- Catalogue managers can remove imported Pending Review products only when every store has zero on-hand and reserved stock. Removal is soft and audited, preserving variant and inventory history; Draft and Published products cannot be deleted.

Project Status records implementation progress, verification, and delivery acceptance separately from these target requirements.

## Confirmed Users and Access

| Actor | Required access |
|---|---|
| Admin | Full access to both stores, users, settings, catalogue, inventory, sales, online orders, and reports |
| Inventory Manager | Product and stock management for both stores |
| Cashier 1 (Store 1) | POS, sales, and explicitly permitted cancellations, returns, and refunds for Store 1 only |
| Cashier 2 (Store 2) | POS, sales, and explicitly permitted cancellations, returns, and refunds for Store 2 only |
| Registered Customer | Storefront, profile, addresses, checkout, order history, and order status |
| Guest Customer | Storefront, cart, and guest checkout without an account |

Every cashier account must be assigned to one store. Cashiers must not view or mutate the other store's inventory, sales, returns, cashier totals, or reports.

## Functional Requirements

### Catalogue and Product Management

- Create, update, publish, unpublish, search, and manage clothing products. Manually created products start as Draft; imported products start as Pending Review and require individual approval to move to Draft. Products require an explicit staff action after review before publication; authorized staff can also apply Draft/Published status changes in bulk.
- Organize products by category and collection, including new-arrival merchandising.
- Store product names, descriptions, prices, images, and stitched or unstitched classification.
- Support sellable variants such as size, colour, and design after the permitted option structure is approved.
- Display responsive product lists and detail pages with relevant photos, options, availability, and pricing.
- Keep product and variant identity stable so transaction history remains valid after catalogue changes.

### Inventory

- Maintain stock separately for Store 1 and Store 2.
- Track available, reserved, sold, returned, and damaged stock states or derive them from auditable movements.
- Record opening balances through the approved import and authorized stock adjustments with reasons, sales, reservations, releases, cancellations, returns, and damage.
- Provide current stock, low-stock thresholds and alerts, and movement history by store and variant.
- Supplier purchasing and formal goods receipts are excluded from the current release. Revisit them only through an approved scope change.
- Import the initial catalogue and opening stock once using an agreed, validated template.
- Reject invalid or duplicate import rows and provide a usable error report without partially corrupting inventory.
- Support inter-store transfers only if the client approves them for the first release.

### SKU, Barcode, and Labels

- Use variant-level barcode identity, approved on 2026-12-11: every sellable size/colour variant has one globally unique SKU and barcode shared by all physical units of that variant.
- Example: Emerald/S, Emerald/M, and Emerald/L are separate sellable variants. Each gets a different barcode, while all identical Emerald/M units use the same barcode. Fabric and embroidery remain product details unless separately stocked.
- Enforce SKU and barcode uniqueness at both application and database levels.
- Use Code 128 for the internal alphanumeric variant barcodes and browser-print labels sized 50 × 25 mm. Labels show product name, size/colour, barcode, SKU, and GST-inclusive selling price; final printer alignment remains subject to hardware acceptance.
- Find a sellable item by scanning or manually entering its barcode.
- Support standard USB or Bluetooth scanners that behave as keyboard input; hardware procurement and specialized drivers are excluded.

### Point of Sale

- Provide a responsive POS interface for each store.
- Add items by barcode scan, barcode entry, or permitted product search.
- Use only the cashier's assigned store inventory.
- Validate availability when items are added and again when a sale is finalized.
- Calculate line totals, order totals, approved taxes, and authorized percentage or fixed discounts.
- Record payment method and payment details without storing prohibited card data.
- Commit the sale, payment, and stock movements atomically.
- Generate a printable receipt and preserve immutable item, price, tax, and discount snapshots.
- Support approved cancellation, return, and refund workflows with permissions and audit history.
- Show daily sales and cashier totals scoped to the correct store.

### Online Store and Orders

- Provide a mobile-friendly home page, catalogue, search, category and collection browsing, new arrivals, product details, and cart.
- Show category cover images on home-page category cards; display four cards at a time on desktop with controls to browse additional active categories.
- Limit home-page latest arrivals to eight published products and link to a shop page containing the full published catalogue.
- Support registered-customer and guest checkout.
- Capture validated billing, shipping, and customer contact information appropriate to the chosen providers.
- Calculate approved prices, coupons, discounts, taxes, shipping, and totals.
- Reserve stock according to the approved fulfilment policy and prevent confirmed orders from overselling inventory.
- Confirm orders, send transactional updates, expose registered-customer order history, and manage order statuses.
- Release or restore inventory when an order expires, is cancelled, returned, or refunded according to the approved policy.
- Retain immutable order-item and pricing snapshots.
- Accept cancellation requests within 7 calendar days of order placement while the order is not fulfilled or dispatched; after dispatch, use the return workflow.
- Accept return/refund requests within 7 calendar days of delivery for online orders or purchase for in-store sales when the item is unused and proof of purchase is available. The customer pays return shipping. Refund to the original payment source within 3 working days after an unfulfilled cancellation is accepted or after a returned item is received and approved as unused.

### Transaction Status Defaults

- Orders: `pending` → `processing` → `fulfilled`; pending or processing orders may be cancelled.
- Payments: `pending`, `paid`, `failed`, or `refunded`.
- Shipments: `pending` → `shipped` → `delivered`.
- Returns: `requested` → `approved` or `rejected`; approved returns proceed to `received` → `inspected`.
- Refunds: `pending` → `processed` or `failed`.
- Reservations: `active` → `fulfilled`, `released`, or `expired`.
- Purchases: `draft` → `ordered` → `partially_received` → `received`, with cancellation before completion.
- POS sales: `completed` or `voided`; returns and refunds use their own linked records and statuses.
- Transfers are deferred from release one; define transfer statuses if that feature is later approved.

### Shared Inventory Rules

- Every in-store stock mutation must use the store attached to the sale and authenticated cashier.
- Every online order allocation must identify its fulfilment store or approved split allocation.
- Availability checks and stock mutation must use transactions with row locks or equivalent atomic controls.
- Reservations must have a defined lifecycle, including creation, confirmation, expiry, cancellation, fulfilment, and release.
- Inventory history must remain auditable; stock totals must not be silently rewritten.

### Discounts and Coupons

- Support fixed-amount and percentage discounts.
- Allow one coupon per order and do not stack coupons. Admins can set optional minimum order, maximum discount, validity dates, total usage, and per-customer usage limits.
- Confirm how discounts affect GST calculation and invoice values before implementing transaction pricing.
- Allow POS discounts to Admins only until another approval policy is agreed; record the discount type, entered value, total, and actor. Cashiers cannot apply discounts.

### Customers

- Store customer contact information, addresses, and order history.
- Allow authorized staff to search and manage customer records.
- Minimize personal data collection and restrict access and exports.

### Administration, Reports, Settings, and Notifications

- Manage staff users, roles, permissions, store assignment, business profile, and two store records.
- Manage approved payment, tax, shipping, email, and security settings.
- Send transactional email for online-order events.
- Report sales by date, product, store, cashier, and online/in-store channel.
- Report current stock, low stock, stock movements, returns, refunds, and daily cashier totals.
- Scope reports and exports by authorization and store assignment.

## Non-functional Requirements

- Support current mobile, tablet, and desktop screen sizes.
- Use Laravel 13, PHP 8.3 or newer, MySQL, and the agreed Bootstrap/jQuery application UI direction.
- Enforce authentication, role permissions, and store isolation on the server.
- Keep financial, inventory, permission, discount, refund, and return changes auditable.
- Use transactional processing so sales, orders, payments, and inventory cannot be partially committed.
- Prevent overselling under concurrent POS and online requests.
- Validate all input, encode output, protect personal information, and follow `SECURITY.md`.
- Provide structured logging, monitored queues, backups, restoration procedures, and deployment rollback.
- Keep common catalogue and POS operations usable under normal retail load; performance targets require hosting and usage estimates.

## Delivery and Acceptance Requirements

- Estimated delivery is 45 calendar days after requirements, project access, and dependencies are confirmed.
- The two-person delivery team consists of one backend developer and one frontend developer.
- Each weekly milestone must be demonstrated for client review, with consolidated client feedback supplied promptly.
- Delivery includes testing, deployment assistance, basic staff training, and handover.
- Delivery includes one agreed initial product and opening-stock import.
- Post-delivery coverage includes 60 days of bug fixes and agreed-scope changes plus one year of technical guidance on application use.
- New features outside the agreed proposal require separate scope and estimation.
- Supplier management, purchase orders, and formal goods-receipt workflows are deferred from the current release; opening stock import and authorized inventory adjustments remain in scope.

## Scope Exclusions

- More than two stores, franchise management, or multi-company tenancy
- Advanced warehouse management beyond the two store locations
- Hardware purchase, installation, or replacement
- Hosting, domain, email, subscription, or provider transaction fees
- Native Android or iOS applications
- Offline POS operation
- Marketplace integrations such as Amazon or Myntra
- Accounting/ERP integrations or automated GST filing
- Product photography, copywriting, SEO campaigns, or ongoing catalogue entry
- Features not listed in the approved proposal or a later approved change request

## Decisions Required Before Dependent Development

| Decision | Affected areas |
|---|---|
| Payment gateway, shipping provider, and transactional email provider | Checkout, callbacks, statuses, credentials, deployment |
| GST rates, HSN, invoice breakup, and rounding | Calculations, POS, checkout, accounting records, tests |
| Discount tax treatment and return/cancellation exceptions, reasons, and permissions | POS, checkout, inventory, payments, customer support |
| Scanner, label printer, and receipt printer models | Hardware compatibility and acceptance testing; Code 128 and 50 × 25 mm labels are selected, and the receipt layout is 88 mm |
| Initial import template and source-data condition | Validation, mapping, deduplication, opening balances |

These items are unresolved proposal assumptions, not implementation defaults. Record approval before finalizing the affected schema or workflow.

Approved on 2026-12-11 and reconfirmed 2026-12-19: selling prices are GST-inclusive; the specific GST rate, invoice breakup, HSN treatment, and rounding rules remain unresolved. On 2026-12-19, POS discounts were approved for Admins only and the receipt layout was set to 88 mm; physical printer compatibility and discount tax treatment remain open. On 2026-12-14, the business confirmed simple non-stackable fixed/percentage online coupons, a seven-calendar-day return/refund request window for unused items (from delivery online or purchase in-store) subject to proof of purchase, customer-paid return shipping, a seven-calendar-day cancellation request window before fulfilment/dispatch, and refunds to the original payment source within three working days of approved cancellation or return. Cancellation/return exceptions and reasons remain unresolved. New online orders start as Pending, use one staff-assigned fulfilment store with sufficient stock, and reserve stock when placed; split fulfilment and inter-store transfers are deferred from release one. Reservations are deducted from on-hand stock on fulfilment and released on cancellation. Reservation expiry and payment failure remain unresolved.
