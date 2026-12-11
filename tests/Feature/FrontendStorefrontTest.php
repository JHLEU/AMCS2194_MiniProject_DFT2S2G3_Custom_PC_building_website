<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FrontendStorefrontTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_homepage_renders_with_featured_builds_and_hardware_catalog(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertSee('Custom gaming PCs and workstations');
        $response->assertSee("Don't know what to build? Look at our prebuilds for your needs", false);
        $response->assertSee('Gaming');
        $response->assertSee('Local LLM build');
        $response->assertSee('Video editing');
        $response->assertSee('Promotion build');
        $response->assertSee('Esports Champion Build');
        $response->assertSee('24h thermal stress test');
        $response->assertSee('Expert cable management');
        $response->assertSee('Warranty');
        $response->assertSee('Hardware catalog');
        $response->assertSee('Hardware Catalog');
        $response->assertSee(route('cart.index'), false);
        $response->assertSee(route('catalog.index', ['category' => 'GPU']), false);
        $response->assertSee(route('orders.track'));
    }

    public function test_pc_builder_loads_hardware_slots_and_catalog(): void
    {
        $gpu = Product::where('category', 'GPU')->firstOrFail();
        $gpu->update(['image_url' => '/uploads/products/sample-gpu.png']);

        $response = $this->get(route('builder.index'));

        $response->assertOk();
        $response->assertSee('Build your PC');
        $response->assertSee('Processor (CPU)');
        $response->assertSee('Motherboard');
        $response->assertSee('Memory (RAM)');
        $response->assertSee('Graphics Card (GPU)');
        $response->assertSee('Power Supply Unit (PSU)');
        $response->assertSee('Build specifications');
        $response->assertSee('item-thumb', false);
        $response->assertSee('images/no-image.svg', false);
        $response->assertSee('resolved_image_url', false);
        $response->assertSee('sample-gpu.png', false);
        $response->assertSee('id="component-picker-modal"', false);
        $response->assertSee('id="modal-hover-preview"', false);
        $response->assertSee('id="picker-preview-img"', false);
        $response->assertSee('id="summary-score-cpu"', false);
        $response->assertSee('id="summary-score-gpu"', false);
        $response->assertSee('id="summary-score-ram"', false);
        $response->assertSee('id="summary-score-storage"', false);
    }

    public function test_pc_builder_preselects_from_query_parameters(): void
    {
        $cpu = Product::where('category', 'CPU')->firstOrFail();
        $gpu = Product::where('category', 'GPU')->firstOrFail();

        $response = $this->get(route('builder.index', ['cpu_id' => $cpu->id, 'gpu_id' => $gpu->id]));

        $response->assertOk();
        $response->assertSee($cpu->name);
        $response->assertSee($gpu->name);
    }

    public function test_pc_builder_submission_requires_login_for_guests_and_adds_to_cart_for_authenticated_users(): void
    {
        $cpu = Product::where('category', 'CPU')->firstOrFail();
        $gpu = Product::where('category', 'GPU')->firstOrFail();

        // Guest attempting builder checkout is prompted to sign in/register first
        $guestResponse = $this->post(route('builder.checkout'), [
            'product_ids' => [$cpu->id, $gpu->id],
        ]);

        $guestResponse->assertRedirect(route('login'));
        $guestResponse->assertSessionHas('auth_prompt');

        // Authenticated customer adds build parts to shopping cart
        $customer = User::where('email', 'customer@custompc.local')->firstOrFail();
        $this->actingAs($customer);

        $response = $this->post(route('builder.checkout'), [
            'product_ids' => [$cpu->id, $gpu->id],
        ]);

        $response->assertRedirect(route('cart.index'));

        $cartResponse = $this->get(route('cart.index'));
        $cartResponse->assertOk();
        $cartResponse->assertSee($cpu->name);
        $cartResponse->assertSee($gpu->name);
    }

    public function test_pc_builder_empty_submission_redirects_back_with_error(): void
    {
        $customer = User::where('email', 'customer@custompc.local')->firstOrFail();
        $this->actingAs($customer);

        $response = $this->post(route('builder.checkout'), [
            'product_ids' => [],
        ]);

        $response->assertRedirect(route('builder.index'));
        $response->assertSessionHas('error');
    }

    public function test_performance_calculator_renders_and_calculates_four_parameters_via_api(): void
    {
        // 1. Calculator view
        $viewResponse = $this->get(route('calculator.index'));
        $viewResponse->assertOk();
        $viewResponse->assertSee('PC Performance Calculator');
        $viewResponse->assertSee('CPU Processing Power');
        $viewResponse->assertSee('GPU Performance');
        $viewResponse->assertSee('Memory');
        $viewResponse->assertSee('Storage');

        // 2. Evaluation API endpoint
        $cpu = Product::where('category', 'CPU')->firstOrFail();
        $gpu = Product::where('category', 'GPU')->firstOrFail();
        $ram = Product::where('category', 'RAM')->firstOrFail();
        $storage = Product::where('category', 'Storage')->firstOrFail();

        $apiResponse = $this->postJson(route('calculator.calculate'), [
            'cpu_id'     => $cpu->id,
            'gpu_id'     => $gpu->id,
            'ram_id'     => $ram->id,
            'storage_id' => $storage->id,
        ]);

        $apiResponse->assertOk()
            ->assertJsonPath('cpu_processing_power', $cpu->performance_score)
            ->assertJsonPath('gpu_performance', $gpu->performance_score)
            ->assertJsonPath('memory', $ram->performance_score)
            ->assertJsonPath('storage', $storage->performance_score)
            ->assertJsonStructure([
                'overall_score',
                'synergy_score',
                'verdict',
                'cpu_processing_power',
                'gpu_performance',
                'memory',
                'storage',
                'parameters',
            ]);
    }

    public function test_contact_page_renders_store_info_and_whatsapp_link(): void
    {
        $response = $this->get(route('contact'));

        $response->assertOk();
        $response->assertSee('Plaza Low Yat');
        $response->assertSee('+60 3-8888 1234');
        $response->assertSee('+60 16-888 2345');
        $response->assertSee('Chat on WhatsApp');
    }
}
