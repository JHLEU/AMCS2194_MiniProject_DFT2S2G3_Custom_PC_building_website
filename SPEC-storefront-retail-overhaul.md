# Spec: `storefront-retail-overhaul` — Storefront Retail Features & UI Typesetting Overhaul

## Assumptions
1. **Database-backed user cart:** Authenticated cart items persist in a new `cart_items` table (`user_id`, `product_id`, `quantity`, unique `[user_id, product_id]`) so signed-in carts survive sessions and work identically in SQLite `:memory:` tests and MySQL.
2. **ERP-uploaded product photos + 'NO IMAGE' placeholder:** Products only display real photos when uploaded via ERP Product Create/Edit (stored on a local `public_uploads` disk at `public/uploads/products/` so no Windows `storage:link` symlink is required). Any product with `image_url = null` (including freshly seeded products until staff upload photos) resolves to a single `/images/no-image.svg` placeholder clearly reading **"NO IMAGE"**.
3. **Updated guest-checkout test expectations:** Existing guest checkout assertions in `OrderCheckoutTest` and `FrontendStorefrontTest` will be updated to reflect the new intentional auth gate (asserting guest redirect to `/login` with a register/login prompt + authenticated customer checkout success).
4. **Dynamic DB prebuild pricing:** Homepage prebuilds compute their prices dynamically from real seeded `Product` rows in `InventorySupplySeeder` so displayed prices always match cart and checkout totals.

---

## Objective
Turn the merged Custom PC & ERP storefront from a bare coursework skeleton into a cohesive retail PC shop in two sequential phases:

### Phase 1 — Missing Retail & Admin Features First
1. **ERP Product Photo Upload & 'NO IMAGE' Fallback Across Catalog & Builder:**
   - ERP Product Create/Edit (`Erp\ProductController` + `erp/products/{create,edit}.blade.php`) supports multipart photo upload (plus preview, replace, and remove on edit).
   - Every hardware component displays its uploaded photo in the standalone Hardware Catalog, PC Builder picker modal, and PC Builder selected slot cards (explicitly including **GPU**, **Motherboard**, **RAM**, and **Cooling**, plus CPU, Storage, PSU, Case), or displays a clean **'NO IMAGE'** placeholder when no photo has been uploaded.
2. **Standalone Hardware Catalog (`/catalog`) & Builder Option:**
   - Customers can browse all hardware components independently from PC Builder, filter by category, search by brand/model/specs, sort by price/rating/featured, inspect component details (`/catalog/{product}`), and purchase single components.
   - PC Builder (`/builder`) is prominently surfaced as an option inside the Hardware Catalog.
3. **Login/Register-Gated Shopping Cart & Checkout:**
   - Guests can browse the Homepage, Hardware Catalog, Component Details, Performance Calculator, and PC Builder freely.
   - Clicking the Shopping Cart tab, adding any single component/prebuild/custom build to cart, or accessing Checkout redirects guests to sign in or register first with a clear prompt banner.
   - Eliminates the hardcoded `"Bryan Tan"` fallback bundle in `CheckoutController`; authenticated checkout reads the signed-in user's `cart_items`, pre-fills `Auth::user()` contact info, and clears `cart_items` upon order creation.
4. **Homepage Prebuilds & Services Provided:**
   - Prebuilds section titled *"Don't know what to build? Look at our prebuilds for your needs"*, categorized into **Gaming**, **Local LLM build**, **Video editing**, and **Promotion build**, each allowing one-click customization in PC Builder or direct add-to-cart.
   - Dedicated **Services Provided** section highlighting **24h thermal stress test**, **Expert cable management**, and **Warranty**.
5. **Working Admin Staff Accounts (`/erp/users`):**
   - Replace the plain-text closure in `routes/web.php` with `Erp\UserController` and `resources/views/erp/users/index.blade.php` supporting Admin listing, creation, role/profile editing, and deletion (with self-delete protection).

### Phase 2 — Storefront UI Typesetting Overhaul
1. Preserve the current dark color palette in `public/css/storefront.css`.
2. Restructure the top storefront navbar (`Home | Hardware Catalog | Performance Calculator | Track Order | Contact` + auth-aware `Shopping Cart` action).
3. Establish a disciplined modular type scale and spacing rhythm across all customer-facing views, removing clashing inline styles (`#fff`, `rgba(34,197,94,...)`, tiny `0.6875rem` labels next to oversized `4.5rem` headings).

---

## Tech Stack
- **Backend:** PHP 8.2+, Laravel 12, Eloquent ORM
- **Database:** SQLite (`:memory:` in PHPUnit, local DB) / MySQL / MariaDB
- **Views & Assets:** Blade templates, pure custom CSS (`public/css/style.css`, `public/css/storefront.css`, `public/css/home.css`, `public/css/catalog.css`), Vanilla JS + jQuery 3.7.1 (`public/js/builder.js`) — zero npm/Vite compile step required
- **Testing:** PHPUnit 11 (`tests/Feature/*`)

---

## Commands
- **Reset & Seed Database:** `php artisan migrate:fresh --seed`
- **Run Full Test Suite:** `php artisan test`
- **Run Focused Feature Tests:** `php artisan test --filter=CartAndCatalogTest`
- **Run Local Dev Server:** `php artisan serve`

---

## Project Structure & Technical Contracts

### 1. Database Schema
- `products.image_url` (`VARCHAR(500) NULL`): Already present in `database/migrations/2026_11_06_000002_create_products_table.php` and `App\Models\Product::$fillable`.
- New migration `database/migrations/2026_12_11_000001_create_cart_items_table.php`:
  - `id` (primary key)
  - `user_id` (`foreignId('user_id')->constrained('users')->cascadeOnDelete()`)
  - `product_id` (`foreignId('product_id')->constrained('products')->cascadeOnDelete()`)
  - `quantity` (`unsignedInteger('quantity')->default(1)`)
  - `timestamps`
  - `unique(['user_id', 'product_id'])`

### 2. Models
- `App\Models\Product`:
  - Define `public const NO_IMAGE_PATH = '/images/no-image.svg';` and `protected $appends = ['resolved_image_url'];`.
  - `getResolvedImageUrlAttribute(): string` returns `asset($this->image_url)` (or the full external URL if `http(s)://`) when `image_url` is present, and `asset(self::NO_IMAGE_PATH)` (`'NO IMAGE'` graphic) when `image_url` is `null` or empty.
- `App\Models\CartItem`:
  - `$fillable = ['user_id', 'product_id', 'quantity']`, casts `quantity => 'integer'`, belongsTo `User` and `Product`.
- `App\Models\User`:
  - `cartItems(): HasMany` relation to `CartItem`.

### 3. Routes & Controllers

#### Public Storefront Routes
- `GET /` → `HomeController@index` (`home`):
  - Renders hero, `"Don't know what to build? Look at our prebuilds for your needs"` categorized into **Gaming**, **Local LLM build**, **Video editing**, and **Promotion build**, **Services Provided** (**24h thermal stress test**, **Expert cable management**, **Warranty**), Hardware Catalog category links pointing to `route('catalog.index', ['category' => $cat->name])`, and Workshop consultation CTA.
- `GET /catalog` → `CatalogController@index` (`catalog.index`):
  - Query params: `category`, `search`, `sort` (`featured`, `price_asc`, `price_desc`, `rating`).
  - Loads products with `withStockCounts()`, passes categories & active filters, and renders `resources/views/catalog/index.blade.php` with a prominent **PC Builder** option card (`route('builder.index')`).
- `GET /catalog/{product}` → `CatalogController@show` (`catalog.show`):
  - Loads `withStockCounts()` and renders `resources/views/catalog/show.blade.php` with full component specifications, compatibility metadata, warranty info, stock availability, and Add to Cart form.
- `GET /builder` → `PcBuilderController@index` (`builder.index`):
  - Publicly accessible configurator; serializes `$catalog` with `resolved_image_url` so `public/js/builder.js` displays component thumbnails in both the component picker modal and selected slot cards.

#### Auth-Gated Cart & Checkout Routes (`middleware('auth')`)
- `GET /cart` → `CartController@index` (`cart.index`)
- `POST /cart/add` → `CartController@add` (`cart.add`):
  - Accepts either single `product_id` + `quantity` (`min:1, max:20`) OR `product_ids[]` array (for prebuilds / custom builds). Increments existing `CartItem` quantity or creates new row.
- `PATCH /cart/{cartItem}` → `CartController@update` (`cart.update`): Verifies ownership (`$cartItem->user_id === Auth::id()`), updates quantity.
- `DELETE /cart/{cartItem}` → `CartController@remove` (`cart.remove`): Verifies ownership, deletes row.
- `DELETE /cart` → `CartController@clear` (`cart.clear`): Clears authenticated user's cart.
- `POST /builder/checkout` → `PcBuilderController@buildToCart` (`builder.checkout`):
  - Protected by `auth` middleware. Validates non-empty `product_ids`, upserts them into `CartItem` for `Auth::id()`, and redirects to `route('cart.index')`.
- `GET /checkout`, `POST /checkout`, `GET /checkout/success/{order_number}` → `CheckoutController`:
  - Protected by `auth` middleware.
  - `index()`: Loads `Auth::user()->cartItems()->with('product')->get()`. If empty, redirects to `route('cart.index')` with an info/error notice (no hardcoded `"Bryan Tan"` fallback). Pre-fills customer name, phone, and email from `Auth::user()`.
  - `process()`: Validates shipping/payment inputs + cart items, creates order via `CheckoutService::createOrderFromCart()`, clears `Auth::user()->cartItems()`, and returns JSON or redirects to `checkout.success`.
  - `success()`: Verifies `$order->customer_id === Auth::id() || Auth::user()->isStaff()`, rendering receipt.

#### Guest Auth-Prompt Behavior
- When an unauthenticated visitor hits any `auth`-protected cart/checkout route (`GET /cart`, `POST /cart/add`, `POST /builder/checkout`, `GET /checkout`), Laravel's guest redirect sends them to `route('login')` with a contextual flash/session cue so `resources/views/auth/login.blade.php` renders a clear banner prompting them to **Sign in or Register** to use the Shopping Cart and Checkout.
- Storefront UI (Navbar Cart link, Catalog Add-to-Cart, Homepage Prebuild Add-to-Cart, Builder Proceed button) also indicates clearly to guests that sign-in/registration is required before adding/checking out.

#### Admin ERP Routes (`middleware(['auth', 'role:staff', 'role:Admin'])`)
- `GET /erp/users` → `Erp\UserController@index` (`erp.users.index`)
- `POST /erp/users` → `Erp\UserController@store` (`erp.users.store`)
- `PUT /erp/users/{user}` → `Erp\UserController@update` (`erp.users.update`)
- `DELETE /erp/users/{user}` → `Erp\UserController@destroy` (`erp.users.destroy`) — prevents deleting the currently authenticated Admin user.
- Configure `public_uploads` disk in `config/filesystems.php` (`root => public_path('uploads')`, `url => '/uploads'`).
- `Erp\ProductController@store` & `update`: Validate `'image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,svg', 'max:4096']` (and `'remove_image' => ['nullable', 'boolean']` on `update`), store uploaded files under `products/` on `public_uploads` (`image_url = '/uploads/' . $path`), delete superseded/removed files from `public_uploads`, and add `enctype="multipart/form-data"` + file input + current preview to `resources/views/erp/products/{create,edit}.blade.php` (plus thumbnail preview in `erp/products/index.blade.php`).

### 4. Storefront Typesetting System (Phase 2)
Preserve all color tokens in `public/css/storefront.css` (`--bg-page: #151613`, `--bg-deep: #10110f`, `--bg-card: #1c1e19`, `--primary: #a5dc94`, `--text-primary: #f1f2e9`, `--text-secondary: #c1c7b9`, `--text-muted: #a3ab9d`). Enforce a coherent modular type scale:
- **Hero `h1`:** `clamp(2rem, 3.2vw, 2.875rem)`, `line-height: 1.12`, `letter-spacing: -0.025em`, `max-width: 20ch`
- **Page `.storefront-title`:** `clamp(1.5rem, 2.4vw, 2.125rem)`, `line-height: 1.2`, `letter-spacing: -0.02em`
- **Section `h2`:** `clamp(1.25rem, 1.8vw, 1.625rem)`, `line-height: 1.25`
- **Card `h3`:** `1.0625rem`, `line-height: 1.35`, `font-weight: 600`
- **Body copy:** `0.9375rem`, `line-height: 1.6`
- **Metadata / Specs:** `0.8125rem`, `line-height: 1.45`
- **Navbar (`layouts/app.blade.php`):** `Home` | `Hardware Catalog` | `Performance Calculator` | `Track Order` | `Contact`, plus right-side `Cart` button (with item count badge when signed in) and Sign in / Register / Account menu.

---

## Code Style

### Controller & Model Validation Pattern
```php
public function add(Request $request): RedirectResponse|JsonResponse
{
    $validated = $request->validate([
        'product_id'    => ['nullable', 'integer', 'exists:products,id'],
        'quantity'      => ['nullable', 'integer', 'min:1', 'max:20'],
        'product_ids'   => ['nullable', 'array', 'min:1'],
        'product_ids.*' => ['integer', 'exists:products,id'],
    ]);

    $idsToAdd = !empty($validated['product_ids'])
        ? array_map('intval', $validated['product_ids'])
        : (isset($validated['product_id']) ? [(int) $validated['product_id']] : []);

    if ($idsToAdd === []) {
        return back()->with('error', 'Select at least one component to add to cart.');
    }

    $qty = (int) ($validated['quantity'] ?? 1);

    foreach ($idsToAdd as $productId) {
        $item = CartItem::firstOrNew([
            'user_id'    => Auth::id(),
            'product_id' => $productId,
        ]);
        $item->quantity = ($item->exists ? $item->quantity : 0) + $qty;
        $item->save();
    }

    return redirect()->route('cart.index')->with('success', 'Added to your shopping cart.');
}
```

### Semantic Storefront CSS Pattern (No Inline Neon Overrides)
```css
.storefront .catalog-card {
    display: flex;
    flex-direction: column;
    gap: 12px;
    padding: 18px;
    background: var(--bg-card);
    border: 1px solid var(--border-color);
    border-radius: var(--radius-md);
}

.storefront .catalog-card-title {
    font-size: 1.0625rem;
    font-weight: 600;
    line-height: 1.35;
    color: var(--text-primary);
}
```

---

## Testing Strategy
- **Framework:** PHPUnit 11 with `RefreshDatabase` and `DatabaseSeeder` against SQLite `:memory:` (`phpunit.xml`).
- **Feature Test Suites:**
  - `tests/Feature/CartAndCatalogTest.php` (new): Catalog browsing/filtering/detail view, PC Builder link in catalog, component `resolved_image_url` assertions, guest redirects to `/login` for `/cart`, `/cart/add`, `/builder/checkout`, `/checkout`, authenticated single-part & build cart CRUD, and checkout clearing `cart_items`.
  - `tests/Feature/FrontendStorefrontTest.php`: Updated for Homepage 4-category prebuilds, 3 services (`24h thermal stress test`, `Expert cable management`, `Warranty`), Builder component image data, and auth-gated `builder.checkout`.
  - `tests/Feature/OrderCheckoutTest.php`: Updated so guest checkout redirects to login and authenticated customer checkout creates order + reserves serials + clears cart.
  - `tests/Feature/RoleAccessTest.php`: Expanded with `/erp/users` CRUD tests (Admin create/update/delete, non-admin 403, self-delete guard).
  - `tests/Feature/InventorySupplyTest.php`: Test creating a product without an image (`image_url` is `null`, `resolved_image_url` points to `/images/no-image.svg`), uploading an image on create/edit using `Storage::fake('public_uploads')`, and removing an uploaded image to revert to `'NO IMAGE'`. *(Note: CLI PHP in this environment has `fileinfo` enabled without `gd`, so upload tests must use `UploadedFile::fake()->createWithContent('part.png', ...)` with a 1x1 PNG payload rather than `UploadedFile::fake()->image()`.)*

---

## Boundaries
- **Always:** Run `php artisan test` after each feature slice and after Phase 2 typesetting; keep SQLite & MySQL compatibility in Eloquent queries; keep custom CSS pure with zero Vite compile step required.
- **Ask first:** Changing the storefront color palette, modifying existing ERP module workflows outside `/erp/users` and `products.image_url`, or introducing external JS/CSS build dependencies.
- **Never:** Allow guest cart or guest checkout, keep hardcoded `"Bryan Tan"` checkout fallback data, delete an Admin's own active account, or weaken/skip existing tests without updating them for explicit spec changes.

---

## Success Criteria
- [ ] `/catalog` lets customers browse, filter, sort, view detail pages, and add single components to cart, with a clear option to launch `/builder`.
- [ ] ERP Product Create and Edit support uploading, replacing, and removing component photos, and `/builder` + `/catalog` display uploaded photos (for GPU, Motherboard, RAM, Cooling, and all slots) or `'NO IMAGE'` when no photo is uploaded.
- [ ] Guests attempting to open `/cart`, add to cart, or access `/checkout` are prompted to register/sign in first; authenticated users can add single parts, prebuilds, and custom builds, update/remove cart items, and check out with real cart clearing.
- [ ] Homepage `/` renders `"Don't know what to build? Look at our prebuilds for your needs"` categorized into **Gaming**, **Local LLM build**, **Video editing**, and **Promotion build**, plus **Services Provided** (**24h thermal stress test**, **Expert cable management**, **Warranty**).
- [ ] `/erp/users` provides working Admin Staff & User Management CRUD (and non-Admin roles remain blocked with 403).
- [ ] Storefront navbar and all customer views follow the unified modular typesetting scale while keeping the existing dark color palette.
- [ ] `php artisan test` passes 100% with zero failures.

---

## Open Questions
None blocking — review the Assumptions section above before approving Task 1 implementation.
