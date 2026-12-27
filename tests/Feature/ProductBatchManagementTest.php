<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class ProductBatchManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function test_product_batch_page_and_products_endpoint_load(): void
    {
        $user = $this->createUserWithPermissions(['dashboard.view']);
        $product = Product::factory()->create(['name' => 'Amoxicillin 500mg', 'sku' => 'AMX-1', 'is_active' => true]);
        Product::factory()->create(['name' => 'Inactive Product', 'is_active' => false]);

        $this->actingAs($user)->get(route('product_batch.all'))->assertOk()->assertSee('Product Batch Management');
        $response = $this->actingAs($user)->getJson(route('product_batch.products'));
        $response->assertOk()->assertJsonFragment(['id' => $product->id, 'name' => 'Amoxicillin 500mg']);
        $this->assertCount(1, $response->json());
    }

    public function test_product_batch_can_be_created_with_valid_data(): void
    {
        $user = $this->createUserWithPermissions(['dashboard.view']);
        $product = Product::factory()->create(['is_active' => true]);

        $response = $this->actingAs($user)->postJson(route('product_batch.add'), $this->validPayload($product->id));

        $response->assertCreated()->assertJsonPath('status', true);
        $this->assertDatabaseHas('produt_batches', [
            'product_id' => $product->id,
            'batch_number' => 'BATCH-001',
            'purchase_price' => '10.50',
            'selling_price' => '15.75',
            'is_active' => 1,
        ]);
    }

    public function test_product_batch_requires_valid_fields(): void
    {
        $user = $this->createUserWithPermissions(['dashboard.view']);

        $response = $this->actingAs($user)->postJson(route('product_batch.add'), []);

        $response->assertStatus(422)->assertJsonValidationErrors([
            'product_id', 'batch_number', 'purchase_price', 'selling_price',
        ]);
    }

    public function test_batch_number_max_length_product_exists_and_dates_validated(): void
    {
        $user = $this->createUserWithPermissions(['dashboard.view']);
        $product = Product::factory()->create(['is_active' => true]);

        $tooLong = $this->actingAs($user)->postJson(route('product_batch.add'), $this->validPayload($product->id, [
            'batch_number' => str_repeat('A', 101),
        ]));
        $tooLong->assertStatus(422)->assertJsonValidationErrors(['batch_number']);

        $badProduct = $this->actingAs($user)->postJson(route('product_batch.add'), $this->validPayload(999999));
        $badProduct->assertStatus(422)->assertJsonValidationErrors(['product_id']);

        $badDates = $this->actingAs($user)->postJson(route('product_batch.add'), $this->validPayload($product->id, [
            'manufacturing_date' => '2026-05-10',
            'expiry_date' => '2026-05-01',
        ]));
        $badDates->assertStatus(422)->assertJsonValidationErrors(['expiry_date']);
    }

    public function test_duplicate_batch_number_is_blocked_for_same_product_but_allowed_for_different_products(): void
    {
        $user = $this->createUserWithPermissions(['dashboard.view']);
        $productA = Product::factory()->create(['is_active' => true]);
        $productB = Product::factory()->create(['is_active' => true]);

        ProductBatch::factory()->forProduct($productA)->create(['batch_number' => 'DUP-001']);

        $duplicate = $this->actingAs($user)->postJson(route('product_batch.add'), $this->validPayload($productA->id, [
            'batch_number' => 'DUP-001',
        ]));
        $duplicate->assertStatus(422)->assertJsonValidationErrors(['batch_number']);

        $otherProduct = $this->actingAs($user)->postJson(route('product_batch.add'), $this->validPayload($productB->id, [
            'batch_number' => 'DUP-001',
        ]));
        $otherProduct->assertCreated();
    }

    public function test_prices_must_not_be_negative_and_status_can_be_toggled(): void
    {
        $user = $this->createUserWithPermissions(['dashboard.view']);
        $product = Product::factory()->create(['is_active' => true]);
        $batch = ProductBatch::factory()->forProduct($product)->create(['is_active' => true]);

        $response = $this->actingAs($user)->postJson(route('product_batch.add'), $this->validPayload($product->id, [
            'purchase_price' => -1,
            'selling_price' => -5,
        ]));
        $response->assertStatus(422)->assertJsonValidationErrors(['purchase_price', 'selling_price']);

        $toggle = $this->actingAs($user)->patchJson(route('product_batch.status', $batch->id), ['is_active' => false]);
        $toggle->assertOk()->assertJsonPath('is_active', false);
        $this->assertDatabaseHas('produt_batches', ['id' => $batch->id, 'is_active' => 0]);
    }

    public function test_batch_can_be_viewed_updated_and_listed_with_filters(): void
    {
        $user = $this->createUserWithPermissions(['dashboard.view']);
        $productA = Product::factory()->create(['name' => 'Paracetamol', 'sku' => 'PARA-1', 'is_active' => true]);
        $productB = Product::factory()->create(['name' => 'Ibuprofen', 'sku' => 'IBU-1', 'is_active' => true]);

        $expired = ProductBatch::factory()->forProduct($productA)->expired()->create(['batch_number' => 'EXP-1', 'is_active' => true]);
        $soon = ProductBatch::factory()->forProduct($productA)->expiringSoon()->create(['batch_number' => 'SOON-1', 'is_active' => true]);
        $valid = ProductBatch::factory()->forProduct($productB)->create([
            'batch_number' => 'VALID-1',
            'manufacturing_date' => now()->subMonth()->toDateString(),
            'expiry_date' => now()->addMonths(6)->toDateString(),
            'is_active' => false,
        ]);
        $noExpiry = ProductBatch::factory()->forProduct($productB)->noExpiry()->create(['batch_number' => 'NOEXP-1', 'is_active' => true]);

        $view = $this->actingAs($user)->getJson(route('product_batch.view', $expired->id));
        $view->assertOk()->assertJsonPath('batch_number', 'EXP-1')->assertJsonPath('expiry_status', 'Expired');

        $edit = $this->actingAs($user)->getJson(route('product_batch.edit', $expired->id));
        $edit->assertOk()->assertJsonPath('id', $expired->id);

        $update = $this->actingAs($user)->putJson(route('product_batch.update', $expired->id), $this->validPayload($productA->id, [
            'batch_number' => 'EXP-1-UPDATED',
            'manufacturing_date' => now()->subMonths(2)->toDateString(),
            'expiry_date' => now()->addYear()->toDateString(),
            'purchase_price' => 22.10,
            'selling_price' => 30.25,
            'is_active' => true,
        ]));
        $update->assertOk()->assertJsonPath('status', true);
        $this->assertDatabaseHas('produt_batches', ['id' => $expired->id, 'batch_number' => 'EXP-1-UPDATED']);

        $list = $this->actingAs($user)->getJson(route('product_batch.all', [
            'draw' => 1,
            'start' => 0,
            'length' => 10,
            'search' => ['value' => 'SOON-1'],
        ]));
        $list->assertOk();
        $this->assertCount(1, $list->json('data'));

        $expiredStill = ProductBatch::factory()->forProduct($productA)->expired()->create(['batch_number' => 'EXPIRED-STILL']);
        $expiredFilter = $this->actingAs($user)->getJson(route('product_batch.all', [
            'draw' => 1, 'start' => 0, 'length' => 10, 'expiry_status' => 'expired',
        ]));
        $this->assertTrue(collect($expiredFilter->json('data'))->contains(fn ($row) => $row['batch_number'] === 'EXPIRED-STILL'));
        $this->assertFalse(collect($expiredFilter->json('data'))->contains(fn ($row) => $row['batch_number'] === 'EXP-1-UPDATED'));

        $soonFilter = $this->actingAs($user)->getJson(route('product_batch.all', [
            'draw' => 1, 'start' => 0, 'length' => 10, 'expiry_status' => 'expiring_soon',
        ]));
        $this->assertTrue(collect($soonFilter->json('data'))->contains(fn ($row) => $row['batch_number'] === 'SOON-1'));

        $noExpiryFilter = $this->actingAs($user)->getJson(route('product_batch.all', [
            'draw' => 1, 'start' => 0, 'length' => 10, 'expiry_status' => 'no_expiry', 'product_id' => $productB->id,
        ]));
        $this->assertCount(1, $noExpiryFilter->json('data'));
        $this->assertSame('NOEXP-1', $noExpiryFilter->json('data.0.batch_number'));

        $inactiveFilter = $this->actingAs($user)->getJson(route('product_batch.all', [
            'draw' => 1, 'start' => 0, 'length' => 10, 'is_active' => 0, 'product_id' => $productB->id,
        ]));
        $this->assertTrue(collect($inactiveFilter->json('data'))->contains(fn ($row) => $row['batch_number'] === 'VALID-1'));
    }

    public function test_batch_can_be_deleted_only_when_not_referenced_and_logs_activity(): void
    {
        $user = $this->createUserWithPermissions(['dashboard.view']);
        $product = Product::factory()->create(['is_active' => true]);

        $create = $this->actingAs($user)->postJson(route('product_batch.add'), $this->validPayload($product->id, [
            'batch_number' => 'DEL-1',
        ]));
        $create->assertCreated();
        $batchId = (int) $create->json('batch.id');

        $blocked = ProductBatch::factory()->forProduct($product)->create(['batch_number' => 'DEL-2']);
        $this->createPurchaseItemReference($blocked);

        $blockedDelete = $this->actingAs($user)->deleteJson(route('product_batch.delete', $blocked->id));
        $blockedDelete->assertStatus(409)->assertJsonPath('status', false);
        $this->assertDatabaseHas('produt_batches', ['id' => $blocked->id]);

        $delete = $this->actingAs($user)->deleteJson(route('product_batch.delete', $batchId));
        $delete->assertOk()->assertJsonPath('status', true);
        $this->assertDatabaseMissing('produt_batches', ['id' => $batchId]);

        $this->assertDatabaseHas('activity_log', [
            'log_name' => 'product_batches',
            'event' => 'created',
        ]);
        $this->assertDatabaseHas('activity_log', [
            'log_name' => 'product_batches',
            'event' => 'deleted',
        ]);
    }

    /** @param array<int, string> $permissions */
    private function createUserWithPermissions(array $permissions): User
    {
        $user = User::factory()->create();

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        $user->givePermissionTo($permissions);

        return $user;
    }

    /** @return array<string, mixed> */
    private function validPayload(int $productId, array $overrides = []): array
    {
        return array_merge([
            'product_id' => $productId,
            'batch_number' => 'BATCH-001',
            'manufacturing_date' => '2026-01-01',
            'expiry_date' => '2027-01-01',
            'purchase_price' => 10.50,
            'selling_price' => 15.75,
            'is_active' => 1,
        ], $overrides);
    }

    private function createPurchaseItemReference(ProductBatch $batch): void
    {
        // Minimal reference row to prove deletion protection against actual purchase_items schema.
        if (! Schema::hasTable('purchase_items')) {
            $this->markTestSkipped('purchase_items table not present.');
        }

        $branchId = Branch::factory()->create()->id;
        $supplierId = Supplier::factory()->create()->id;

        $purchaseId = DB::table('purchases')->insertGetId([
            'branch_id' => $branchId,
            'supplier_id' => $supplierId,
            'user_id' => User::factory()->create()->id,
            'purchase_number' => 'PUR-REF-'.uniqid(),
            'purchase_date' => now()->toDateString(),
            'subtotal' => 0,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'total_amount' => 0,
            'paid_amount' => 0,
            'balance_amount' => 0,
            'status' => 'draft',
            'notes' => null,
            'received_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $row = [
            'purchase_id' => $purchaseId,
            'product_id' => $batch->product_id,
            'produt_batch_id' => $batch->id,
            'created_at' => now(),
            'updated_at' => now(),
        ];

        // Fill common required columns defensively if they exist.
        foreach (['quantity' => 1, 'unit_cost' => 1, 'total_cost' => 1, 'unit_price' => 1, 'total' => 1, 'discount_amount' => 0, 'tax_amount' => 0, 'line_total' => 1, 'received_quantity' => 0] as $col => $val) {
            if (Schema::hasColumn('purchase_items', $col)) {
                $row[$col] = $val;
            }
        }

        DB::table('purchase_items')->insert($row);
    }
}
