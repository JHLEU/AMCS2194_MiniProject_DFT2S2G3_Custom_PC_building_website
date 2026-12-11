# Tasks: `storefront-retail-overhaul`

## Task 1: ERP Product Image Upload (Create/Edit) & 'NO IMAGE' Fallback Placeholder
**Description:**
Create a single clean `'NO IMAGE'` placeholder SVG (`public/images/no-image.svg`), configure a symlink-free `public_uploads` disk in `config/filesystems.php` (`public/uploads/products/`), expose `resolved_image_url` on `App\Models\Product` (returning the uploaded image URL or `/images/no-image.svg` when `image_url` is null, appended to JSON for PC Builder), and add multipart product image upload (plus preview, replace, and remove-to-NO-IMAGE on edit) in `Erp\ProductController` and `resources/views/erp/products/{create,edit,index}.blade.php`. Leave seeded products with `image_url = null` so un-photographed items display `'NO IMAGE'` until an admin/warehouse user uploads a photo.

**Acceptance criteria:**
- [ ] Products with no uploaded photo (`image_url = null`) resolve `resolved_image_url` to `/images/no-image.svg` displaying a clear `'NO IMAGE'` graphic.
- [ ] ERP Product Create and Edit forms include multipart image upload (`.jpg`, `.jpeg`, `.png`, `.webp`, `.svg` up to 4MB), and Edit shows the current preview plus an option to replace or remove the uploaded photo.
- [ ] Product JSON serialization includes `resolved_image_url` so PC Builder and Catalog render either the ERP-uploaded photo or `'NO IMAGE'`.

**Verification:**
- [ ] Tests pass: `php artisan test --filter=InventorySupplyTest` (covering default `'NO IMAGE'` fallback, upload on create, replace/remove on edit)
- [ ] Database seed succeeds: `php artisan migrate:fresh --seed`

**Dependencies:** None

**Files likely touched:**
- `public/images/no-image.svg`
- `config/filesystems.php`
- `app/Models/Product.php`
- `app/Http/Controllers/Erp/ProductController.php`
- `resources/views/erp/products/create.blade.php`, `resources/views/erp/products/edit.blade.php` & `resources/views/erp/products/index.blade.php`
- `tests/Feature/InventorySupplyTest.php`

**Estimated scope:** Medium (5+ files, isolated to product image upload & fallback)

---

## Task 2: PC Builder Component Images in Picker Modal & Selected Slots
**Description:**
Update the PC Builder Blade view, `public/js/builder.js`, and builder slot/modal CSS in `public/css/storefront.css` so component thumbnails are rendered both inside the component picker modal and inside each selected slot card (explicitly covering GPU, Motherboard, RAM, Cooling, CPU, Storage, PSU, and Case).

**Acceptance criteria:**
- [ ] Selecting or viewing parts in the PC Builder picker modal displays each part's component image (`resolved_image_url`) alongside brand, specs, and price.
- [ ] Selected component slot cards in `builder/index.blade.php` display the chosen component's thumbnail image cleanly on desktop and mobile.
- [ ] Placeholder/fallback image renders gracefully if an image URL fails or is blank.

**Verification:**
- [ ] Tests pass: `php artisan test --filter=FrontendStorefrontTest`
- [ ] Manual check: Verify `window.catalogData` includes `resolved_image_url` and builder JS updates `.item-thumb` on slot selection.

**Dependencies:** Task 1

**Files likely touched:**
- `resources/views/builder/index.blade.php`
- `public/js/builder.js`
- `public/css/storefront.css`
- `tests/Feature/FrontendStorefrontTest.php`

**Estimated scope:** Medium (4 files)

---

## Task 3: Auth-Gated Shopping Cart (`cart_items` Migration, `CartController`, Cart View & Login Prompt)
**Description:**
Create the `cart_items` database table (`user_id`, `product_id`, `quantity`), `App\Models\CartItem`, `User::cartItems()`, and `CartController` (`index`, `add`, `update`, `remove`, `clear`) behind `auth` middleware. Create `resources/views/cart/index.blade.php` and update `resources/views/auth/login.blade.php` so guests redirected from Shopping Cart or Add-to-Cart actions see a clear prompt to sign in or register first.

**Acceptance criteria:**
- [x] Unauthenticated guests accessing `GET /cart` or `POST /cart/add` are redirected to `route('login')` with a prompt to sign in or register.
- [x] Authenticated users can add single parts or component arrays (`product_ids[]`) to cart, update item quantities, remove items, and clear the cart.
- [x] Cart page displays component images, unit prices, quantity controls, subtotal, and a button to proceed to Checkout.

**Verification:**
- [x] Migration runs clean: `php artisan migrate:fresh --seed`
- [x] Tests pass: `php artisan test --filter=CartAndCatalogTest`

**Dependencies:** Task 1

**Files likely touched:**
- `database/migrations/2026_12_11_000001_create_cart_items_table.php`
- `app/Models/CartItem.php` & `app/Models/User.php`
- `app/Http/Controllers/CartController.php`
- `resources/views/cart/index.blade.php`
- `resources/views/auth/login.blade.php` & `routes/web.php`

**Estimated scope:** Medium (5 files)

---

## Task 4: Auth-Gated Checkout Refactor & Builder-to-Cart Wiring
**Description:**
Protect `/checkout`, `/checkout/success/{order_number}`, and `POST /builder/checkout` with `auth` middleware. Refactor `CheckoutController` to load the authenticated user's `cart_items`, pre-fill real `Auth::user()` contact details (removing the hardcoded `"Bryan Tan"` fallback bundle), redirect empty carts back to `route('cart.index')`, and clear `cart_items` upon successful order creation. Wire `PcBuilderController::buildToCart()` to add the selected build into the user's cart.

**Acceptance criteria:**
- [ ] Guests accessing `GET /checkout`, `POST /checkout`, or `POST /builder/checkout` are redirected to `route('login')` to sign in or register.
- [ ] Authenticated users clicking proceed in PC Builder have their selected components added to `cart_items` and land in the Shopping Cart / Checkout flow.
- [ ] Completing checkout creates the `Order`, reserves `SerialNumber` records, clears the user's `cart_items`, and displays the order receipt.

**Verification:**
- [ ] Tests pass: `php artisan test --filter=OrderCheckoutTest` and `php artisan test --filter=CartAndCatalogTest`

**Dependencies:** Task 3

**Files likely touched:**
- `app/Http/Controllers/CheckoutController.php`
- `app/Http/Controllers/PcBuilderController.php`
- `routes/web.php`
- `tests/Feature/OrderCheckoutTest.php`
- `tests/Feature/CartAndCatalogTest.php`

**Estimated scope:** Medium (5 files)

---

## Task 5: Standalone Hardware Catalog (`/catalog`) with Single-Part Buying & PC Builder Option
**Description:**
Create `CatalogController` (`index`, `show`) and Blade views `resources/views/catalog/index.blade.php` and `resources/views/catalog/show.blade.php` so customers can browse hardware components independently of PC Builder, filter by category/search, sort by price/rating, purchase single components via `cart.add` (or see the login/register prompt if guest), and launch PC Builder as an integrated option inside the Hardware Catalog.

**Acceptance criteria:**
- [ ] `GET /catalog` displays filterable/searchable component cards with product images, stock counts, single-component Add-to-Cart controls, and a prominent PC Builder option banner/card linking to `route('builder.index')`.
- [ ] `GET /catalog/{product}` shows full specs, socket/RAM/TDP metadata, warranty months, quantity picker, and Add-to-Cart form.
- [ ] Clicking Add to Cart as a guest routes to login/register prompt; clicking as an authenticated customer adds the single part to `cart_items`.

**Verification:**
- [ ] Tests pass: `php artisan test --filter=CartAndCatalogTest`
- [ ] Route check: `php artisan route:list --path=catalog`

**Dependencies:** Task 1, Task 3, Task 4

**Files likely touched:**
- `app/Http/Controllers/CatalogController.php`
- `resources/views/catalog/index.blade.php`
- `resources/views/catalog/show.blade.php`
- `routes/web.php`
- `tests/Feature/CartAndCatalogTest.php`

**Estimated scope:** Medium (5 files)

---

## Task 6: Homepage Categorized Prebuilds (4 Categories) & Services Provided Section
**Description:**
Update `HomeController` and `resources/views/home.blade.php` so the prebuilds section features the heading *"Don't know what to build? Look at our prebuilds for your needs"* categorized into **Gaming**, **Local LLM build**, **Video editing**, and **Promotion build** (each backed by real `Product` rows with dynamic totals, Customize in Builder, and Add Build to Cart), add a dedicated **Services Provided** section highlighting **24h thermal stress test**, **Expert cable management**, and **Warranty**, and point Hardware Catalog category tiles to `route('catalog.index', ['category' => ...])`.

**Acceptance criteria:**
- [ ] Homepage displays `"Don't know what to build? Look at our prebuilds for your needs"` with all four categories: **Gaming**, **Local LLM build**, **Video editing**, and **Promotion build**.
- [ ] Homepage highlights **Services Provided**: **24h thermal stress test**, **Expert cable management**, and **Warranty**.
- [ ] Homepage Hardware Catalog tiles link to `/catalog?category=...` instead of `/builder`.

**Verification:**
- [ ] Tests pass: `php artisan test --filter=FrontendStorefrontTest`

**Dependencies:** Task 4

**Files likely touched:**
- `app/Http/Controllers/HomeController.php`
- `resources/views/home.blade.php`
- `tests/Feature/FrontendStorefrontTest.php`

**Estimated scope:** Small (3 files)

---

## Task 7: Admin Staff Accounts Management (`/erp/users`)
**Description:**
Replace the placeholder `/erp/users` closure in `routes/web.php` with `App\Http\Controllers\Erp\UserController` (`index`, `store`, `update`, `destroy`) and `resources/views/erp/users/index.blade.php` protected by `['auth', 'role:staff', 'role:Admin']`, enabling Admin users to view all accounts, create staff/customer users, change roles/details, and delete accounts (excluding their own active Admin user).

**Acceptance criteria:**
- [ ] `GET /erp/users` renders the real Staff & User Accounts console for Admin and still returns 403 for `Staff_Warehouse`, `Staff_Tech`, and `Customer`.
- [ ] Admin can create a new user, update an existing user's role/name/phone, and delete another user.
- [ ] Attempting to delete the currently signed-in Admin account is rejected cleanly with an error flash message.

**Verification:**
- [ ] Tests pass: `php artisan test --filter=RoleAccessTest`

**Dependencies:** None

**Files likely touched:**
- `app/Http/Controllers/Erp/UserController.php`
- `resources/views/erp/users/index.blade.php`
- `routes/web.php`
- `tests/Feature/RoleAccessTest.php`

**Estimated scope:** Medium (4 files)

---

## Checkpoint: After Tasks 1–7 (Phase 1 Features Complete)
- [ ] `php artisan migrate:fresh --seed` succeeds cleanly
- [ ] Full test suite `php artisan test` passes 100%
- [ ] All Phase 1 retail & admin features work end-to-end before Phase 2 UI typesetting begins

---

## Task 8: Storefront Navbar Restructure, Modular Type Scale & Homepage Typesetting
**Description:**
Update `resources/views/layouts/app.blade.php` to restructure top navigation (`Home | Hardware Catalog | Performance Calculator | Track Order | Contact` + auth-aware `Cart` button with badge), refine the modular typography scale and spacing tokens in `public/css/storefront.css` and `public/css/home.css` (preserving the existing dark color palette), and align `resources/views/home.blade.php` for clean visual hierarchy across the Hero, 4-category Prebuilds, Services Provided, and Hardware Catalog sections.

**Acceptance criteria:**
- [x] Navbar renders `Home`, `Hardware Catalog`, `Performance Calculator`, `Track Order`, `Contact`, and a `Cart` button (showing login prompt cue for guests or live item badge for signed-in users).
- [x] Storefront retains the existing dark color palette (`storefront.css`) while fixing oversized heading/tiny label scale jumps.
- [x] Homepage sections stack and align cleanly across desktop (`1280px`) and mobile (`375px`).

**Verification:**
- [x] Tests pass: `php artisan test --filter=FrontendStorefrontTest`
- [x] Manual check: Inspect rendered markup and CSS rules for zero color-palette regressions and responsive grid breakpoints.

**Dependencies:** Task 6

**Files likely touched:**
- `resources/views/layouts/app.blade.php`
- `public/css/storefront.css`
- `public/css/home.css`
- `resources/views/home.blade.php`

**Estimated scope:** Medium (4 files)

---

## Task 9: Catalog, PC Builder, Performance Calculator & Cart/Checkout Typesetting Overhaul
**Description:**
Add dedicated `public/css/catalog.css` and refine typesetting, card spacing, form alignment, and inline-style cleanup across `catalog/index.blade.php`, `catalog/show.blade.php`, `builder/index.blade.php`, `calculator/index.blade.php`, `cart/index.blade.php`, and `checkout/index.blade.php` using the shared modular type scale and CSS variables.

**Acceptance criteria:**
- [x] Catalog grid, component detail card, PC Builder slots/modal, Performance Calculator, Shopping Cart, and Checkout share consistent heading sizes, body copy rhythm, and button/link hierarchy.
- [x] Clashing hardcoded `#fff` and `rgba(34,197,94,...)` inline overrides in those views are replaced with clean CSS classes using `storefront.css` variables.

**Verification:**
- [x] Tests pass: `php artisan test --filter=CartAndCatalogTest` and `php artisan test --filter=OrderCheckoutTest`

**Dependencies:** Task 5, Task 8

**Files likely touched:**
- `public/css/catalog.css`
- `resources/views/catalog/index.blade.php` & `resources/views/catalog/show.blade.php`
- `resources/views/builder/index.blade.php`
- `resources/views/calculator/index.blade.php`
- `resources/views/cart/index.blade.php` & `resources/views/checkout/index.blade.php`

**Estimated scope:** Medium (5 logical groups; keep each edit surgical)

---

## Task 10: Order Tracking, Customer Account, Auth & Contact Typesetting + Full End-to-End Verification
**Description:**
Align typography, inline style cleanup, and responsive card layout across `orders/track.blade.php`, `orders/index.blade.php`, `customer/*`, `auth/login.blade.php`, `auth/register.blade.php`, and `contact.blade.php`, then run full database re-seed and the complete PHPUnit test suite to verify everything works end-to-end.

**Acceptance criteria:**
- [x] Order tracking, My Orders, Warranties, Support Tickets, Login/Register, and Contact pages match the unified Storefront modular type scale and spacing.
- [x] Full `php artisan migrate:fresh --seed` and affected feature test suites run cleanly after the final edit with zero failures.

**Verification:**
- [x] `php artisan migrate:fresh --seed` succeeds
- [x] Storefront, Cart/Catalog, OrderCheckout, InventorySupply, RoleAccess, CompatibilityEngine, Auth, and WarrantyTechSupport suites pass 100%

**Dependencies:** Task 8, Task 9

**Files likely touched:**
- `resources/views/orders/track.blade.php`
- `resources/views/orders/index.blade.php`
- `resources/views/auth/login.blade.php`
- `resources/views/auth/register.blade.php`
- `resources/views/contact.blade.php`

**Estimated scope:** Medium (5 files)

---

## Checkpoint: Complete (`storefront-retail-overhaul`)
- [x] All acceptance criteria in `SPEC-storefront-retail-overhaul.md` met
- [x] `php artisan migrate:fresh --seed` succeeds and all targeted feature/unit suites pass 100% (81/84 overall; 3 pre-existing baseline failures in untouched `FinanceCashflowTest`, `LiveChatServiceTest`, `ShoppingAssistantTest`)
- [x] Ready for final demo & review
