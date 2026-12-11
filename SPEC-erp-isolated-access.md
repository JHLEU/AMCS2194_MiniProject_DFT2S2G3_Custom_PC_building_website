# Spec: `erp-isolated-access` — Isolated ERP Backend Authentication & Stealth Access

## Objective
Completely separate ERP staff authentication and backend discoverability from the public Customer Storefront:

1. **Customer-Only Storefront Auth (`/login`, `/register`)**:
   - `POST /login` (`AuthController@login`) authenticates **only** `Customer` accounts (`$user->isCustomer()`).
   - Staff credentials (`Admin`, `Staff_Warehouse`, `Staff_Tech`) submitted to `/login` must be rejected without creating an authenticated session and return the exact same generic error (`"Invalid credentials. Please verify your username/email and password."`) with a constant-time dummy hash check so staff usernames/roles cannot be enumerated.
   - `resources/views/auth/login.blade.php` removes all staff wording and all staff quick-login development chips (`Admin`, `Warehouse`, `Tech`).
2. **Zero Visible ERP Tabs or Links on Storefront**:
   - Remove the `ERP Console` item in the user dropdown and both footer links (`● Staff Console` and `Staff Portal →`) from `resources/views/layouts/app.blade.php`.
   - No public or storefront page (`/`, `/catalog`, `/builder`, `/calculator`, `/orders/track`, `/contact`, `/login`, `/register`) may render any `/erp` or `/ops-access` URL regardless of whether the visitor is a guest, customer, or staff user.
3. **Special Secret-Key ERP Login Link (`/ops-access/{accessKey}`)**:
   - Configured via `config/erp.php` (`'access_key' => env('ERP_ACCESS_KEY', '')`), enforcing a minimum length of `16` characters (`VerifyErpAccessKey::MIN_KEY_LENGTH = 16`) and constant-time comparison via `hash_equals()`. Empty, `<16`-char, or mismatched keys fail closed with HTTP `404 Not Found`.
   - Routes:
     - `GET /ops-access/{accessKey}` (`erp.login`, middleware `erp.key`): renders standalone dark staff login view `resources/views/erp/auth/login.blade.php` (does not extend `layouts.app`, carries `X-Robots-Tag: noindex, nofollow, noarchive`, `Referrer-Policy: no-referrer`, and `Cache-Control: no-store, no-cache, must-revalidate, max-age=0`). Already-authenticated staff redirect to `route('erp.dashboard')`; authenticated `Customer` users see the staff login gate (never redirected to `/erp`).
     - `POST /ops-access/{accessKey}` (`erp.login.post`, middleware `['erp.key', 'throttle:5,1,erp-login']`): authenticates **only** `$user->isStaff()` (`Admin`, `Staff_Warehouse`, `Staff_Tech`) without remember-me cookies, regenerates the session, and redirects to `intended(route('erp.dashboard'))`. Rejects `Customer` credentials with generic `"Invalid staff credentials."`.
     - `POST /erp/logout` (`erp.logout`, inside `/erp` staff middleware; wired in `resources/views/layouts/erp.blade.php`): logs out, invalidates the session, regenerates CSRF token, and redirects to `route('home')` (`/`) so the secret URL is never left in a shared browser's address bar.
   - Artisan helper command `php artisan erp:access-link {--rotate}` in `routes/console.php` prints the active `/ops-access/{accessKey}` URL for authorized administrators/evaluators and rotates `ERP_ACCESS_KEY` in `.env` (32 random hex/alphanumeric characters) when `--rotate` is passed.
4. **Stealth `/erp/*` Protection**:
   - Unauthenticated direct requests to `/erp` or `/erp/*` abort with HTTP `404 Not Found` (via `redirectGuestsTo` in `bootstrap/app.php` and `RoleMiddleware` defense-in-depth) rather than redirecting to `/login` or disclosing `/ops-access/{accessKey}`.
   - Authenticated `Customer` requests to `/erp/*` continue returning HTTP `403 Forbidden`.

---

## Tech Stack
- **Backend:** PHP 8.2+, Laravel 12, Session Auth + custom middleware (`VerifyErpAccessKey`, `RoleMiddleware`)
- **Views & CSS:** Standalone Blade (`resources/views/erp/auth/login.blade.php`) + Plain CSS (`public/css/style.css`), zero npm/Vite compile step required
- **Testing:** PHPUnit 11 (`tests/Feature/ErpIsolatedAccessTest.php` and updated auth/RBAC feature suites)

---

## Commands
- **Print active special ERP URL:** `php artisan erp:access-link`
- **Rotate secret ERP access key in `.env`:** `php artisan erp:access-link --rotate`
- **Run focused security test suite:** `php artisan test --filter=ErpIsolatedAccessTest`
- **Run all affected auth & ERP suites:** `php artisan test --filter="ErpIsolatedAccessTest|AuthTest|RoleAccessTest|WarrantyTechSupportTest|FinanceCashflowTest|LiveChatServiceTest"`

---

## Boundaries
- **Always:** Verify `{accessKey}` with `hash_equals()` after checking minimum length `16`; return uniform generic errors on both `/login` and `/ops-access/{accessKey}`; attach `noindex`/`no-referrer`/`no-store` headers on ERP login responses; run tests after every slice.
- **Ask first:** Changing the minimum key length below `16`, adding remember-me persistence to staff sessions, or exposing any ERP entry link on the storefront.
- **Never:** Leak `/ops-access/{accessKey}` in HTML, redirects, error messages, or logs; allow staff accounts to authenticate via public `/login`; allow customer accounts to authenticate via `/ops-access/{accessKey}`; or allow unauthenticated `/erp/*` probes to redirect to `/login`.

---

## Success Criteria
- [x] Public `/login` authenticates `Customer` accounts only and rejects `Admin`, `Staff_Warehouse`, and `Staff_Tech` credentials with the same generic error as invalid credentials.
- [x] Public storefront pages (`/`, `/catalog`, `/builder`, `/login`, `/register`, `/contact`) contain zero visible `/erp`, `/ops-access`, `ERP Console`, `Staff Console`, or `Staff Portal` links for guests, customers, and staff.
- [x] `/ops-access/{accessKey}` fails closed (`404`) on missing, `<16`-character, or wrong keys, throttles after 5 attempts per minute (`429`), authenticates `Staff` roles only, rejects `Customer` credentials, and emits `X-Robots-Tag`, `Referrer-Policy`, and `Cache-Control: no-store` headers.
- [x] Unauthenticated direct requests to `/erp` and `/erp/*` return `404` while authenticated `Customer` requests return `403`.
- [x] `POST /erp/logout` invalidates the staff session and redirects to `/`.
- [x] `php artisan erp:access-link` prints the active URL and `--rotate` updates `.env`.
