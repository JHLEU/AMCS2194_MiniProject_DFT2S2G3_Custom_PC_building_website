# Statement of Intent: Storefront Retail Features & UI Typesetting Overhaul

- **Date:** 2026-12-11
- **Status:** Confirmed

## Confirmed Statement of Intent

- **Outcome:** Implement the missing retail & admin features first — a standalone **Hardware Catalog** for buying single components (with **PC Builder** accessible as an option inside it), component images while selecting parts in **PC Builder** (GPU, Motherboard, RAM, Cooling, etc.), **login/register-gated Shopping Cart & Checkout** (prompting guests to register/sign in before adding to cart, opening Cart, or checking out), Homepage **Prebuilds** (*"Don't know what to build? Look at our prebuilds for your needs"* categorized into **Gaming**, **Local LLM build**, **Video editing**, **Promotion build**) + **Services Provided** (**24h thermal stress test**, **Expert cable management**, **Warranty**), and a working `/erp/users` Staff Accounts page — then overhaul the Storefront's typesetting and layout hierarchy and verify everything end-to-end.
- **User:** Storefront shoppers (newcomers choosing prebuilds/single parts and custom PC builders) plus AMCS2194 evaluators testing the full retail-to-ERP flow.
- **Why now:** All eight core backend/ERP modules are merged; closing these retail gaps and fixing the storefront typesetting turns the bare coursework skeleton into a cohesive PC shop before demo/submission.
- **Success:** Guests can browse prebuilds, catalog parts, and builder slots (with component photos) and are prompted to register/login whenever they try to add items to cart, open the Shopping Cart tab, or check out; signed-in users can purchase single parts, prebuilds, or custom builds cleanly; storefront typography, navbar, and page hierarchy read cleanly across pages; and `php artisan test` passes 100%.
- **Constraint:** Implement features first before the UI typesetting pass, preserve the existing dark color theme, and stick to pure Laravel Blade + custom CSS + vanilla JS/jQuery (no Vite build step required).
- **Out of scope:** Changing the color palette, redesigning the ~25 existing Staff ERP Console views (beyond finishing `/erp/users` and product image fields), guest cart/guest checkout, wishlists, or real third-party payment APIs.

---

## Key Functional & Design Decisions

### Phase 1: Retail & Admin Features First
1. **Standalone Hardware Catalog (`/catalog`):** Separated from PC Builder so customers can browse hardware components by category, search/sort, inspect full component specs, and purchase single components directly. **PC Builder (`/builder`)** is surfaced as a clear option inside the Hardware Catalog.
2. **ERP Product Photo Upload & 'NO IMAGE' Fallback in Builder/Catalog:** Add multipart product photo upload (and replace/remove on edit) to ERP Product Create & Edit (`Erp\ProductController` + `erp/products/{create,edit}.blade.php`). Display uploaded photos in the Hardware Catalog and PC Builder (picker modal + selected slots for GPU, Motherboard, RAM, Cooling, and all slots); any component without an admin-uploaded photo displays a clear **'NO IMAGE'** placeholder image.
3. **Login/Register-Gated Shopping Cart & Checkout:** Guests can browse the Homepage, Hardware Catalog, and PC Builder freely, but attempting to add any item/prebuild/build to cart, open the Shopping Cart tab, or proceed to Checkout prompts them to register/sign in first. Only authenticated users can manage cart items and place orders (eliminating the hardcoded fallback bundle in `CheckoutController`).
4. **Homepage (`/`) Entrypoint Content:**
   - Prebuilds section titled *"Don't know what to build? Look at our prebuilds for your needs"*, categorized into **Gaming**, **Local LLM build**, **Video editing**, and **Promotion build**.
   - Highlighted **Services Provided** section featuring **24h thermal stress test**, **Expert cable management**, and **Warranty**.
5. **Admin Staff Accounts (`/erp/users`):** Replace the plain-text placeholder closure in `routes/web.php` with a full Admin user management controller and Blade interface.

### Phase 2: Storefront UI Typesetting Overhaul & End-to-End Verification
1. **Preserve Color Theme:** Retain the existing dark palette defined in `public/css/storefront.css`.
2. **Navbar & IA Restructure:** Organize top storefront navigation into `Home | Hardware Catalog | Performance Calculator | Track Order | Contact` plus auth-aware `Shopping Cart` action and account controls.
3. **Modular Typesetting & Hierarchy:** Fix oversized/cramped heading scales, tiny micro-text jumps, and clashing inline style overrides across customer storefront pages using semantic CSS classes, then verify all automated tests and user flows end-to-end.
