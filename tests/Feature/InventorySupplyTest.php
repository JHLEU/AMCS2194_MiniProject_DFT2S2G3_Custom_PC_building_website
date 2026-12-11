<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\RestockOrder;
use App\Models\SerialNumber;
use App\Models\Supplier;
use App\Models\SupplierHardwareMapping;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class InventorySupplyTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $warehouseStaff;
    protected User $techStaff;
    protected User $customer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $this->admin = User::where('email', 'admin@custompc.local')->firstOrFail();
        $this->warehouseStaff = User::where('email', 'warehouse@custompc.local')->firstOrFail();
        $this->techStaff = User::where('email', 'tech@custompc.local')->firstOrFail();
        $this->customer = User::where('email', 'customer@custompc.local')->firstOrFail();
    }

    public function test_rbac_protects_inventory_routes_from_tech_and_customer(): void
    {
        $financeStaff = User::where('email', 'finance@custompc.local')->firstOrFail();

        $routes = [
            route('erp.inventory.index'),
            route('erp.inventory.low-stock'),
            route('erp.products.index'),
            route('erp.suppliers.index'),
            route('erp.restock.index'),
            route('erp.serials.index'),
        ];

        foreach ($routes as $url) {
            $this->actingAs($this->customer)->get($url)->assertStatus(403);
            $this->actingAs($this->techStaff)->get($url)->assertStatus(403);
            $this->actingAs($this->warehouseStaff)->get($url)->assertStatus(200);
            $this->actingAs($this->admin)->get($url)->assertStatus(200);
        }

        // Costing & valuation belongs to Finance & Admin only
        $this->actingAs($this->warehouseStaff)->get(route('erp.inventory.costing'))->assertStatus(403);
        $this->actingAs($financeStaff)->get(route('erp.inventory.costing'))->assertStatus(200);
        $this->actingAs($this->admin)->get(route('erp.inventory.costing'))->assertStatus(200);

        // Warehouse Inventory Status hides valuation figures; Admin sees them
        $this->actingAs($this->warehouseStaff)->get(route('erp.inventory.index'))
            ->assertOk()
            ->assertDontSee('Total Inventory Valuation');
        $this->actingAs($this->admin)->get(route('erp.inventory.index'))
            ->assertOk()
            ->assertSee('Total Inventory Valuation');
    }

    public function test_warehouse_staff_can_crud_hardware_product_with_compatibility_specs(): void
    {
        $this->actingAs($this->warehouseStaff);

        // Create
        $response = $this->post(route('erp.products.store'), [
            'name'                => 'MSI MAG B650 TOMAHAWK WIFI',
            'category'            => 'Motherboard',
            'brand'               => 'MSI',
            'socket_type'         => 'AM5',
            'ram_type'            => 'DDR5',
            'tdp_wattage'         => 55,
            'cost_price'          => 175.00,
            'selling_price'       => 219.00,
            'warranty_months'     => 36,
            'low_stock_threshold' => 4,
            'specs'               => 'ATX, AM5, 4x DDR5',
        ]);

        $response->assertRedirect(route('erp.products.index'));

        $product = Product::where('name', 'MSI MAG B650 TOMAHAWK WIFI')->latest('id')->first();
        $this->assertNotNull($product);
        $this->assertSame('AM5', $product->socket_type);
        $this->assertSame('DDR5', $product->ram_type);
        $this->assertSame(55, $product->tdp_wattage);

        // Update
        $updateResponse = $this->put(route('erp.products.update', $product), [
            'name'                => 'MSI MAG B650 TOMAHAWK WIFI V2',
            'category'            => 'Motherboard',
            'brand'               => 'MSI',
            'socket_type'         => 'AM5',
            'ram_type'            => 'DDR5',
            'tdp_wattage'         => 60,
            'cost_price'          => 180.00,
            'selling_price'       => 229.00,
            'warranty_months'     => 36,
            'low_stock_threshold' => 5,
            'specs'               => 'Updated ATX AM5 specs',
        ]);

        $updateResponse->assertRedirect(route('erp.products.index'));
        $this->assertSame('MSI MAG B650 TOMAHAWK WIFI V2', $product->fresh()->name);

        // Delete unreferenced product
        $deleteResponse = $this->delete(route('erp.products.destroy', $product));
        $deleteResponse->assertRedirect(route('erp.products.index'));
        $this->assertDatabaseMissing('products', ['id' => $product->id]);
    }

    public function test_supplier_crud_and_hardware_mapping_with_json_lookup(): void
    {
        $this->actingAs($this->warehouseStaff);

        $createResponse = $this->post(route('erp.suppliers.store'), [
            'company_name'   => 'GigaParts MY Distribution',
            'contact_person' => 'Daniel Lim',
            'phone'          => '+60 12-888 9999',
            'email'          => 'sales@gigaparts.my',
            'address'        => 'Petaling Jaya, Selangor',
        ]);

        $supplier = Supplier::where('email', 'sales@gigaparts.my')->firstOrFail();
        $createResponse->assertRedirect(route('erp.suppliers.mapping', $supplier));

        $product = Product::firstOrFail();

        // Assign mapping
        $mapResponse = $this->post(route('erp.suppliers.mapping.save', $supplier), [
            'product_id'        => $product->id,
            'supplier_sku'      => 'GP-SKU-001',
            'agreed_unit_price' => 299.50,
            'lead_time_days'    => 2,
        ]);

        $mapResponse->assertRedirect(route('erp.suppliers.mapping', $supplier));
        $this->assertDatabaseHas('supplier_hardware_mappings', [
            'supplier_id'       => $supplier->id,
            'product_id'        => $product->id,
            'supplier_sku'      => 'GP-SKU-001',
            'agreed_unit_price' => 299.50,
        ]);

        // JSON lookup endpoint for PO builder
        $jsonResponse = $this->getJson(route('erp.restock.supplier-products', ['supplier_id' => $supplier->id]));
        $jsonResponse->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('products.0.product_id', $product->id)
            ->assertJsonPath('products.0.supplier_sku', 'GP-SKU-001');

        // Remove mapping
        $this->delete(route('erp.suppliers.mapping.remove', [$supplier, $product]))
            ->assertRedirect(route('erp.suppliers.mapping', $supplier));

        $this->assertDatabaseMissing('supplier_hardware_mappings', [
            'supplier_id' => $supplier->id,
            'product_id'  => $product->id,
        ]);
    }

    public function test_restock_po_lifecycle_and_idempotent_auto_sn_provisioning(): void
    {
        $financeStaff = User::where('email', 'finance@custompc.local')->firstOrFail();

        $supplier = Supplier::firstOrFail();
        $product = Product::firstOrFail();
        $initialSnCount = SerialNumber::where('product_id', $product->id)->count();

        // 1. Warehouse creates PO (verify Category -> Brand -> Component cascading selectors)
        $this->actingAs($this->warehouseStaff);
        $this->get(route('erp.restock.create'))
            ->assertOk()
            ->assertSee('item-category-select')
            ->assertSee('item-brand-select')
            ->assertSee('product-select')
            ->assertSee('restock-catalog-json')
            ->assertSee($product->category)
            ->assertSee($product->brand);

        $this->get(route('erp.restock.create', ['product_id' => $product->id]))
            ->assertOk()
            ->assertSee('value="' . $product->category . '" selected', false)
            ->assertSee('value="' . $product->brand . '" selected', false)
            ->assertSee('value="' . $product->id . '"', false);

        $storeResponse = $this->post(route('erp.restock.store'), [
            'supplier_id'   => $supplier->id,
            'order_date'    => '2026-11-06',
            'expected_date' => '2026-11-09',
            'notes'         => 'Restocking 3 units for test',
            'items'         => [
                [
                    'product_id' => $product->id,
                    'quantity'   => 3,
                    'unit_cost'  => 310.00,
                ],
            ],
        ]);

        $order = RestockOrder::latest('id')->firstOrFail();
        $storeResponse->assertRedirect(route('erp.restock.show', $order));
        $this->assertSame('Pending', $order->status);
        $this->assertEquals(930.00, (float) $order->total_amount);

        // Warehouse can edit a Pending PO (renders pre-selected category, brand, and component)
        $this->get(route('erp.restock.edit', $order))
            ->assertOk()
            ->assertSee('item-category-select')
            ->assertSee('item-brand-select')
            ->assertSee('value="' . $product->category . '" selected', false)
            ->assertSee('value="' . $product->brand . '" selected', false)
            ->assertSee('value="' . $product->id . '"', false);
        $this->put(route('erp.restock.update', $order), [
            'supplier_id'   => $supplier->id,
            'order_date'    => '2026-11-06',
            'expected_date' => '2026-11-10',
            'notes'         => 'Updated quantity to 4',
            'items'         => [
                [
                    'product_id' => $product->id,
                    'quantity'   => 4,
                    'unit_cost'  => 310.00,
                ],
            ],
        ])->assertRedirect(route('erp.restock.show', $order));
        $this->assertEquals(1240.00, (float) $order->fresh()->total_amount);

        // Warehouse cannot approve its own PO (403)
        $this->post(route('erp.restock.status', $order), [
            'status' => 'Approved',
        ])->assertStatus(403);

        // 2. Finance approves PO (Pending -> Approved)
        $this->actingAs($financeStaff);
        $this->get(route('erp.restock.create'))->assertStatus(403);
        $this->get(route('erp.restock.edit', $order))->assertStatus(403);
        $this->post(route('erp.restock.status', $order), [
            'status' => 'Approved',
        ])->assertRedirect(route('erp.restock.show', $order));
        $this->assertSame('Approved', $order->fresh()->status);

        // Finance cannot complete/receive stock (403)
        $this->post(route('erp.restock.status', $order), [
            'status' => 'Completed',
        ])->assertStatus(403);

        // 3. Warehouse completes Approved PO with auto_generate_sn = 1
        $this->actingAs($this->warehouseStaff);
        $this->post(route('erp.restock.status', $order), [
            'status'           => 'Completed',
            'auto_generate_sn' => '1',
        ])->assertRedirect(route('erp.restock.show', $order));

        $order->refresh();
        $this->assertSame('Completed', $order->status);
        $this->assertNotNull($order->completed_at);

        $newSnCount = SerialNumber::where('product_id', $product->id)->count();
        $this->assertSame($initialSnCount + 4, $newSnCount);

        $provisionedSns = SerialNumber::where('restock_order_id', $order->id)->get();
        $this->assertCount(4, $provisionedSns);
        foreach ($provisionedSns as $sn) {
            $this->assertSame(SerialNumber::STATUS_IN_STOCK, $sn->status);
            $this->assertEquals(310.00, (float) $sn->batch_cost);
        }

        // 4. Idempotency check: submitting Completed again must NOT duplicate SNs
        $this->post(route('erp.restock.status', $order), [
            'status'           => 'Completed',
            'auto_generate_sn' => '1',
        ])->assertRedirect(route('erp.restock.show', $order));

        $this->assertCount(4, SerialNumber::where('restock_order_id', $order->id)->get());

        // 5. Warehouse can still cancel an Approved PO
        $this->post(route('erp.restock.store'), [
            'supplier_id' => $supplier->id,
            'order_date'  => '2026-11-07',
            'items'       => [
                ['product_id' => $product->id, 'quantity' => 1, 'unit_cost' => 300.00],
            ],
        ]);
        $secondPo = RestockOrder::latest('id')->firstOrFail();

        $this->actingAs($financeStaff)->post(route('erp.restock.status', $secondPo), [
            'status' => 'Approved',
        ])->assertRedirect(route('erp.restock.show', $secondPo));

        $this->actingAs($this->warehouseStaff)->post(route('erp.restock.status', $secondPo), [
            'status' => 'Cancelled',
        ])->assertRedirect(route('erp.restock.show', $secondPo));
        $this->assertSame('Cancelled', $secondPo->fresh()->status);
    }

    public function test_serial_number_bulk_registration_and_five_state_lifecycle(): void
    {
        $this->actingAs($this->warehouseStaff);

        $product = Product::firstOrFail();

        // Bulk registration (including a duplicate in the same batch)
        $this->post(route('erp.serials.store'), [
            'product_id'    => $product->id,
            'mode'          => 'bulk',
            'batch_cost'    => 295.00,
            'status'        => 'In-Stock',
            'bulk_sn_codes' => "SN-BULK-001\nSN-BULK-002\nSN-BULK-001",
        ])->assertRedirect(route('erp.serials.index'));

        $this->assertDatabaseHas('serial_numbers', ['sn_code' => 'SN-BULK-001', 'batch_cost' => 295.00]);
        $this->assertDatabaseHas('serial_numbers', ['sn_code' => 'SN-BULK-002', 'batch_cost' => 295.00]);
        $this->assertSame(1, SerialNumber::where('sn_code', 'SN-BULK-001')->count());

        $sn = SerialNumber::where('sn_code', 'SN-BULK-001')->firstOrFail();

        // Transition across all 5 states
        foreach (['Reserved', 'Sold', 'RMA', 'Lost', 'In-Stock'] as $nextState) {
            $this->patch(route('erp.serials.status', $sn), [
                'status' => $nextState,
            ])->assertRedirect(route('erp.serials.index'));

            $this->assertSame($nextState, $sn->fresh()->status);
        }

        // Delete SN
        $this->delete(route('erp.serials.destroy', $sn))
            ->assertRedirect(route('erp.serials.index'));
        $this->assertDatabaseMissing('serial_numbers', ['id' => $sn->id]);
    }

    public function test_low_stock_costing_and_purchasing_history_views_render_accurately(): void
    {
        $this->actingAs($this->admin);

        // Seeded data has products under threshold (e.g. Ryzen 7 7800X3D has 3 In-Stock vs threshold 5)
        $this->get(route('erp.inventory.low-stock'))
            ->assertOk()
            ->assertSee('AMD Ryzen 7 7800X3D');

        $this->get(route('erp.inventory.costing'))
            ->assertOk()
            ->assertSee('Total Inventory Asset Value')
            ->assertSee('Category Asset Distribution');

        $this->get(route('erp.restock.history'))
            ->assertOk()
            ->assertSee('RO-20261101-001');
    }

    public function test_cannot_delete_sold_or_order_linked_serial_number(): void
    {
        $this->actingAs($this->warehouseStaff);

        $soldSn = SerialNumber::where('status', SerialNumber::STATUS_SOLD)->firstOrFail();

        $response = $this->delete(route('erp.serials.destroy', $soldSn));
        $response->assertRedirect(route('erp.serials.index'));
        $response->assertSessionHas('error');

        // Confirm database still contains the serial number
        $this->assertDatabaseHas('serial_numbers', ['id' => $soldSn->id]);
    }

    public function test_product_defaults_to_no_image_and_supports_erp_photo_upload_replace_and_remove(): void
    {
        Storage::fake('public_uploads');
        $this->actingAs($this->warehouseStaff);

        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');

        // 1. Default seeded products with no uploaded image fall back to NO IMAGE
        $seeded = Product::firstOrFail();
        $this->assertNull($seeded->image_url);
        $this->assertStringEndsWith('/images/no-image.svg', $seeded->resolved_image_url);
        $this->assertStringEndsWith('/images/no-image.svg', $seeded->toArray()['resolved_image_url']);

        // 2. Create form exposes multipart image upload
        $this->get(route('erp.products.create'))
            ->assertOk()
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('name="image"', false);

        // 3. Upload photo when creating a new component
        $firstUpload = UploadedFile::fake()->createWithContent('rtx4080.png', $pngBytes);
        $this->post(route('erp.products.store'), [
            'name'                => 'ASUS TUF RTX 4080 Super OC',
            'category'            => 'GPU',
            'brand'               => 'ASUS',
            'tdp_wattage'         => 320,
            'performance_score'   => 94,
            'cost_price'          => 920.00,
            'selling_price'       => 1099.00,
            'warranty_months'     => 36,
            'low_stock_threshold' => 3,
            'image'               => $firstUpload,
        ])->assertRedirect(route('erp.products.index'));

        $product = Product::where('name', 'ASUS TUF RTX 4080 Super OC')->firstOrFail();
        $this->assertNotNull($product->image_url);
        $this->assertStringStartsWith('/uploads/products/', $product->image_url);

        $firstRelative = substr($product->image_url, strlen('/uploads/'));
        Storage::disk('public_uploads')->assertExists($firstRelative);

        // 4. Edit form renders preview and remove option
        $this->get(route('erp.products.edit', $product))
            ->assertOk()
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('name="remove_image"', false)
            ->assertSee($product->resolved_image_url, false);

        // 5. Replace photo on edit -> removes old file and stores new file
        $secondUpload = UploadedFile::fake()->createWithContent('rtx4080-v2.png', $pngBytes);
        $this->put(route('erp.products.update', $product), [
            'name'                => $product->name,
            'category'            => $product->category,
            'brand'               => $product->brand,
            'tdp_wattage'         => $product->tdp_wattage,
            'performance_score'   => $product->performance_score,
            'cost_price'          => $product->cost_price,
            'selling_price'       => $product->selling_price,
            'warranty_months'     => $product->warranty_months,
            'low_stock_threshold' => $product->low_stock_threshold,
            'image'               => $secondUpload,
        ])->assertRedirect(route('erp.products.index'));

        $product->refresh();
        $secondRelative = substr($product->image_url, strlen('/uploads/'));
        Storage::disk('public_uploads')->assertMissing($firstRelative);
        Storage::disk('public_uploads')->assertExists($secondRelative);

        // 6. Remove photo on edit -> deletes file and reverts to NO IMAGE
        $this->put(route('erp.products.update', $product), [
            'name'                => $product->name,
            'category'            => $product->category,
            'brand'               => $product->brand,
            'tdp_wattage'         => $product->tdp_wattage,
            'performance_score'   => $product->performance_score,
            'cost_price'          => $product->cost_price,
            'selling_price'       => $product->selling_price,
            'warranty_months'     => $product->warranty_months,
            'low_stock_threshold' => $product->low_stock_threshold,
            'remove_image'        => '1',
        ])->assertRedirect(route('erp.products.index'));

        $product->refresh();
        Storage::disk('public_uploads')->assertMissing($secondRelative);
        $this->assertNull($product->image_url);
        $this->assertStringEndsWith('/images/no-image.svg', $product->resolved_image_url);
    }
}
