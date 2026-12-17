# Clothing Inventory and E-commerce System

## Project Overview

Build a web-based system for managing ladies’ clothing inventory and selling products through an online store and two in-store counters.

When new suits or other clothing items arrive, staff will record them in inventory. Each product or sellable variant will have a unique barcode. Cashiers can scan barcodes to complete in-store sales. Online and in-store sales will use shared inventory, with stock tracked separately for each store and online orders.

The online store will use [design.machine1](https://designmachine.in/) as a visual reference for product collections, new arrivals, category browsing, product pages, and the shopping cart. The project will have its own branding, design, content, and code.

## Technology

- **Backend:** Laravel
- **Database:** MySQL
- **Frontend:** HTML5, CSS, Bootstrap, jQuery
- **Responsive design:** Mobile, tablet, and desktop

## Application Scope

The CMR application will support **two stores only**. Each store will have its own inventory and sales records.

### User Roles and Store Access

| Role                  | Access                                                                     |
| --------------------- | -------------------------------------------------------------------------- |
| **Admin**             | Full access to both stores, users, settings, inventory, sales, and reports |
| **Inventory Manager** | Inventory and stock management for both stores                             |
| **Cashier 1**         | POS and sales access for Store 1 only                                      |
| **Cashier 2**         | POS and sales access for Store 2 only                                      |

Each cashier account will be assigned to one store. Cashiers will not be able to view or manage the other store’s inventory, sales, or reports.

## Main Features and Modules

### 1. Product and Category Management

- Add, update, and manage clothing products
- Organize products by category and collection
- Manage product details, images, prices, and descriptions
- Support variants such as size, colour, and design
- Distinguish stitched and unstitched suits

### 2. Inventory Management

- Record received stock
- Track available, sold, returned, and damaged stock
- Maintain stock quantities separately for Store 1 and Store 2
- Record stock adjustments and their reasons
- Set low-stock alerts
- View stock movement history by store
- Import initial product and stock data using an agreed template

### 3. SKU and Barcode Management

- Assign a unique SKU and barcode to each sellable product or variant
- Generate and print barcode labels
- Find products by scanning or entering a barcode
- Prevent duplicate barcode assignments
- Support standard USB or Bluetooth barcode scanners

### 4. In-Store Sales and POS

- Provide a POS for each store
- Scan barcodes to add items to a sale
- Use the correct store’s inventory when processing a sale
- Calculate totals and apply authorized discounts
- Record payment details
- Generate receipts
- Process permitted cancellations, refunds, and returns
- View daily sales and cashier totals by store

### 5. Online Store

- Mobile-friendly home page and product catalogue
- Product search and category browsing
- Product details, photos, sizes, and colours
- Shopping cart and checkout
- Customer registration and guest checkout
- Online order confirmation and order history
- Order status management

### 6. Shared Inventory for Online and In-Store Sales

- Track stock separately for both stores
- Update the correct store’s stock when an in-store item is sold
- Use the agreed rules to determine which store supplies an online order
- Reserve stock for online orders according to the agreed order policy
- Release or restore stock when an order is cancelled or returned
- Help prevent selling unavailable items

### 7. Discounts and Promotions

- Percentage and fixed-amount discounts
- Coupon codes

### 8. Customer Management

- Customer contact details and addresses
- Customer order history
- Search and manage customer records

### 9. User and Role Management

- Admin, inventory manager, and cashier roles
- Assign each cashier to one store
- Restrict cashier access to the assigned store
- Manage permissions for discounts, refunds, stock changes, and reports

### 10. Reports

- Sales by date, product, store, and sales channel
- Current stock and low-stock products by store
- Stock movement history by store
- Returns and refunds
- Daily cashier totals

### 11. Settings and Notifications

- Business profile and store settings
- Payment, tax, and shipping settings
- Transactional email for order updates
- Security settings

## Project Timeline

**Estimated delivery: 45 calendar days**, starting after requirements and project access are confirmed.

The schedule assumes timely client feedback and that product content, images, and integration accounts are provided when needed.

### Weekly Development Milestones

| Week                   | Planned work                                                                                                                                                       | Milestone deliverable                                      |
| ---------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------ | ---------------------------------------------------------- |
| **Week 1, Days 1–7**   | Confirm requirements, store roles and access, product variants, stock rules, and barcode approach. Prepare UI/UX designs for the storefront, admin panel, and POS. | Approved requirements and initial screen designs           |
| **Week 2, Days 8–14**  | Set up the Laravel application and MySQL database. Build login, role permissions, store setup, categories, and the initial product catalogue.                      | Working application foundation and product setup           |
| **Week 3, Days 15–21** | Build inventory records for both stores, stock receiving, stock adjustments, SKU management, and barcode generation.                                               | Two-store inventory and barcode workflow demonstration     |
| **Week 4, Days 22–28** | Add barcode label printing support, stock movement history, low-stock alerts, and supplier/purchase records.                                                       | Inventory and receiving milestone; review project progress |
| **Week 5, Days 29–35** | Build the store-specific POS, barcode scanning, discounts, receipts, and cashier permissions. Include agreed return and refund workflows.                          | In-store barcode sales demonstration for both stores       |
| **Week 6, Days 36–42** | Build the mobile-responsive online store, cart, checkout, order management, and shared inventory rules for online and in-store sales.                              | Online ordering and shared inventory demonstration         |
| **Week 7, Days 43–45** | Complete final fixes, client review, staff guidance, deployment, and handover.                                                                                     | Final delivery and launch                                  |

Each milestone will be demonstrated for client review. The client should provide consolidated feedback promptly to help keep the 45-day schedule on track.

## Team

**Total team members: 2**

1. **Backend Developer** — Laravel application, MySQL database, inventory, barcode, orders, store permissions, and integrations
2. **Frontend Developer** — online store, admin screens, POS interface, and mobile-responsive layout

## Budget and Payment Plan

**Total development budget: ₹65,000 INR**

| Payment milestone                  |      Amount |
| ---------------------------------- | ----------: |
| Advance payment before work begins |     ₹20,000 |
| At 50% project completion          |     ₹25,000 |
| On final delivery                  |     ₹20,000 |
| **Total**                          | **₹65,000** |

**GST:** The project price excludes GST. If a GST invoice is required, applicable GST will be added to the project price.

## Support

- **60 days after delivery:** Bug fixes and changes to the agreed project features. New features or work outside the agreed scope may require a separate estimate.
- **One year of technical guidance:** Help and guidance on how to use the application. This does not include new development work or feature changes.

## Included in the Proposal

- Requirements and interface design
- Development of the listed modules for two stores
- Separate inventory and sales records for each store
- Store-specific cashier access
- Mobile, tablet, and desktop responsive views
- Barcode scanner support for standard USB or Bluetooth scanners
- One initial product and opening-stock import using an agreed template
- Testing and client feedback
- Deployment assistance, basic training, and handover
- 60 days of bug-fix and agreed-scope change support
- One year of guidance on using the application

## Not Included

- Support for more than two stores
- Franchise or multi-company management
- Advanced warehouse management beyond the two agreed store locations
- Barcode scanners, label printers, receipt printers, computers, or other hardware
- Hosting, domain, email, or third-party subscription fees
- Payment gateway or shipping provider transaction charges
- Native Android or iOS applications
- POS operation without an internet connection
- Marketplace connections such as Amazon or Myntra
- Accounting/ERP integration or automated GST filing
- Product photography, copywriting, SEO campaigns, or ongoing product entry
- New features beyond the agreed proposal scope

## Assumptions to Confirm Before Development

- Whether each barcode identifies a product variant or an individual physical item
- Product sizes, colours, and other variant options
- Which store will fulfil online orders, or how the system should select the fulfilment store
- Whether stock transfers between the two stores are required
- Payment gateway and shipping provider
- Tax, return, and refund rules
- Barcode printer and scanner models, if already selected
- Format and condition of the initial product and stock data
