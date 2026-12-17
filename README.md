# Gurniwaz Boutique Inventory and E-commerce System

A web application for managing ladies' clothing inventory and sales across two physical stores and an online storefront. The approved target scope includes product and variant management, barcode-based POS sales, store-specific inventory, online ordering, returns, discounts, customer records, and reporting.

Gurniwaz Boutique is being delivered for CMR Clothing as a responsive web application for mobile, tablet, and desktop. The two stores share one application while retaining separate stock, cashier access, sales, and reporting. The approved online-order policy reserves stock when an order is placed, deducts it on fulfilment, and releases it on cancellation; fulfilment-store allocation and related exception rules remain pending.

## Technology

- PHP 8.3+ and Laravel 13
- MySQL
- Vite and Tailwind CSS (Laravel scaffold defaults)
- HTML5, CSS, Bootstrap 5.3.9, and jQuery 4.1 (administration UI)
- PHPUnit 12 for automated testing

## Core Modules

- Product, category, collection, and variant management
- SKU and barcode generation
- Inventory receiving, adjustments, transfers, and movement history
- Opening-stock import, low-stock alerts, and supplier/purchase records
- Store-specific POS and receipt generation
- Online catalogue, cart, checkout, and order management
- Discounts, coupons, returns, and refunds
- Customer, user, role, and permission management
- Sales and inventory reports

## Current Implementation

The local Laravel application currently includes staff access and role controls, an interactive Admin dashboard, catalogue management for categories, collections, products and variants, store-specific stock visibility and corrections, customer administration, and website settings. Product previews, the home page and `/shop` use published catalogue data; the home page shows eight newest products and links to the full shop page. A dedicated staff login and POS screen are available as a preview.

The storefront cart and checkout and POS basket remain presentation-only. They do not create carts, orders, sales, payments, reservations, receipts, or inventory writes. Admin can download an XLSX product-import template and upload products, variants, and Store 1/Store 2 opening quantities; imported products start as Draft. Persistent import batches, downloadable error reports, reconciliation, purchasing, provider integrations, returns/refunds, and transactional reporting remain future work. Production deployment and client acceptance are not recorded. See [Project status](docs/PROJECT_STATUS.md) for progress and remaining decisions.

## Delivery Scope

- Exactly two physical stores and one online storefront
- Admin, Inventory Manager, Cashier 1 (Store 1), and Cashier 2 (Store 2) access
- Standard USB or Bluetooth barcode-scanner support
- One initial product and opening-stock import using an agreed template
- Responsive storefront, administration, and POS screens
- Testing, deployment assistance, basic staff training, and handover
- 60 days of agreed-scope bug-fix/change support after delivery
- One year of technical guidance on using the application

The proposal estimates 45 calendar days after requirements and access are confirmed. Hardware, hosting, domains, third-party fees, native mobile applications, offline POS, marketplaces, accounting/ERP integrations, automated GST filing, and support for more than two stores are excluded.

## Documentation

- [Requirements](docs/REQUIREMENTS.md)
- [Architecture](docs/ARCHITECTURE.md)
- [Database design](docs/DATABASE_DESIGN.md)
- [Security](docs/SECURITY.md)
- [Testing](docs/TESTING.md)
- [Deployment](docs/DEPLOYMENT.md)
- [Project status](docs/PROJECT_STATUS.md)

The original commercial scope is recorded in [CMR_Clothing_Inventory_Ecommerce_Proposal.md](CMR_Clothing_Inventory_Ecommerce_Proposal.md).

## Approved Decisions

- Size/colour combinations are the sellable variants, with quantities kept separately per store.
- Each sellable variant has a globally unique SKU and barcode; the compact SKU format is `GNB-{product}-{size}-{colour}`.
- Product prices are GST-inclusive, but no GST rate is configured until HSN/product tax rules are confirmed.
- Storefront currency is INR, display timezone is India, and the default low-stock threshold is 5.
- New online orders start as Pending, reserve stock when placed, deduct reserved stock on fulfilment, and release it on cancellation. Fulfilment-store allocation and exception rules remain pending.

## Decisions Required Before Dependent Features

- Additional product design options and permitted combinations beyond size/colour
- Fulfilment-store selection, split allocations, reservation expiry, payment failure, and post-fulfilment cancellation behavior
- Whether first-release inter-store transfers are required
- Payment gateway, shipping provider, exact GST/HSN rules, discount, cancellation, return, and refund rules
- Barcode scanner, label printer, and receipt printer models
- Initial catalogue and opening-stock data quality and review
- Production hosting, domain, and operational access

## Local Setup

### Requirements

- PHP 8.3 or newer with Laravel's required extensions
- Composer 2
- MySQL
- Node.js and npm

Create an empty MySQL database named `gurniwaz_boutique`, then run:

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
php artisan admin:create
npm install
npm run build
```

For local development, start the Laravel server, queue listener, log viewer, and Vite together:

```bash
composer run dev
```

The application will be available at <http://localhost:8000>.

The administrator login is available at <http://localhost:8000/admin/login>. The `admin:create` command securely prompts for the first administrator's name, email, and password; no default administrator credentials are committed.

Run formatting and automated tests with:

```bash
vendor/bin/pint
composer test
```

Laravel Boost is installed for AI-assisted development. Its project configuration is stored in `boost.json`, `.mcp.json`, `.agents/`, and `.codex/`.

## Contributing

Read [AGENTS.md](AGENTS.md) before making changes. Update the relevant documentation and changelog whenever behavior or project scope changes.

# Gurniwaz Boutique
