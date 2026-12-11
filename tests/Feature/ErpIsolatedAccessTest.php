<?php

namespace Tests\Feature;

use App\Http\Middleware\VerifyErpAccessKey;
use App\Models\User;
use Database\Seeders\RoleAndUserSeeder;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class ErpIsolatedAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndUserSeeder::class);
    }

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

        $tempEnv = storage_path('framework/testing/erp-rotate-test.env');
        File::ensureDirectoryExists(dirname($tempEnv));
        File::put($tempEnv, "APP_NAME=GOPC\nERP_ACCESS_KEY=old-key-value-1234567890\n");

        try {
            $this->artisan('erp:access-link', [
                '--rotate' => true,
                '--env-file' => $tempEnv,
            ])->assertSuccessful();

            $updated = File::get($tempEnv);
            $this->assertDoesNotMatchRegularExpression('/old-key-value-1234567890/', $updated);
            $this->assertMatchesRegularExpression('/^ERP_ACCESS_KEY=[A-Za-z0-9]{32}$/m', $updated);
        } finally {
            File::delete($tempEnv);
            config(['erp.access_key' => 'test-erp-access-key-9f4c2e7a1b8d']);
        }
    }

    public function test_storefront_login_rejects_all_staff_roles_with_uniform_error_and_hides_staff_chips(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertDontSee('admin@custompc.local')
            ->assertDontSee('warehouse@custompc.local')
            ->assertDontSee('tech@custompc.local')
            ->assertDontSee('staff operations portal');

        foreach (['admin@custompc.local', 'warehouse@custompc.local', 'tech@custompc.local', 'finance@custompc.local', 'admin', 'warehouse_staff', 'tech_staff', 'finance_staff'] as $staffLogin) {
            $response = $this->post(route('login.post'), [
                'login'    => $staffLogin,
                'password' => 'password123',
            ]);

            $response->assertSessionHasErrors([
                'login' => 'Invalid credentials. Please verify your username/email and password.',
            ]);
            $this->assertGuest();
        }
    }

    public function test_staff_can_login_via_special_link_customer_is_rejected_and_erp_logout_redirects_home(): void
    {
        $loginUrl = '/ops-access/test-erp-access-key-9f4c2e7a1b8d';

        // Authenticated customer sees the staff gate (never redirected to /erp)
        $customer = User::where('email', 'customer@custompc.local')->firstOrFail();
        $this->actingAs($customer)->get($loginUrl)
            ->assertOk()
            ->assertSee('Operations Portal')
            ->assertDontSee('Register account')
            ->assertDontSee('Storefront');

        // Customer credentials are rejected on the staff login POST
        $this->post($loginUrl, [
            'login'    => 'customer@custompc.local',
            'password' => 'password123',
        ])->assertSessionHasErrors(['login' => 'Invalid staff credentials.']);
        $this->get('/erp')->assertStatus(403);

        // Admin logs in by email, lands on ERP dashboard, no remember-me cookie
        $this->post($loginUrl, [
            'login'    => 'admin@custompc.local',
            'password' => 'password123',
            'remember' => '1',
        ])->assertRedirect(route('erp.dashboard'))
            ->assertCookieMissing(Auth::guard()->getRecallerName());
        $this->assertAuthenticatedAs(User::where('email', 'admin@custompc.local')->first());

        // Already-authenticated staff skip the gate
        $this->get($loginUrl)->assertRedirect(route('erp.dashboard'));

        // ERP logout clears the session and lands on storefront home
        $this->post(route('erp.logout'))->assertRedirect(route('home'));
        $this->assertGuest();

        // Warehouse staff logs in with username
        $this->post($loginUrl, [
            'login'    => 'warehouse_staff',
            'password' => 'password123',
        ])->assertRedirect(route('erp.dashboard'));
        $this->assertAuthenticated();

        $this->post(route('erp.logout'))->assertRedirect(route('home'));
        $this->assertGuest();

        // Finance staff logs in with username
        $this->post($loginUrl, [
            'login'    => 'finance_staff',
            'password' => 'password123',
        ])->assertRedirect(route('erp.dashboard'));
        $this->assertAuthenticatedAs(User::where('email', 'finance@custompc.local')->first());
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

    public function test_unauthenticated_erp_requests_return_stealth_404_and_customer_receives_403(): void
    {
        foreach (['/erp', '/erp/dashboard', '/erp/orders', '/erp/users', '/erp/finance', '/erp/products'] as $erpUrl) {
            $this->get($erpUrl)->assertNotFound();
        }
        $this->post('/erp/logout')->assertNotFound();

        $customer = User::where('email', 'customer@custompc.local')->firstOrFail();
        $this->actingAs($customer)->get('/erp')->assertStatus(403);
    }

    public function test_storefront_never_exposes_erp_links_to_guests_customers_or_staff(): void
    {
        $admin = User::where('email', 'admin@custompc.local')->firstOrFail();
        $customer = User::where('email', 'customer@custompc.local')->firstOrFail();
        $publicRoutes = [
            route('home'),
            route('catalog.index'),
            route('builder.index'),
            route('calculator.index'),
            route('orders.track'),
            route('contact'),
        ];

        foreach ([null, $customer, $admin] as $actor) {
            $urls = $publicRoutes;

            if ($actor) {
                $this->actingAs($actor);
            } else {
                $urls = array_merge($urls, [route('login'), route('register')]);
            }

            foreach ($urls as $url) {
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

    public function test_env_example_does_not_ship_an_active_erp_access_key(): void
    {
        $contents = File::get(base_path('.env.example'));
        $this->assertSame(1, preg_match('/^ERP_ACCESS_KEY=(.*)$/m', $contents, $matches));
        $this->assertLessThan(VerifyErpAccessKey::MIN_KEY_LENGTH, strlen(trim($matches[1])));
    }

    public function test_login_throttles_isolate_accounts_and_forwarded_client_ips_behind_local_tunnel(): void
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

        // Different staff account on the same IP is not locked out
        $this->post($loginUrl, [
            'login'    => 'warehouse_staff',
            'password' => 'password123',
        ])->assertRedirect(route('erp.dashboard'));
        Auth::logout();

        // Storefront login behind local proxy (127.0.0.1) distinguishes clients by X-Forwarded-For
        for ($i = 0; $i < 10; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
                ->withHeaders(['X-Forwarded-For' => '203.0.113.10'])
                ->post(route('login.post'), [
                    'login'    => 'customer@custompc.local',
                    'password' => 'wrong-password',
                ])->assertSessionHasErrors('login');
        }

        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
            ->withHeaders(['X-Forwarded-For' => '203.0.113.10'])
            ->post(route('login.post'), [
                'login'    => 'customer@custompc.local',
                'password' => 'wrong-password',
            ])->assertStatus(429);

        // Second visitor behind the same local tunnel is not locked out
        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
            ->withHeaders(['X-Forwarded-For' => '203.0.113.20'])
            ->post(route('login.post'), [
                'login'    => 'customer@custompc.local',
                'password' => 'password123',
            ])->assertRedirect(route('home'));
    }

    public function test_stealth_404_holds_against_method_mismatch_and_csrf_probes_in_production_mode(): void
    {
        $this->app->bind(ValidateCsrfToken::class, function ($app) {
            return new class($app, $app->make('encrypter')) extends ValidateCsrfToken
            {
                protected function runningUnitTests(): bool
                {
                    return false;
                }
            };
        });

        $getLogout = $this->get('/erp/logout');
        $getLogout->assertNotFound();
        $this->assertFalse($getLogout->headers->has('Allow'));

        $deleteWrongKey = $this->delete('/ops-access/wrong-key-value-12345');
        $deleteWrongKey->assertNotFound();
        $this->assertFalse($deleteWrongKey->headers->has('Allow'));

        $this->post('/erp/logout')->assertNotFound();
        $this->post('/ops-access/wrong-key-value-12345')->assertNotFound();

        // Valid secret key POST without CSRF token still enforces CSRF (419)
        $this->post('/ops-access/test-erp-access-key-9f4c2e7a1b8d', [
            'login'    => 'admin@custompc.local',
            'password' => 'password123',
        ])->assertStatus(419);
    }
}
