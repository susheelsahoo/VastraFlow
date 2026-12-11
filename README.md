# Gurniwaz Boutique Inventory and E-commerce System

A web application for managing ladies' clothing inventory and sales across two physical stores and an online storefront. The system will provide product and variant management, barcode-based POS sales, store-specific inventory, online ordering, returns, discounts, customer records, and reporting.

Gurniwaz Boutique is being delivered for CMR Clothing as a responsive web application for mobile, tablet, and desktop. The two stores share one application while retaining separate stock, cashier access, sales, and reporting. Online orders use the same inventory records under a fulfilment and reservation policy that must be approved before implementation.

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

## Decisions Required Before Feature Development

- Barcode identity is approved at product-variant level.
- Product options and permitted variant combinations
- Online-order fulfilment and stock reservation rules
- Whether first-release inter-store transfers are required
- Payment gateway, shipping provider, tax, return, and refund rules
- Barcode scanner, label printer, and receipt printer models
- Initial catalogue and opening-stock import format and data quality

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
