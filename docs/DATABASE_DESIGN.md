# Database Design

## Status

This document describes both the implemented local schema and the proposal-aligned target schema. Variant-level barcode identity, size/colour variants, GST-inclusive displayed prices, and the Pending → reserve → fulfil/cancel stock lifecycle are approved. Online orders can reserve variant stock at a staff-assigned fulfilment store when moved to Processing; fulfilment deducts stock and cancellation releases it. Reservation expiry fields exist, but no expiry window or automatic expiry job is configured. Purchasing, payment/shipping integrations, transfers, and remaining transaction workflows are planned. Deferred design options, fulfilment details, transfers, GST rate/breakup, and return/refund exceptions are tracked in `REQUIREMENTS.md`.

## Principles

- Use MySQL with foreign keys, explicit unique constraints, and indexes for common filters.
- Store money in fixed-precision decimal columns and record currency; never use floating-point types.
- Persist timestamps in UTC and convert them for display.
- Treat financial lines, inventory movements, order statuses, and audit events as append-only history.
- Use database transactions for adjustments, reservations, sales, orders, cancellations, returns, and refunds.
- Use soft deletion only where historical references require the source record to remain addressable.
- Scope every store-specific transaction and inventory record by `store_id`.
- Use public UUID/ULID identifiers or non-sequential public references where exposing database IDs would be inappropriate.

## Planned Tables

| Area | Tables | Purpose |
|---|---|---|
| Staff identity | `users`, typed role/permission enums, `audit_logs` | Authentication, fixed least-privilege staff access, account status, and access-change history |
| Stores | `stores`, nullable `users.store_id` | Exactly two stores and one mandatory assignment for each cashier |
| Customers | `customers`, `customer_addresses` | Registered/guest contact and address records |
| Catalogue | `categories`, `product_collections`, `product_collection_product`, `products`, `product_variants`, `product_images` | Products, merchandising, images, prices, SKUs, and barcodes |
| Purchasing | Deferred from current release: `suppliers`, `purchases`, `purchase_items`, `goods_receipts`, `goods_receipt_items` | Add only after an approved scope change; stock corrections use authorized adjustments |
| Inventory | `inventories`, `inventory_reservations`, `stock_movements` | Store balances, online reservations, and auditable changes |
| Optional transfers | Not included | Inter-store transfers are deferred; add tables only if approved later |
| POS | Implemented: `sales`, `sale_items`; shared `payments` | Store sale and immutable item snapshots; payment records are shared with online orders |
| Carts | `carts`, `cart_items` | Registered or guest online carts |
| Orders | Implemented: `orders`, `order_items`; target: `order_allocations`, `order_status_history` | Basic checkout order requests and immutable item snapshots; future allocation and status trail |
| Promotions | `discounts`, `coupons`, `coupon_redemptions` | Fixed/percentage promotions and usage history |
| Post-sale | Implemented: `returns`, `return_items`, `refunds` | Return/refund records linked to source order/sale lines and payment |
| Payments and shipping | Implemented: `payments`, `shipments`; target: `payment_events` | Payment references, status snapshots, and one shipment/tracking record with fulfilment store per order; provider callbacks remain future work |
| Import | `product_import_batches` | Staged catalogue/opening-stock review batches; validation feedback is shown during review, without persisted per-row errors or downloadable reports |
| Operations | `website_settings`, `audit_logs`, notification and Laravel queue/cache tables | Non-secret business/display configuration, audit, email, scheduling, and runtime support |

`products.original_price` stores the original/MRP price; `products.price` is the GST-inclusive selling price. Existing products are backfilled with equal values, and the storefront only displays the original price when it exceeds the selling price.

The implemented schema currently includes `users`, `stores`, `audit_logs`, `categories`, `product_collections`, `product_collection_product`, `products`, `product_variants`, `product_images`, `product_import_batches`, `inventories`, `inventory_reservations`, `stock_movements`, `customers`, `customer_addresses`, `website_settings`, `orders`, `order_items`, `sales`, `sale_items`, `payments`, `shipments`, `returns`, `return_items`, `refunds`, `coupons`, and `product_reviews`, in addition to Laravel runtime tables. Order and sale lines snapshot product name, variant, quantity, and price. POS/payment/shipment/return/refund workflows and report screens remain planned. Purchasing/receipts are excluded; row-level import error tables, transfer tables, and report/export storage are not needed for the simple release. Payment and return source consistency (exactly one source transaction) must be enforced in the transaction services. Separate staff `users` and storefront `customers` are used because their authorization and data lifecycles differ.

POS sales, returns, and refunds receive `SAL-YYYYMMDD-XXXXXXXX`, `RET-YYYYMMDD-XXXXXXXX`, and `RFD-YYYYMMDD-XXXXXXXX` references when created. The database unique constraints remain the final duplicate guard. Purchase and receipt references are deferred with those modules.

### Transaction snapshots

Transaction services must copy the facts needed for history onto the transaction rows at creation time. These snapshot fields are immutable afterward; corrections use a void, return, refund, or adjustment record rather than rewriting history.

| Record | Immutable snapshot fields | Fields allowed to change with workflow |
|---|---|---|
| POS sale | Sale number, store, subtotal, discount, tax, total, currency; sale-item product name, SKU, barcode, size, colour, quantity, unit price, discount, tax, and line total | Cashier/customer association, sale status, and completion/void timestamps |
| Payment | Source order/sale, payment method, provider, amount, currency, idempotency key | Status, provider reference when received, paid/failed timestamps |
| Return | Source order/sale and return number; return-item source line, product name, SKU, barcode, size, colour, quantity, condition, and amount | Request reason/notes, status, requested/received/inspection timestamps |
| Refund | Refund number, payment, return when present, amount | Status, provider reference, failure reason, processor, and processed timestamp |

Use model/service update rules to prevent edits to the immutable fields when transaction workflows are implemented. Do not depend on live catalogue values to render historical records.

`categories.image_path` stores the optional public-disk image used for the storefront's Shop by Category cards. Active categories are displayed in `sort_order`; when a category image is unset, its first published product image is used as the home-page fallback.

`website_settings` is a singleton record for approved public business identity and logo, India/INR display defaults, low-stock defaults, GST-inclusive price presentation, the approved order stock lifecycle, and storefront metadata. Contact/address/receipt presentation fields remain on the two protected `stores` records. Provider credentials and signing secrets must remain in environment configuration or an approved secret manager, never in these tables.

The four approved staff roles and their permission matrix are fixed in typed PHP enums rather than editable role tables. This prevents administrators from creating unapproved roles or silently broadening cashier privileges. A cashier's nullable `users.store_id` foreign key is required by validation for cashier roles and prohibited for cross-store roles; server-side policies must still enforce the assignment for every store-scoped resource.

## Core Relationships

- A product belongs to a category and may belong to many collections.
- A staff user has one fixed role; cashier roles belong to exactly one store while Admin and Inventory Manager access both stores through policy.
- A product has one or more sellable variants.
- A variant has a globally unique SKU and barcode under the approved variant-level identity model. For example, Emerald/S, Emerald/M, and Emerald/L are three variants of one suit; each has a different barcode, and identical units of Emerald/M share that barcode. Admin product forms generate identifiers when left blank. Internal alphanumeric barcodes use Code 128 and print on 50 × 25 mm browser labels; printer alignment still needs hardware acceptance.
- Each inventory row belongs to one store and one variant and is unique for that pair.
- A reservation belongs to a store, variant, order/cart source, quantity, status, and expiry.
- Every stock movement belongs to a store and variant and references its source record polymorphically or through explicit nullable foreign keys.
- A purchase and each receipt belong to a supplier; receipt items create stock movements.
- A sale belongs to one store and cashier and contains immutable sale-item snapshots.
- An order belongs to a registered customer or contains a guest snapshot and has one or more explicit store allocations.
- A return/refund references the original sale or order and never deletes or rewrites it.

Individual physical units are not serialized. Inventory quantities remain aggregated by variant and store.

## Inventory Representation

The starting balance model is:

- `quantity_on_hand`
- `quantity_reserved`
- `reorder_level`
- `version` or equivalent optimistic-concurrency field when useful

Available quantity is derived as:

```text
quantity_available = quantity_on_hand - quantity_reserved
```

Define one sign convention for movements and apply it everywhere. Each movement should contain:

- Store and variant
- Movement type
- Signed quantity or explicit direction and quantity
- Balance before and after when useful for audit
- Source type and source ID
- Actor ID
- Reason code and optional note
- Occurred timestamp

Do not edit or delete posted movements. Corrections use compensating movements.

## Transaction Snapshots

`sale_items` and `order_items` must snapshot at least:

- Product/variant identifiers
- SKU and barcode at transaction time
- Product and variant display names
- Quantity
- Unit price
- Discount
- Tax
- Line total
- Currency

Addresses, customer/guest identity, fulfilment store, payment references, and receipt/order numbers must also remain historically reproducible.

## Status and Idempotency

- Use constrained statuses or PHP enums for transaction lifecycles using the approved defaults in `REQUIREMENTS.md`: purchase (`draft`, `ordered`, `partially_received`, `received`, `cancelled`), reservation (`active`, `fulfilled`, `released`, `expired`), sale (`completed`, `voided`), order (`pending`, `processing`, `fulfilled`, `cancelled`), payment (`pending`, `paid`, `failed`, `refunded`), shipment (`pending`, `shipped`, `delivered`), return (`requested`, `approved`, `rejected`, `received`, `inspected`), and refund (`pending`, `processed`, `failed`). Transfer statuses are deferred with the transfer feature. Product status includes PendingReview, Draft, and Published. Import batches use PendingReview, PartiallyApproved, Completed, and Discarded.
- Append order status changes to `order_status_history`.
- Store provider event IDs and enforce uniqueness to make payment/shipping callbacks idempotent.
- Use unique business numbers for sales, receipts, purchases, orders, returns, and refunds.
- Preserve who performed or approved privileged transitions.

## Constraints

- Unique: `product_variants.sku`, `product_variants.barcode`, `inventories(store_id, product_variant_id)`, normalized coupon code, business reference numbers, and provider event IDs.
- Check: non-negative on-hand/reserved quantities, reserved not greater than allowed stock, positive transaction quantities, non-negative monetary amounts, and valid discount ranges where MySQL enforcement is reliable.
- Foreign keys: restrict deletion of referenced transaction history; cascade only dependent data with no independent audit value.
- Exactly two active stores is a business invariant enforced by application authorization and protected administration, not solely a seed assumption.

## Indexes

Index all foreign keys and common lookup/filter paths, including:

- SKU, barcode, product/category/collection publication
- Inventory by store and low-stock lookup
- Stock movements by store, variant, source, type, and timestamp
- Sale/order numbers, statuses, channels, stores, cashiers, customers, and timestamps
- Customer email/phone only where required and permitted
- Reservation status and expiry
- Coupon code and validity
- Payment provider reference/event ID
- Import batch and row status
- Audit actor, store, action, entity, and timestamp

Use composite indexes matching real query order; avoid speculative indexes without query evidence.

## Initial Import

- The implemented `product_import_batches` stores actor, original filename, status, product/variant preview data, counts, and lifecycle timestamps. `products.product_import_batch_id` identifies imported catalogue records.
- Imported opening-stock movements store `stock_movements.product_import_batch_id`, indexed with movement type and time for batch-scoped audit/reconciliation queries. The link is nullable for all stock changes that do not come from an import batch, and the batch is protected from deletion while movements reference it.
- The import review page reconciles staged product/variant counts and approved per-store opening quantities against immutable batch-linked opening-stock movements. Pending and removed products are shown separately; later stock changes do not alter the opening-stock comparison.
- The simple release uses the review screen's validation feedback; persistent row-level error records and downloadable error reports are excluded.
- Validate the whole workbook before creating Pending Review products. Approve each product with its opening-stock writes in one database transaction.
- Prevent duplicate SKU/barcode creation within the file and against existing data.
- Keep pending products at zero on-hand stock; record their opening stock only when approved into Draft.
- Pending products may be removed or approved individually. Batch discard removes only remaining pending products and keeps already approved Draft products.

## Data Retention and Privacy

- Retain financial and inventory history according to the approved business/legal policy.
- Minimize customer data and avoid duplicating sensitive data outside required snapshots.
- Define anonymization behavior without breaking transaction history.
- Never store raw card numbers, CVV, passwords, tokens, or secrets in business tables or logs.

## Migration and Seed Policy

- Keep migrations reversible where practical and test both migrate and rollback behavior.
- Stage destructive schema/data changes with backups and explicit data migration.
- Avoid long production table locks.
- Define the four staff roles and required permissions in code, and seed exactly two stores.
- Development fixtures must use synthetic customers and transactions.
- Never seed production credentials or real customer information.
