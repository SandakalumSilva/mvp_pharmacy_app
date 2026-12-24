<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Category;
use App\Models\Product;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ProductManagementTest extends TestCase
{
    use RefreshDatabase;

    protected Category $category;

    protected Category $otherCategory;

    protected Unit $unit;

    protected Unit $otherUnit;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['products.view', 'products.create', 'products.update', 'products.delete'] as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        $role = Role::create(['name' => 'Pharmacist', 'guard_name' => 'web'])
            ->givePermissionTo(['products.view', 'products.create', 'products.update', 'products.delete']);

        $this->user = User::factory()->create();
        $this->user->assignRole($role);
        $this->actingAs($this->user);

        $this->category = Category::create(['name' => 'Analgesics', 'is_active' => true]);
        $this->otherCategory = Category::create(['name' => 'Antibiotics', 'is_active' => true]);
        $this->unit = Unit::forceCreate(['name' => 'Tablet', 'short_name' => 'TAB', 'is_active' => true]);
        $this->otherUnit = Unit::forceCreate(['name' => 'Capsule', 'short_name' => 'CAP', 'is_active' => true]);
    }

    /** @param array<string, mixed> $overrides */
    private function productPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Paracetamol 500mg',
            'generic_name' => 'Paracetamol',
            'brand_name' => 'Panadol',
            'category_id' => $this->category->id,
            'unit_id' => $this->unit->id,
            'sku' => 'PCM-500-TAB',
            'barcode' => '8901234567890',
            'prescription_required' => 0,
            'reorder_level' => 25.5,
            'is_active' => 1,
        ], $overrides);
    }

    /** @param array<string, mixed> $extra */
    private function dataTableParams(array $extra = []): array
    {
        return array_merge([
            'draw' => 1,
            'start' => 0,
            'length' => 10,
            'search' => ['value' => '', 'regex' => 'false'],
            'order' => [['column' => 0, 'dir' => 'asc']],
            'columns' => [
                ['data' => 'DT_RowIndex', 'name' => 'DT_RowIndex', 'searchable' => 'false', 'orderable' => 'false'],
                ['data' => 'name', 'name' => 'name', 'searchable' => 'true', 'orderable' => 'true'],
                ['data' => 'generic_name', 'name' => 'generic_name', 'searchable' => 'true', 'orderable' => 'true'],
                ['data' => 'brand_name', 'name' => 'brand_name', 'searchable' => 'true', 'orderable' => 'true'],
                ['data' => 'sku', 'name' => 'sku', 'searchable' => 'true', 'orderable' => 'true'],
                ['data' => 'barcode', 'name' => 'barcode', 'searchable' => 'true', 'orderable' => 'true'],
                ['data' => 'category', 'name' => 'category', 'searchable' => 'true', 'orderable' => 'false'],
                ['data' => 'unit', 'name' => 'unit', 'searchable' => 'true', 'orderable' => 'false'],
                ['data' => 'reorder_level', 'name' => 'reorder_level', 'searchable' => 'false', 'orderable' => 'true'],
                ['data' => 'is_active', 'name' => 'is_active', 'searchable' => 'false', 'orderable' => 'false'],
                ['data' => 'action', 'name' => 'action', 'searchable' => 'false', 'orderable' => 'false'],
            ],
        ], $extra);
    }

    /** @param array<string, mixed> $extra */
    private function dataTableResponse(array $extra = []): TestResponse
    {
        return $this->withHeaders([
            'X-Requested-With' => 'XMLHttpRequest',
            'Accept' => 'application/json',
        ])->get(route('product.all').'?'.http_build_query($this->dataTableParams($extra)));
    }

    public function test_product_listing_page_and_server_side_datatable(): void
    {
        $product = Product::factory()->forCategory($this->category)->forUnit($this->unit)->create([
            'name' => 'Paracetamol 500mg',
            'sku' => 'PCM-500-TAB',
            'barcode' => '8901234567890',
        ]);

        $this->get(route('product.all'))
            ->assertOk()
            ->assertSee('Product Management')
            ->assertSee('Add Product')
            ->assertSee('productTable')
            ->assertSee('productAddModal')
            ->assertSee('productViewModal')
            ->assertSee('productEditModal')
            ->assertSee('productAddForm')
            ->assertSee('productEditForm')
            ->assertSee('saveProductBtn')
            ->assertSee('updateProductBtn');

        $response = $this->dataTableResponse();

        $response->assertOk()
            ->assertJsonPath('recordsTotal', 1)
            ->assertJsonPath('recordsFiltered', 1)
            ->assertJsonPath('data.0.name', 'Paracetamol 500mg')
            ->assertJsonPath('data.0.sku', 'PCM-500-TAB')
            ->assertJsonPath('data.0.barcode', '<span class="font-mono text-xs text-gray-700">8901234567890</span>')
            ->assertJsonPath('data.0.category', 'Analgesics')
            ->assertJsonPath('data.0.unit', 'Tablet')
            ->assertJsonPath('data.0.reorder_level', number_format((float) $product->reorder_level, 3));

        $this->assertStringContainsString('Active', $response->json('data.0.is_active'));
        $this->assertStringContainsString('view-product', $response->json('data.0.action'));
        $this->assertStringContainsString('edit-product', $response->json('data.0.action'));
        $this->assertStringContainsString('delete-product', $response->json('data.0.action'));
    }

    public function test_datatable_supports_pagination_category_unit_sku_and_barcode_filters(): void
    {
        Product::factory()->count(3)->forCategory($this->category)->forUnit($this->unit)->create([
            'sku' => fn () => 'SKU-'.fake()->unique()->numerify('#####'),
        ]);

        $target = Product::factory()->forCategory($this->otherCategory)->forUnit($this->otherUnit)->create([
            'name' => 'Amoxicillin 500mg',
            'sku' => 'AMX-500-CAP',
            'barcode' => '8900000007777',
        ]);

        $paged = $this->dataTableResponse(['start' => 0, 'length' => 2]);
        $paged->assertOk()->assertJsonPath('recordsTotal', 4)->assertJsonCount(2, 'data');

        $secondPage = $this->dataTableResponse(['start' => 2, 'length' => 2]);
        $secondPage->assertOk()->assertJsonCount(2, 'data');

        $this->dataTableResponse(['category_id' => $this->otherCategory->id])
            ->assertOk()
            ->assertJsonPath('recordsFiltered', 1)
            ->assertJsonPath('data.0.sku', 'AMX-500-CAP');

        $this->dataTableResponse(['unit_id' => $this->otherUnit->id])
            ->assertOk()
            ->assertJsonPath('recordsFiltered', 1)
            ->assertJsonPath('data.0.id', $target->id);

        $this->dataTableResponse(['barcode' => '8900000007777'])
            ->assertOk()
            ->assertJsonPath('recordsFiltered', 1)
            ->assertJsonPath('data.0.id', $target->id);

        $this->dataTableResponse(['search' => ['value' => 'AMX-500-CAP', 'regex' => 'false']])
            ->assertOk()
            ->assertJsonPath('recordsFiltered', 1)
            ->assertJsonPath('data.0.id', $target->id);

        $this->dataTableResponse(['search' => ['value' => 'Antibiotics', 'regex' => 'false']])
            ->assertOk()
            ->assertJsonPath('recordsFiltered', 1)
            ->assertJsonPath('data.0.id', $target->id);
    }

    public function test_product_can_be_created_and_activity_is_logged(): void
    {
        $response = $this->postJson(route('product.add'), $this->productPayload());

        $response->assertCreated()->assertJsonPath('status', true);

        $this->assertDatabaseHas('products', [
            'name' => 'Paracetamol 500mg',
            'generic_name' => 'Paracetamol',
            'brand_name' => 'Panadol',
            'sku' => 'PCM-500-TAB',
            'barcode' => '8901234567890',
            'category_id' => $this->category->id,
            'unit_id' => $this->unit->id,
            'reorder_level' => 25.500,
            'is_active' => 1,
        ]);

        $product = Product::where('sku', 'PCM-500-TAB')->firstOrFail();
        $this->assertTrue($product->category->is($this->category));
        $this->assertTrue($product->unit->is($this->unit));
        $this->assertFalse($product->prescription_required);
        $this->assertSame('25.500', $product->reorder_level);

        $this->assertDatabaseHas('activity_log', [
            'log_name' => 'products',
            'event' => 'created',
            'subject_type' => Product::class,
            'subject_id' => $product->id,
            'causer_id' => $this->user->id,
        ]);
    }

    public function test_barcode_is_auto_generated_and_unique_when_omitted(): void
    {
        $first = $this->postJson(route('product.add'), $this->productPayload([
            'sku' => 'AUTO-001',
            'barcode' => null,
        ]));

        $second = $this->postJson(route('product.add'), $this->productPayload([
            'sku' => 'AUTO-002',
            'barcode' => '',
        ]));

        $first->assertCreated();
        $second->assertCreated();

        $barcodeOne = Product::where('sku', 'AUTO-001')->value('barcode');
        $barcodeTwo = Product::where('sku', 'AUTO-002')->value('barcode');

        $this->assertMatchesRegularExpression('/^99\d{10}$/', $barcodeOne);
        $this->assertMatchesRegularExpression('/^99\d{10}$/', $barcodeTwo);
        $this->assertNotSame($barcodeOne, $barcodeTwo);
    }

    public function test_required_fields_and_invalid_foreign_keys_return_json_validation_errors(): void
    {
        $this->postJson(route('product.add'), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'sku']);

        $this->postJson(route('product.add'), $this->productPayload([
            'category_id' => 9999,
            'unit_id' => 9999,
            'reorder_level' => -1,
        ]))->assertUnprocessable()->assertJsonValidationErrors(['category_id', 'unit_id', 'reorder_level']);
    }

    public function test_duplicate_sku_and_barcode_are_rejected(): void
    {
        $this->postJson(route('product.add'), $this->productPayload())->assertCreated();

        $this->postJson(route('product.add'), $this->productPayload([
            'sku' => 'PCM-500-TAB',
            'barcode' => '8901234567891',
        ]))->assertUnprocessable()->assertJsonValidationErrors(['sku']);

        $this->postJson(route('product.add'), $this->productPayload([
            'sku' => 'PCM-500-TAB-2',
            'barcode' => '8901234567890',
        ]))->assertUnprocessable()->assertJsonValidationErrors(['barcode']);
    }

    public function test_product_details_can_be_viewed_with_barcode_image(): void
    {
        $product = Product::factory()->forCategory($this->category)->forUnit($this->unit)->create([
            'name' => 'Cetirizine 10mg',
            'sku' => 'CTZ-010-TAB',
            'barcode' => '8901234567890',
            'prescription_required' => true,
        ]);

        $this->getJson(route('product.view', $product->id))
            ->assertOk()
            ->assertJsonPath('name', 'Cetirizine 10mg')
            ->assertJsonPath('generic_name', $product->generic_name)
            ->assertJsonPath('brand_name', $product->brand_name)
            ->assertJsonPath('sku', 'CTZ-010-TAB')
            ->assertJsonPath('barcode', '8901234567890')
            ->assertJsonPath('category_name', 'Analgesics')
            ->assertJsonPath('unit_name', 'Tablet')
            ->assertJsonPath('prescription_required', true)
            ->assertJsonPath('is_active', true)
            ->assertJsonPath('created_at', $product->created_at->format('d M Y, h:i A'))
            ->assertJsonPath('updated_at', $product->updated_at->format('d M Y, h:i A'))
            ->assertJson(fn ($json) => $json->etc()
                ->where('barcode_image', fn ($value) => str_starts_with($value, 'data:image/png;base64,')));
    }

    public function test_product_edit_endpoint_returns_current_values(): void
    {
        $product = Product::factory()->forCategory($this->category)->forUnit($this->unit)->create([
            'sku' => 'EDIT-001',
            'barcode' => '8901111111111',
        ]);

        $this->getJson(route('product.edit', $product->id))
            ->assertOk()
            ->assertJsonPath('id', $product->id)
            ->assertJsonPath('sku', 'EDIT-001')
            ->assertJsonPath('barcode', '8901111111111')
            ->assertJsonPath('category_id', $this->category->id)
            ->assertJsonPath('unit_id', $this->unit->id);
    }

    public function test_product_can_be_updated_without_overwriting_barcode_and_logs_activity(): void
    {
        $product = Product::factory()->forCategory($this->category)->forUnit($this->unit)->create([
            'sku' => 'UPDT-001',
            'barcode' => '8902222222222',
        ]);

        $this->putJson(route('product.update', $product->id), $this->productPayload([
            'name' => 'Paracetamol 650mg',
            'sku' => 'UPDT-001',
            'barcode' => '',
            'category_id' => $this->otherCategory->id,
            'unit_id' => $this->otherUnit->id,
        ]))->assertOk()->assertJsonPath('status', true);

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'name' => 'Paracetamol 650mg',
            'sku' => 'UPDT-001',
            'barcode' => '8902222222222',
            'category_id' => $this->otherCategory->id,
            'unit_id' => $this->otherUnit->id,
        ]);

        $this->assertDatabaseHas('activity_log', [
            'log_name' => 'products',
            'event' => 'updated',
            'subject_id' => $product->id,
        ]);
    }

    public function test_update_rejects_sku_or_barcode_used_by_another_product(): void
    {
        Product::factory()->create(['sku' => 'TAKEN-SKU', 'barcode' => '8903333333333']);
        $product = Product::factory()->create(['sku' => 'MY-SKU', 'barcode' => '8904444444444']);

        $this->putJson(route('product.update', $product->id), $this->productPayload([
            'sku' => 'TAKEN-SKU',
            'barcode' => '8904444444444',
        ]))->assertUnprocessable()->assertJsonValidationErrors(['sku']);

        $this->putJson(route('product.update', $product->id), $this->productPayload([
            'sku' => 'MY-SKU',
            'barcode' => '8903333333333',
        ]))->assertUnprocessable()->assertJsonValidationErrors(['barcode']);
    }

    public function test_status_toggle_activates_deactivates_and_logs_without_duplicate_entries(): void
    {
        $product = Product::factory()->create(['is_active' => true]);

        $this->putJson(route('product.status', $product->id), ['is_active' => 0])
            ->assertOk()
            ->assertJsonPath('is_active', false);

        $this->assertDatabaseHas('products', ['id' => $product->id, 'is_active' => 0]);
        $this->assertSame(1, Activity::where('log_name', 'products')->where('event', 'deactivated')->count());

        // Repeating the same status does not create a duplicate activity log.
        $this->putJson(route('product.status', $product->id), ['is_active' => 0])->assertOk();
        $this->assertSame(1, Activity::where('log_name', 'products')->where('event', 'deactivated')->count());

        $this->putJson(route('product.status', $product->id), ['is_active' => 1])
            ->assertOk()
            ->assertJsonPath('is_active', true);

        $this->assertSame(1, Activity::where('log_name', 'products')->where('event', 'activated')->count());
    }

    public function test_unreferenced_product_can_be_deleted_and_logged(): void
    {
        $product = Product::factory()->create(['sku' => 'DEL-001']);

        $this->deleteJson(route('product.delete', $product->id))
            ->assertOk()
            ->assertJsonPath('status', true);

        $this->assertDatabaseMissing('products', ['id' => $product->id]);
        $this->assertDatabaseHas('activity_log', [
            'log_name' => 'products',
            'event' => 'deleted',
            'subject_id' => $product->id,
        ]);
    }

    public function test_product_with_inventory_references_cannot_be_deleted(): void
    {
        $product = Product::factory()->create(['sku' => 'REF-001']);

        DB::table('produt_batches')->insert([
            'product_id' => $product->id,
            'batch_number' => 'BATCH-001',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->deleteJson(route('product.delete', $product->id))
            ->assertStatus(409)
            ->assertJsonPath('status', false)
            ->assertJson(fn ($json) => $json->etc()->where('message', fn ($value) => str_contains($value, 'deactivate')));

        $this->assertDatabaseHas('products', ['id' => $product->id]);
    }

    public function test_product_referenced_by_branch_stock_cannot_be_deleted(): void
    {
        $product = Product::factory()->create(['sku' => 'STK-001']);
        $branch = Branch::create([
            'name' => 'Main Branch',
            'code' => 'MAIN',
            'phone' => '0123456789',
            'is_active' => true,
        ]);

        $batchId = DB::table('produt_batches')->insertGetId([
            'product_id' => $product->id,
            'batch_number' => 'BATCH-STK',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('branch_stocks')->insert([
            'branch_id' => $branch->id,
            'produt_batch_id' => $batchId,
            'quantity' => 10,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->deleteJson(route('product.delete', $product->id))->assertStatus(409);
        $this->assertDatabaseHas('products', ['id' => $product->id]);
    }

    public function test_unauthorized_users_cannot_access_product_endpoints(): void
    {
        $outsider = User::factory()->create();
        $product = Product::factory()->create();
        $this->actingAs($outsider);

        $this->get(route('product.all'))->assertForbidden();
        $this->getJson(route('product.view', $product->id))->assertForbidden();
        $this->getJson(route('product.edit', $product->id))->assertForbidden();
        $this->postJson(route('product.add'), $this->productPayload())->assertForbidden();
        $this->putJson(route('product.update', $product->id), $this->productPayload([
            'sku' => $product->sku,
        ]))->assertForbidden();
        $this->putJson(route('product.status', $product->id), ['is_active' => 0])->assertForbidden();
        $this->deleteJson(route('product.delete', $product->id))->assertForbidden();

        $this->assertDatabaseHas('products', ['id' => $product->id]);
        $this->assertSame(0, Activity::where('log_name', 'products')->count());
    }

    public function test_product_seeder_creates_demo_products_with_unique_skus_and_barcodes(): void
    {
        $this->seed(ProductSeeder::class);

        $products = Product::query()->get();

        $this->assertCount(7, $products);
        $this->assertSame(7, $products->pluck('sku')->unique()->count());
        $this->assertSame(7, $products->pluck('barcode')->unique()->count());
        $this->assertTrue($products->every(fn (Product $product) => $product->category_id !== null));
    }

    public function test_guest_is_redirected_to_login(): void
    {
        auth()->logout();

        $this->get(route('product.all'))->assertRedirect(route('login'));
        $this->postJson(route('product.add'), $this->productPayload())->assertUnauthorized();
    }
}
