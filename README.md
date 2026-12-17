# GOPC — Custom PC Building Storefront & ERP System

A full-stack custom PC building e-commerce storefront and internal Enterprise Resource Planning (ERP) web application built with **Laravel 12**, **Tailwind CSS v4**, and **Vite**.

Customers can browse individual hardware components, configure custom rigs with live compatibility and wattage checks, benchmark performance, track assembly & stress-test telemetry, and reach live support. Internally, staff manage inventory, serial numbers, suppliers, restock purchase orders, assembly orders, warranties, support tickets, and financials through a role-gated ERP portal.

---

## Screenshots

### Storefront Home & Workload Prebuilds
![GOPC Storefront Home](docs/screenshots/home.png)

### Hardware Catalog
![Hardware Catalog](docs/screenshots/catalog.png)

### Interactive Custom PC Builder
![Interactive Custom PC Builder](docs/screenshots/pc-builder.png)

### PC Performance Calculator
![PC Performance Calculator](docs/screenshots/calculator.png)

### Order Telemetry Tracking
![Order Telemetry Tracking](docs/screenshots/order-tracking.png)

---

## Key Features

### Customer Storefront & Tools
- **Workload-Tuned Prebuilds** (`/`): Curated system tiers (*Gaming*, *Local LLM build*, *Video editing*, *Promotion build*) ready to add to cart or customize part-by-part.
- **Hardware Catalog** (`/catalog`): Filterable and searchable catalog across CPUs, GPUs, Motherboards, RAM, Storage, PSUs, Cases, Cooling, and Accessories.
- **Interactive PC Builder & Compatibility Engine** (`/builder`, `/api/compatibility/*`): Real-time verification for CPU socket compatibility, memory generation/channels, PSU wattage headroom, and subsystem load benchmarks.
- **PC Performance Calculator** (`/calculator`): Evaluates overall system balance across CPU processing power, GPU performance, memory, and storage.
- **Cart, Checkout & Order Tracking** (`/cart`, `/checkout`, `/orders/track`): Auth-gated cart and sandbox checkout flow with public order tracking by order reference number or phone number.
- **Warranties & Support Tickets** (`/customer/warranties`, `/customer/support`): Customer portal for serialized hardware warranties and RMA/technical support requests.
- **AI Shopping Assistant & Live Chat** (`/api/shopping-chat/*`, `/api/chat/*`): Floating live support widget powered by an AI shopping assistant (`GeminiClient` / `ShoppingAssistant`) with seamless handoff to human technicians.

### Staff ERP Portal (`/erp/*`)
Protected behind a secret-key staff login (`/ops-access/{accessKey}`) and role-based access control:
- **Admin (`Admin`)**: Full ERP access and user/role management (`/erp/users`).
- **Warehouse (`Staff_Warehouse`)**: Inventory overview, low-stock alerts, serial number tracking, hardware catalog CRUD, supplier hardware mapping, and restock purchase orders.
- **Technician (`Staff_Tech`)**: Sales & assembly order status updates, support ticket handling, technician workshop schedules, warranty lookups, and the live chat support desk.
- **Finance (`Staff_Finance`)**: Financial overview, Profit & Loss (P&L), cashflow reporting, inventory costing, and purchase order approvals.

---

## Tech Stack

- **Backend:** PHP 8.2+, Laravel 12
- **Frontend:** Blade Templates, Tailwind CSS v4 (`@tailwindcss/vite`), Vite 7, Axios
- **Database:** SQLite (default local setup) / MySQL-compatible
- **Testing:** PHPUnit 11

---

## Getting Started

### 1. Clone & Install Dependencies
```bash
composer install
npm install
```

### 2. Environment & Database Setup
```bash
cp .env.example .env
php artisan key:generate
```
*(On Windows PowerShell, use `copy .env.example .env`)*

Ensure your database is configured in `.env` (SQLite is enabled by default in `.env.example`), then run migrations and seeders:
```bash
php artisan migrate --seed
```

### 3. Build Assets & Run the Server
For production/built assets:
```bash
npm run build
php artisan serve
```

Or run the full concurrent development environment (Laravel server, queue listener, logs, and Vite HMR):
```bash
composer run dev
```

Visit `http://127.0.0.1:8000` in your browser.

---

## Demo Accounts

Running `php artisan db:seed` (`RoleAndUserSeeder`) creates the following default accounts (all with password `password123`):

| Role | Email | Portal |
| :--- | :--- | :--- |
| **Customer** | `customer@custompc.local` | Storefront (`/login`) |
| **Admin** | `admin@custompc.local` | Staff ERP (`/ops-access/{ERP_ACCESS_KEY}`) |
| **Warehouse** | `warehouse@custompc.local` | Staff ERP (`/ops-access/{ERP_ACCESS_KEY}`) |
| **Technician** | `tech@custompc.local` | Staff ERP (`/ops-access/{ERP_ACCESS_KEY}`) |
| **Finance** | `finance@custompc.local` | Staff ERP (`/ops-access/{ERP_ACCESS_KEY}`) |

> **Note:** Check `ERP_ACCESS_KEY` in your `.env` file for the staff portal URL.

---

## Running Tests

```bash
composer test
```
