# Implementation Plan: `storefront-retail-overhaul`

## Overview
Deliver the `storefront-retail-overhaul` initiative defined in [SPEC-storefront-retail-overhaul.md](file:///D:/Code/Academy/MiniProject/AMCS2194_MiniProject_DFT2S2G3_Custom_PC_building_website/SPEC-storefront-retail-overhaul.md) in two strict sequential phases: **Phase 1** builds and verifies all missing retail and admin features first (component images, PC Builder slot/picker visuals, auth-gated DB shopping cart & checkout, standalone Hardware Catalog with single-part purchase + PC Builder option, 4-category Homepage prebuilds + 3 services, and `/erp/users` CRUD), and **Phase 2** executes the Storefront UI typesetting, navbar, and layout hierarchy overhaul while preserving the existing dark color palette.

## Architecture Decisions
- **Database-Backed Authenticated Cart (`cart_items`):** Store per-user cart quantities in `cart_items` (`user_id`, `product_id`, `quantity`, unique `[user_id, product_id]`) instead of ephemeral session arrays or URL query parameters. This ensures persistence across requests, enforces login/registration gating via Laravel's `auth` middleware, and works uniformly in SQLite `:memory:` tests and MySQL.
- **ERP Multipart Photo Upload + Single 'NO IMAGE' Fallback:** Store admin-uploaded product photos on a symlink-free `public_uploads` filesystem disk (`public/uploads/products/`) via `Erp\ProductController` (`create`/`store` and `edit`/`update`, including replace & remove). Any product without an uploaded photo (`image_url = null`) resolves via `Product::getResolvedImageUrlAttribute()` to `public/images/no-image.svg` displaying **"NO IMAGE"** — no fake category illustrations are seeded.
- **Dynamic Prebuild Pricing from Seeded Catalog:** Compute Homepage prebuild prices from real `Product` records in `HomeController` so displayed totals match cart/checkout sums for **Gaming**, **Local LLM build**, **Video editing**, and **Promotion build** configurations.
- **Contextual Guest Auth Prompt on Cart & Checkout:** Protect cart, builder-to-cart, and checkout routes with `auth` middleware and surface a clear login/register prompt banner on `resources/views/auth/login.blade.php` when guests are redirected from shopping actions, removing the legacy hardcoded `"Bryan Tan"` fallback bundle in `CheckoutController`.
- **Modular CSS Type Scale Preserving Existing Palette:** Keep all color tokens in `public/css/storefront.css` and replace extreme `4.5rem` vs `0.6875rem` heading/label jumps and inline neon/white overrides with a balanced modular scale (`clamp(2rem, 3.2vw, 2.875rem)` hero `h1` down to `0.8125rem` metadata).

## Dependency Graph
```
Task 1 (ERP Product Image Upload + 'NO IMAGE' Fallback)
    ├──▶ Task 2 (PC Builder Component Images)
    └──▶ Task 5 (Standalone Hardware Catalog /catalog + Single-Part Buy + Builder Option) ◀── Task 3 & Task 4

Task 3 (Auth-Gated DB Cart + Login Prompt)
    └──▶ Task 4 (Auth-Gated Checkout + Builder-to-Cart)
            ├──▶ Task 5 (Catalog Single-Part Add-to-Cart)
            └──▶ Task 6 (Homepage 4-Category Prebuilds + 3 Services)

Task 7 (Admin /erp/users Staff Accounts CRUD) [Independent in Phase 1]

[Checkpoint 1: Phase 1 Features Complete — All Feature Tests Pass]
    └──▶ Task 8 (Storefront Navbar + Modular Type Scale + Homepage Typesetting)
            ├──▶ Task 9 (Catalog, Builder, Calculator & Cart/Checkout Typesetting)
            └──▶ Task 10 (Tracking, Orders, Auth & Contact Typesetting + Final Verification)
                    └──▶ [Checkpoint 2: Phase 2 Complete & Ready for Demo]
```

## Task List

### Phase 1: Retail & Admin Features First
- [x] Task 1: ERP Product Image Upload (Create/Edit) & 'NO IMAGE' Fallback Placeholder
- [x] Task 2: PC Builder Component Images in Picker Modal & Selected Slots
- [x] Task 3: Auth-Gated Shopping Cart (`cart_items` Migration, `CartController`, Cart View & Login Prompt)
- [x] Task 4: Auth-Gated Checkout Refactor & Builder-to-Cart Wiring
- [x] Task 5: Standalone Hardware Catalog (`/catalog`) with Single-Part Buying & PC Builder Option
- [x] Task 6: Homepage Categorized Prebuilds (4 Categories) & Services Provided Section
- [x] Task 7: Admin Staff Accounts Management (`/erp/users`)

### Checkpoint: Phase 1 Features Complete
- [x] All Phase 1 feature slices implemented and verified (all 9 active unit/feature test suites pass; 3 pre-existing baseline failures noted in `FinanceCashflowTest`, `LiveChatServiceTest`, and `ShoppingAssistantTest`)

### Phase 2: Storefront UI Typesetting Overhaul & Verification
- [x] Task 8: Storefront Navbar Restructure, Modular Type Scale & Homepage Typesetting
- [x] Task 9: Catalog, PC Builder, Performance Calculator & Cart/Checkout Typesetting Overhaul
- [x] Task 10: Order Tracking, Customer Account, Auth & Contact Typesetting + Full End-to-End Verification

### Checkpoint: Complete
- [x] All acceptance criteria in `SPEC-storefront-retail-overhaul.md` met
- [x] `php artisan migrate:fresh --seed` and all 9 targeted unit/feature test suites pass 100% (81/84 overall; 3 pre-existing baseline failures in untouched `FinanceCashflowTest`, `LiveChatServiceTest`, `ShoppingAssistantTest`)

## Risks and Mitigations
| Risk | Impact | Mitigation |
|---|---|---|
| Existing feature tests (`OrderCheckoutTest`, `FrontendStorefrontTest`) expect unauthenticated guest checkout | High | Explicitly update those assertions in Task 4 to test the new guest-to-login redirect prompt and authenticated customer checkout flow. |
| Empty-cart visits to `/checkout` previously relied on a hardcoded 6-product fallback | Med | Redirect empty authenticated carts cleanly to `route('cart.index')` with an informative message; cover with a feature test. |
| Admin accidentally deletes their own account on `/erp/users` | Med | Block self-deletion in `Erp\UserController@destroy` (`$user->id === Auth::id()`) and test it in `RoleAccessTest`. |
| Windows sandbox ACL blocks `php` from reading `vendor/autoload.php` during PHPUnit runs | Low | Run `php artisan test` with `BypassSandbox: true` only when sandboxed execution fails on `vendor/autoload.php`. |
| PHP CLI lacks the `gd` extension (`fileinfo` is enabled) | Med | Use `UploadedFile::fake()->createWithContent()` with a 1x1 PNG payload instead of `UploadedFile::fake()->image()` in upload feature tests. |

## Open Questions
- None. Ready for implementation once the user approves the spec and plan.
