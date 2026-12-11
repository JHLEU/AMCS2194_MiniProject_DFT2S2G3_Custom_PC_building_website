<?php

namespace Tests\Feature;

use App\Models\CartItem;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartAndCatalogTest extends TestCase
{
    use RefreshDatabase;

    protected User $customer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->customer = User::where('email', 'customer@custompc.local')->firstOrFail();
    }

    public function test_guest_is_prompted_to_login_or_register_when_using_cart_or_checkout(): void
    {
        $gpu = Product::where('category', 'GPU')->firstOrFail();

        $this->get(route('cart.index'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('auth_prompt');

        $this->post(route('cart.add'), [
            'product_id' => $gpu->id,
            'quantity'   => 1,
        ])
            ->assertRedirect(route('login'))
            ->assertSessionHas('auth_prompt');

        $this->get(route('checkout.index'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('auth_prompt');
    }

    public function test_authenticated_customer_can_manage_cart_items_and_cannot_modify_other_users_cart(): void
    {
        $gpu = Product::where('category', 'GPU')->firstOrFail();
        $ram = Product::where('category', 'RAM')->firstOrFail();

        $otherUser = User::factory()->create();
        $foreignCartItem = CartItem::create([
            'user_id'    => $otherUser->id,
            'product_id' => $ram->id,
            'quantity'   => 1,
        ]);

        $this->actingAs($this->customer);

        // Add single part
        $this->post(route('cart.add'), [
            'product_id' => $gpu->id,
            'quantity'   => 2,
        ])->assertRedirect(route('cart.index'));

        $item = CartItem::where('user_id', $this->customer->id)
            ->where('product_id', $gpu->id)
            ->firstOrFail();
        $this->assertSame(2, $item->quantity);

        // View cart
        $this->get(route('cart.index'))
            ->assertOk()
            ->assertSee($gpu->name);

        // Update quantity
        $this->patch(route('cart.update', $item), ['quantity' => 3])
            ->assertRedirect(route('cart.index'));
        $this->assertSame(3, $item->fresh()->quantity);

        // Ownership guard on update & delete
        $this->patch(route('cart.update', $foreignCartItem), ['quantity' => 5])
            ->assertStatus(403);
        $this->delete(route('cart.remove', $foreignCartItem))
            ->assertStatus(403);

        // Remove own item
        $this->delete(route('cart.remove', $item))
            ->assertRedirect(route('cart.index'));
        $this->assertDatabaseMissing('cart_items', ['id' => $item->id]);

        // Clear cart
        CartItem::create(['user_id' => $this->customer->id, 'product_id' => $ram->id, 'quantity' => 1]);
        $this->delete(route('cart.clear'))->assertRedirect(route('cart.index'));
        $this->assertSame(0, CartItem::where('user_id', $this->customer->id)->count());
    }

    public function test_standalone_hardware_catalog_supports_browsing_pc_builder_option_and_single_part_purchase(): void
    {
        $gpu = Product::where('category', 'GPU')->firstOrFail();

        // 1. Standalone catalog lists components, NO IMAGE fallback, and PC Builder option
        $this->get(route('catalog.index'))
            ->assertOk()
            ->assertSee('Hardware catalog')
            ->assertSee('Open PC Builder')
            ->assertSee(route('builder.index'), false)
            ->assertSee($gpu->name)
            ->assertSee('images/no-image.svg', false);

        // 2. Category and search filtering work cleanly
        $this->get(route('catalog.index', ['category' => 'GPU']))
            ->assertOk()
            ->assertSee($gpu->name)
            ->assertDontSee('Corsair RM850x 850W Fully Modular');

        // 3. Component detail page renders specs and PC Builder link
        $this->get(route('catalog.show', $gpu))
            ->assertOk()
            ->assertSee($gpu->name)
            ->assertSee('Use this part in PC Builder');

        // 4. Guest clicking Add to Cart is prompted to login/register
        $this->post(route('cart.add'), ['product_id' => $gpu->id, 'quantity' => 1])
            ->assertRedirect(route('login'))
            ->assertSessionHas('auth_prompt');

        // 5. Authenticated customer can buy a single GPU without building a full PC
        $this->actingAs($this->customer);
        $this->post(route('cart.add'), ['product_id' => $gpu->id, 'quantity' => 1])
            ->assertRedirect(route('cart.index'));

        $this->get(route('checkout.index'))
            ->assertOk()
            ->assertSee($gpu->name);
    }
}
