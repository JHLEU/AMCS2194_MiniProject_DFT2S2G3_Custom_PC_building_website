# Separate ERP Backend Access Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [x]`) syntax for tracking.

**Goal:** Isolate ERP staff authentication behind a secret-key-gated special URL (`/ops-access/{accessKey}`), restrict public storefront `/login` and `/register` strictly to `Customer` accounts, and remove all visible ERP links/redirects from the storefront.

**Architecture:** Introduce a constant-time secret-key middleware (`VerifyErpAccessKey`) and dedicated `Erp\ErpAuthController` + standalone staff login template at `/ops-access/{accessKey}`, backed by `config/erp.php` and an `erp:access-link` Artisan helper. Restrict `AuthController` on `/login` strictly to `Customer` roles with uniform error responses, remove all ERP UI links from `layouts/app.blade.php`, and return stealth `404` responses for unauthenticated direct probes to `/erp/*`.

**Tech Stack:** PHP 8.2+, Laravel 12, Blade, Plain CSS (`public/css/style.css`), PHPUnit 11 (SQLite `:memory:`).

**Spec:** `SPEC-erp-isolated-access.md`

## Global Constraints

- Laravel 12 + Blade + pure custom CSS (`public/css/style.css` / `public/css/storefront.css`) with zero npm/Vite build step required.
- `ERP_ACCESS_KEY` must be at least 16 characters (`VerifyErpAccessKey::MIN_KEY_LENGTH = 16`); empty or shorter values must fail closed with HTTP `404`.
- Public `POST /login` error copy must remain `"Invalid credentials. Please verify your username/email and password."` for non-existent users, wrong passwords, and staff accounts alike (zero role enumeration).
- Special ERP login error copy must be `"Invalid staff credentials."` for wrong passwords and `Customer` accounts alike.
- Public storefront pages (`/`, `/login`, `/register`, `/catalog`, `/builder`, `/contact`) must contain zero occurrences of `/erp`, `/ops-access`, `ERP Console`, `Staff Console`, or `Staff Portal`.
- On Windows where AppContainer sandbox ACL blocks `vendor/autoload.php`, run `php artisan test ...` outside the sandbox when needed.

## Review Focus

1. Empty or under-16-character `ERP_ACCESS_KEY` (`""` or `"short-key"`) configured in `.env`: must fail closed with HTTP `404` on `/ops-access/{any}` rather than matching an empty or weak secret (tested in Task 1).
2. Valid `Admin`, `Staff_Warehouse`, or `Staff_Tech` credentials submitted to public storefront `POST /login`: must leave the visitor unauthenticated (`assertGuest()`) and return the exact customer error string without leaking that the account is a staff user (tested in Task 2).
3. Already-authenticated `Customer` visiting `GET /ops-access/{validKey}` or submitting valid `Customer` credentials to `POST /ops-access/{validKey}`: `GET` renders the staff login gate (never redirects to `/erp`), and `POST` rejects the `Customer` credentials without granting ERP access (tested in Task 3).
4. Authenticated `Staff` user browsing public storefront `/` or `/catalog` (e.g., via ERP's `"Storefront →"` link): rendered storefront HTML still contains zero `ERP Console`, `Staff Console`, or `Staff Portal` tabs/links (tested in Task 4).
5. Authenticated `Staff` submitting `POST /erp/logout`: invalidates the session and redirects to `route('home')` (`/`), never leaving `/ops-access/{accessKey}` exposed in the browser URL bar (tested in Task 3).

## File Structure

- Create `config/erp.php` — reads `ERP_ACCESS_KEY` and minimum key length setting.
- Create `app/Http/Middleware/VerifyErpAccessKey.php` — constant-time `hash_equals()` validation of `{accessKey}` + `noindex`/`no-referrer`/`no-store` response headers.
- Create `app/Http/Controllers/Erp/ErpAuthController.php` — staff-only `showLoginForm`, `login`, and `logout` handlers.
- Create `resources/views/erp/auth/login.blade.php` — standalone dark staff login page (no storefront header/footer, no registration link).
- Create `tests/Feature/ErpIsolatedAccessTest.php` — dedicated TDD suite for secret-key gate, staff/customer auth separation, stealth `404`, header hardening, and CLI helper.
- Modify `bootstrap/app.php` — register `'erp.key'` middleware alias and return `abort(404)` in `redirectGuestsTo` for `erp` and `erp/*`.
- Modify `app/Http/Middleware/RoleMiddleware.php` — return `abort(404)` when `!Auth::check()` on ERP role-guarded routes as defense-in-depth.
- Modify `routes/console.php` — register `erp:access-link {--rotate}` Artisan command.
- Modify `.env.example` & `phpunit.xml` — document `ERP_ACCESS_KEY` for local setup and set deterministic test key (`test-erp-access-key-9f4c2e7a1b8d`).
- Modify `app/Http/Controllers/AuthController.php` — customer-only login check (`$user->isCustomer()`) with dummy `Hash::check` timing mitigation; remove `redirectBasedOnRole()` ERP branch.
- Modify `resources/views/auth/login.blade.php` — customer-only subtitle and remove `Admin`/`Warehouse`/`Tech` dev chips.
- Modify `routes/web.php` — throttle `POST /login`, add `/ops-access/{accessKey}` routes (`erp.login`, `erp.login.post`), and add `POST /erp/logout` (`erp.logout`).
- Modify `resources/views/layouts/erp.blade.php` — point ERP topbar Sign out form to `route('erp.logout')`.
- Modify `resources/views/layouts/app.blade.php` — delete `ERP Console` dropdown item and footer `Staff Console` / `Staff Portal` links.
- Modify `tests/Feature/AuthTest.php`, `tests/Feature/RoleAccessTest.php`, `tests/Feature/WarrantyTechSupportTest.php`, `tests/Feature/FinanceCashflowTest.php`, `tests/Feature/LiveChatServiceTest.php` — update legacy staff-on-`/login` and guest-on-`/erp` redirect assertions to match the isolated contract.

---

### Task 1: Secret-Key ERP Gate Middleware, Config & `erp:access-link` Command

**Files:**
- Create: `config/erp.php`
- Create: `app/Http/Middleware/VerifyErpAccessKey.php`
- Create: `tests/Feature/ErpIsolatedAccessTest.php`
- Modify: `bootstrap/app.php`
- Modify: `routes/console.php`
- Modify: `.env.example`
- Modify: `phpunit.xml`

**Interfaces:**
- Consumes: `config('erp.access_key')`, `config('erp.min_key_length')`
- Produces:
  - `config/erp.php` keys `'access_key'` (`string`) and `'min_key_length'` (`int`, default `16`)
  - `App\Http\Middleware\VerifyErpAccessKey::MIN_KEY_LENGTH = 16` and `handle(Request $request, Closure $next): Response` registered under alias `'erp.key'`
  - Artisan command `erp:access-link {--rotate}` outputting the full `/ops-access/{accessKey}` URL

- [x] **Step 1: Add deterministic `ERP_ACCESS_KEY` to `phpunit.xml` and `.env.example`**

In `phpunit.xml` inside `<php>`, add `<env name="ERP_ACCESS_KEY" value="test-erp-access-key-9f4c2e7a1b8d"/>`. In `.env.example`, append `ERP_ACCESS_KEY=local-dev-erp-access-key-9f4c2e7a`.

- [x] **Step 2: Write the failing test in `tests/Feature/ErpIsolatedAccessTest.php`**

```php
public function test_special_erp_link_fails_closed_on_wrong_empty_or_short_keys_and_sets_security_headers(): void
{
    $this->get('/ops-access/wrong-key-value-12345')->assertNotFound();

    config(['erp.access_key' => '']);
    $this->get('/ops-access/test-erp-access-key-9f4c2e7a1b8d')->assertNotFound();

    config(['erp.access_key' => 'short-key']);
    $this->get('/ops-access/short-key')->assertNotFound();

    config(['erp.access_key' => 'test-erp-access-key-9f4c2e7a1b8d']);
    $response = $this->get('/ops-access/test-erp-access-key-9f4c2e7a1b8d');
    $response->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive')
        ->assertHeader('Referrer-Policy', 'no-referrer');
    $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));

    $this->artisan('erp:access-link')
        ->expectsOutputToContain('/ops-access/test-erp-access-key-9f4c2e7a1b8d')
        ->assertSuccessful();
}
```

- [x] **Step 3: Run test to verify it fails**

Run: `php artisan test --filter=ErpIsolatedAccessTest`
Expected: FAIL with `404` on the valid key / missing route or missing config.

- [x] **Step 4: Create `config/erp.php` and `app/Http/Middleware/VerifyErpAccessKey.php`, register `'erp.key'` in `bootstrap/app.php`, and add `erp:access-link` in `routes/console.php`**

- `config/erp.php`: return `['access_key' => (string) env('ERP_ACCESS_KEY', ''), 'min_key_length' => 16]`.
- `VerifyErpAccessKey::handle(Request $request, Closure $next): Response`: read `$expected = (string) config('erp.access_key', '')` and `$provided = (string) $request->route('accessKey', '')`. If `strlen($expected) < self::MIN_KEY_LENGTH || ! hash_equals($expected, $provided)`, call `abort(404)`. Otherwise pass to `$next($request)` and set `X-Robots-Tag: noindex, nofollow, noarchive`, `Referrer-Policy: no-referrer`, and `Cache-Control: no-store, no-cache, must-revalidate, max-age=0`.
- `bootstrap/app.php`: register `'erp.key' => \App\Http\Middleware\VerifyErpAccessKey::class` in `$middleware->alias([...])`.
- `routes/console.php`: register `Artisan::command('erp:access-link {--rotate}', ...)` which generates a 32-char `Str::random(32)` key in `.env` when `--rotate` is passed (or when empty), and prints `route('erp.login', ['accessKey' => $key])`.
- Note: Do not wire the final view yet unless needed for Task 1's `assertOk()` — either add a minimal route stub returning `200` on `GET /ops-access/{accessKey}` in Task 1 or wire `ErpAuthController` right in Task 3; to keep Task 1 independently testable, temporarily bind `GET /ops-access/{accessKey}` (`middleware('erp.key')`) to `response('ERP Gate Ready', 200)` in `routes/web.php` (replaced by `ErpAuthController` in Task 3).

- [x] **Step 5: Run test to verify it passes**

Run: `php artisan test --filter=ErpIsolatedAccessTest`
Expected: PASS (1 passed).

- [x] **Step 6: Commit**

```bash
git add config/erp.php app/Http/Middleware/VerifyErpAccessKey.php bootstrap/app.php routes/console.php routes/web.php .env.example phpunit.xml tests/Feature/ErpIsolatedAccessTest.php
git commit -m "feat: add constant-time secret key gate middleware and erp:access-link command"
```

---

### Task 2: Restrict Storefront `/login` & `/register` Strictly to `Customer` Accounts

**Files:**
- Modify: `app/Http/Controllers/AuthController.php`
- Modify: `resources/views/auth/login.blade.php`
- Modify: `routes/web.php`
- Modify: `tests/Feature/AuthTest.php`
- Modify: `tests/Feature/ErpIsolatedAccessTest.php`

**Interfaces:**
- Consumes: `User::isCustomer()`, `Auth::attempt()`, `Hash::check()`
- Produces:
  - `AuthController::login(Request $request): RedirectResponse` — authenticates `Customer` accounts only, runs constant-time dummy hash check when credentials do not belong to a `Customer`, redirects to `intended(route('home'))`
  - `AuthController::showLoginForm(): View|RedirectResponse` — redirects authenticated `Customer` to `route('home')` (never to `erp.dashboard`)
  - Customer-only `resources/views/auth/login.blade.php` without staff wording or staff quick-login chips

- [x] **Step 1: Write the failing tests in `tests/Feature/ErpIsolatedAccessTest.php` and update `tests/Feature/AuthTest.php`**

In `ErpIsolatedAccessTest.php`:
```php
public function test_storefront_login_rejects_all_staff_roles_with_uniform_error_and_hides_staff_chips(): void
{
    $this->get(route('login'))
        ->assertOk()
        ->assertDontSee('admin@custompc.local')
        ->assertDontSee('warehouse@custompc.local')
        ->assertDontSee('tech@custompc.local')
        ->assertDontSee('staff operations portal');

    foreach (['admin@custompc.local', 'warehouse@custompc.local', 'tech@custompc.local'] as $staffEmail) {
        $response = $this->post(route('login.post'), [
            'login'    => $staffEmail,
            'password' => 'password123',
        ]);

        $response->assertSessionHasErrors([
            'login' => 'Invalid credentials. Please verify your username/email and password.',
        ]);
        $this->assertGuest();
    }
}
```
In `tests/Feature/AuthTest.php`, remove/replace `test_admin_can_login_with_email_and_redirects_to_erp` and `test_staff_can_login_with_username_and_redirects_to_erp` with `test_staff_cannot_login_through_customer_storefront_login()` asserting `assertGuest()` and uniform `login` validation error.

- [x] **Step 2: Run tests to verify they fail**

Run: `php artisan test --filter="ErpIsolatedAccessTest|AuthTest"`
Expected: FAIL because `AuthController::login()` currently authenticates staff accounts and `login.blade.php` still shows staff dev chips.

- [x] **Step 3: Implement customer-only auth in `AuthController.php`, update `login.blade.php`, and throttle `POST /login` in `routes/web.php`**

- In `AuthController::login(Request $request): RedirectResponse`:
  - Look up `$user = User::with('role')->where($field, $credentials['login'])->first();`.
  - If `! $user || ! $user->isCustomer()`: call `Hash::check($credentials['password'], '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi')` to equalize response timing and return `back()->withErrors(['login' => 'Invalid credentials. Please verify your username/email and password.'])->onlyInput('login')`.
  - Otherwise call `Auth::attempt([...], $request->boolean('remember'))`; on success regenerate session and return `redirect()->intended(route('home'))`.
- In `AuthController::showLoginForm()` and `showRegisterForm()`: if `Auth::check()`, redirect to `route('home')` (removing `redirectBasedOnRole()`).
- In `resources/views/auth/login.blade.php`: change subtitle to `"Sign in to manage your shopping cart, builds, and order tracking"` and remove the `Admin`, `Warehouse`, and `Tech` buttons from the dev helper block (leaving only `Customer`).
- In `routes/web.php`: add `->middleware('throttle:10,1,storefront-login')` to `POST /login`.

- [x] **Step 4: Run tests to verify they pass**

Run: `php artisan test --filter="ErpIsolatedAccessTest|AuthTest"`
Expected: PASS.

- [x] **Step 5: Commit**

```bash
git add app/Http/Controllers/AuthController.php resources/views/auth/login.blade.php routes/web.php tests/Feature/AuthTest.php tests/Feature/ErpIsolatedAccessTest.php
git commit -m "feat: restrict storefront login strictly to customer accounts"
```

---

### Task 3: Special-Link Staff Portal (`/ops-access/{accessKey}`) & ERP Logout (`/erp/logout`)

**Files:**
- Create: `app/Http/Controllers/Erp/ErpAuthController.php`
- Create: `resources/views/erp/auth/login.blade.php`
- Modify: `routes/web.php`
- Modify: `resources/views/layouts/erp.blade.php`
- Modify: `tests/Feature/ErpIsolatedAccessTest.php`

**Interfaces:**
- Consumes: `'erp.key'` middleware (`VerifyErpAccessKey`), `User::isStaff()`, `RoleMiddleware`
- Produces:
  - `App\Http\Controllers\Erp\ErpAuthController::showLoginForm(): View|RedirectResponse`
  - `App\Http\Controllers\Erp\ErpAuthController::login(Request $request): RedirectResponse`
  - `App\Http\Controllers\Erp\ErpAuthController::logout(Request $request): RedirectResponse`
  - Named routes: `erp.login` (`GET /ops-access/{accessKey}`), `erp.login.post` (`POST /ops-access/{accessKey}`), `erp.logout` (`POST /erp/logout`)

- [x] **Step 1: Write the failing tests in `tests/Feature/ErpIsolatedAccessTest.php`**

```php
public function test_staff_can_login_via_special_link_customer_is_rejected_and_erp_logout_redirects_home(): void
{
    $key = 'test-erp-access-key-9f4c2e7a1b8d';
    $loginUrl = "/ops-access/{$key}";

    // Authenticated customer visiting the special link sees the staff login gate (never redirected to /erp)
    $customer = User::where('email', 'customer@custompc.local')->firstOrFail();
    $this->actingAs($customer)->get($loginUrl)->assertOk()->assertSee('Operations Portal');

    // Customer credentials rejected on staff login POST
    $this->post($loginUrl, [
        'login'    => 'customer@custompc.local',
        'password' => 'password123',
    ])->assertSessionHasErrors(['login' => 'Invalid staff credentials.']);

    // Admin logs in with email and lands on ERP dashboard
    $this->post($loginUrl, [
        'login'    => 'admin@custompc.local',
        'password' => 'password123',
    ])->assertRedirect(route('erp.dashboard'));
    $this->assertAuthenticated();

    // ERP logout clears session and lands on storefront home (not /ops-access)
    $this->post(route('erp.logout'))->assertRedirect(route('home'));
    $this->assertGuest();

    // Warehouse staff logs in with username
    $this->post($loginUrl, [
        'login'    => 'warehouse_staff',
        'password' => 'password123',
    ])->assertRedirect(route('erp.dashboard'));
}

public function test_special_erp_login_is_rate_limited_after_five_attempts(): void
{
    $loginUrl = '/ops-access/test-erp-access-key-9f4c2e7a1b8d';

    for ($i = 0; $i < 5; $i++) {
        $this->post($loginUrl, [
            'login'    => 'admin@custompc.local',
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('login');
    }

    $this->post($loginUrl, [
        'login'    => 'admin@custompc.local',
        'password' => 'wrong-password',
    ])->assertStatus(429);
}
```

- [x] **Step 2: Run tests to verify they fail**

Run: `php artisan test --filter=ErpIsolatedAccessTest`
Expected: FAIL with missing route `erp.logout` / unimplemented staff login controller.

- [x] **Step 3: Implement `ErpAuthController`, create `resources/views/erp/auth/login.blade.php`, wire routes in `routes/web.php`, and update `layouts/erp.blade.php`**

- `ErpAuthController`:
  - `showLoginForm()`: if `Auth::check() && Auth::user()->isStaff()`, return `redirect()->route('erp.dashboard')`; otherwise return `view('erp.auth.login')`. (Do **not** attach `guest` middleware to `/ops-access/{accessKey}` so logged-in customers are never auto-redirected past the staff login screen.)
  - `login(Request $request)`: validate `'login' => ['required', 'string']` and `'password' => ['required', 'string']`. Resolve `$field` (`email` vs `username`), load `$user = User::with('role')->where($field, $credentials['login'])->first()`. If `! $user || ! $user->isStaff()`, run dummy `Hash::check` and return `back()->withErrors(['login' => 'Invalid staff credentials.'])->onlyInput('login')`. Otherwise log out any existing non-staff session first if present, run `Auth::attempt([...], false)` (no remember-me for staff), regenerate session, and return `redirect()->intended(route('erp.dashboard'))`.
  - `logout(Request $request)`: `Auth::logout()`, invalidate session, regenerate token, return `redirect()->route('home')`.
- `resources/views/erp/auth/login.blade.php`: standalone HTML document loading `public/css/style.css` (not extending `layouts.app`), posting to `route('erp.login.post', ['accessKey' => request()->route('accessKey')])`, displaying `"Operations Portal"` with zero registration or storefront account links.
- `routes/web.php`:
  - Replace the Task 1 stub with `Route::middleware('erp.key')->prefix('ops-access/{accessKey}')->group(...)`: `GET /` → `[ErpAuthController::class, 'showLoginForm']` (`name('erp.login')`), `POST /` → `[ErpAuthController::class, 'login']` (`middleware('throttle:5,1,erp-login')`, `name('erp.login.post')`).
  - Inside `Route::prefix('erp')->name('erp.')->middleware(['auth', 'role:staff'])->group(...)`, add `Route::post('/logout', [ErpAuthController::class, 'logout'])->name('logout');`.
- `resources/views/layouts/erp.blade.php`: change Sign out `<form action="{{ route('logout') }}">` to `action="{{ route('erp.logout') }}"`.

- [x] **Step 4: Run tests to verify they pass**

Run: `php artisan test --filter=ErpIsolatedAccessTest`
Expected: PASS.

- [x] **Step 5: Commit**

```bash
git add app/Http/Controllers/Erp/ErpAuthController.php resources/views/erp/auth/login.blade.php resources/views/layouts/erp.blade.php routes/web.php tests/Feature/ErpIsolatedAccessTest.php
git commit -m "feat: add secret-key staff portal login and dedicated ERP logout"
```

---

### Task 4: Stealth `404` on Unauthenticated `/erp/*` & Complete Storefront ERP Link Removal

**Files:**
- Modify: `bootstrap/app.php`
- Modify: `app/Http/Middleware/RoleMiddleware.php`
- Modify: `resources/views/layouts/app.blade.php`
- Modify: `tests/Feature/ErpIsolatedAccessTest.php`
- Modify: `tests/Feature/RoleAccessTest.php`
- Modify: `tests/Feature/WarrantyTechSupportTest.php`
- Modify: `tests/Feature/FinanceCashflowTest.php`
- Modify: `tests/Feature/LiveChatServiceTest.php`

**Interfaces:**
- Consumes: `Request::is('erp', 'erp/*')`, `RoleMiddleware::handle()`
- Produces:
  - Stealth `404` for all unauthenticated `/erp` and `/erp/*` requests (never disclosing `/login` or `/ops-access`)
  - Clean `resources/views/layouts/app.blade.php` with zero `ERP Console`, `Staff Console`, or `Staff Portal` links

- [x] **Step 1: Write the failing tests in `tests/Feature/ErpIsolatedAccessTest.php` and update legacy guest-to-login ERP assertions**

In `ErpIsolatedAccessTest.php`:
```php
public function test_unauthenticated_erp_requests_return_stealth_404_and_customer_receives_403(): void
{
    foreach (['/erp', '/erp/orders', '/erp/users', '/erp/finance'] as $erpUrl) {
        $this->get($erpUrl)->assertNotFound();
    }

    $customer = User::where('email', 'customer@custompc.local')->firstOrFail();
    $this->actingAs($customer)->get('/erp')->assertStatus(403);
}

public function test_storefront_never_exposes_erp_links_to_guests_customers_or_staff(): void
{
    $admin = User::where('email', 'admin@custompc.local')->firstOrFail();
    $customer = User::where('email', 'customer@custompc.local')->firstOrFail();
    $publicRoutes = [route('home'), route('catalog.index'), route('builder.index'), route('contact')];

    foreach ([null, $customer, $admin] as $actor) {
        if ($actor) {
            $this->actingAs($actor);
        }

        foreach ($publicRoutes as $url) {
            $this->get($url)
                ->assertOk()
                ->assertDontSee('ERP Console')
                ->assertDontSee('Staff Console')
                ->assertDontSee('Staff Portal')
                ->assertDontSee('/ops-access')
                ->assertDontSee(route('erp.dashboard'), false);
        }
    }
}
```
Update the 4 legacy guest-on-`/erp` tests in `RoleAccessTest.php` (`test_guest_is_redirected_to_login_when_accessing_erp`), `WarrantyTechSupportTest.php` (`line 201`), `FinanceCashflowTest.php` (`line 139`), and `LiveChatServiceTest.php` (`line 199`) from `assertRedirect(route('login'))` to `assertNotFound()`.

- [x] **Step 2: Run tests to verify they fail**

Run: `php artisan test --filter="ErpIsolatedAccessTest|RoleAccessTest"`
Expected: FAIL because unauthenticated `/erp` currently redirects (`302`) to `route('login')` and `layouts/app.blade.php` still renders `ERP Console`, `Staff Console`, and `Staff Portal`.

- [x] **Step 3: Implement stealth `404` and remove storefront ERP links**

- In `bootstrap/app.php` inside `$middleware->redirectGuestsTo(...)`:
  ```php
  if ($request->is('erp', 'erp/*')) {
      abort(404);
  }
  ```
- In `app/Http/Middleware/RoleMiddleware.php`: replace `return redirect()->guest(route('login'));` with `abort(404);`.
- In `resources/views/layouts/app.blade.php`:
  - Remove the `@if(Auth::user()->isStaff()) ... ERP Console ... @endif` dropdown item (lines 58–64).
  - Remove the footer right-side `@auth ... Staff Console ... @else ... Staff Portal → ... @endauth` links (lines 160–172), leaving only clean copyright/brand text.

- [x] **Step 4: Run all affected suites to verify everything passes**

Run: `php artisan test --filter="ErpIsolatedAccessTest|AuthTest|RoleAccessTest|WarrantyTechSupportTest|CompatibilityEngineTest|CartAndCatalogTest|FrontendStorefrontTest|InventorySupplyTest|OrderCheckoutTest"`
Expected: PASS (100% pass across all targeted suites).

- [x] **Step 5: Commit**

```bash
git add bootstrap/app.php app/Http/Middleware/RoleMiddleware.php resources/views/layouts/app.blade.php tests/Feature/ErpIsolatedAccessTest.php tests/Feature/RoleAccessTest.php tests/Feature/WarrantyTechSupportTest.php tests/Feature/FinanceCashflowTest.php tests/Feature/LiveChatServiceTest.php
git commit -m "feat: hide ERP links from storefront and return 404 on unauthenticated ERP probes"
```
