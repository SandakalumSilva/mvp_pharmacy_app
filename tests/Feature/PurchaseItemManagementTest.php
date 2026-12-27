<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\Purchase;
use App\Models\PurchasePayment;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PurchaseItemManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_create_draft_purchase_with_items_and_totals_are_calculated_from_items(): void
    {
        $user = $this->userWithBranch();
        $branch = $user->branches()->first();
        $supplier = Supplier::factory()->create(['is_active' => true]);
        $product = Product::factory()->create(['is_active' => true]);
        $batch = ProductBatch::factory()->create([
            'product_id' => $product->id,
            'batch_number' => 'B-001',
            'purchase_price' => 10.00,
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->postJson(route('purchase.add'), [
            'branch_id' => $branch->id,
            'supplier_id' => $supplier->id,
            'purchase_date' => '2026-12-25',
            'paid_amount' => 0,
            'notes' => 'With items',
            'items' => [
                [
                    'product_id' => $product->id,
                    'produt_batch_id' => $batch->id,
                    'quantity' => 2,
                    'unit_cost' => 10,
                    'discount_amount' => 1,
                    'tax_amount' => 0.5,
                ],
                [
                    'product_id' => $product->id,
                    'produt_batch_id' => null,
                    'quantity' => 1,
                    'unit_cost' => 5,
                    'discount_amount' => 0,
                    'tax_amount' => 0,
                ],
            ],
        ]);

        $response->assertCreated();
        $response->assertJsonPath('status', true);

        $purchase = Purchase::query()->with('items')->first();
        $this->assertNotNull($purchase);
        $this->assertCount(2, $purchase->items);
        $this->assertSame('25.00', $purchase->subtotal); // gross: 20 + 5
        $this->assertSame('1.00', $purchase->discount_amount);
        $this->assertSame('0.50', $purchase->tax_amount);
        $this->assertSame('24.50', $purchase->total_amount); // 25 - 1 + 0.5
        $this->assertSame('24.50', $purchase->balance_amount);
    }

    public function test_item_line_total_and_purchase_totals_are_backend_authoritative(): void
    {
        $user = $this->userWithBranch();
        $branch = $user->branches()->first();
        $supplier = Supplier::factory()->create(['is_active' => true]);
        $product = Product::factory()->create(['is_active' => true]);

        $response = $this->actingAs($user)->postJson(route('purchase.add'), [
            'branch_id' => $branch->id,
            'supplier_id' => $supplier->id,
            'purchase_date' => '2026-12-25',
            'paid_amount' => 0,
            // bogus totals should be ignored when items provided
            'subtotal' => 9999,
            'discount_amount' => 9999,
            'tax_amount' => 9999,
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 3,
                    'unit_cost' => 2.5,
                    'discount_amount' => 0.5,
                    'tax_amount' => 0.25,
                ],
            ],
        ]);

        $response->assertCreated();
        $purchase = Purchase::query()->with('items')->firstOrFail();
        $item = $purchase->items->firstOrFail();

        $this->assertSame('7.50', $purchase->subtotal);
        $this->assertSame('0.50', $purchase->discount_amount);
        $this->assertSame('0.25', $purchase->tax_amount);
        $this->assertSame('7.25', $purchase->total_amount);
        $this->assertSame('7.25', $item->line_total);
    }

    public function test_cannot_create_purchase_item_with_batch_from_another_product(): void
    {
        $user = $this->userWithBranch();
        $branch = $user->branches()->first();
        $supplier = Supplier::factory()->create(['is_active' => true]);
        $productA = Product::factory()->create(['is_active' => true]);
        $productB = Product::factory()->create(['is_active' => true]);
        $batchB = ProductBatch::factory()->create(['product_id' => $productB->id, 'is_active' => true]);

        $response = $this->actingAs($user)->postJson(route('purchase.add'), [
            'branch_id' => $branch->id,
            'supplier_id' => $supplier->id,
            'purchase_date' => '2026-12-25',
            'items' => [
                [
                    'product_id' => $productA->id,
                    'produt_batch_id' => $batchB->id,
                    'quantity' => 1,
                    'unit_cost' => 1,
                ],
            ],
        ]);

        $response->assertStatus(422);
        $this->assertDatabaseCount('purchases', 0);
        $this->assertDatabaseCount('purchase_items', 0);
    }

    public function test_user_can_update_draft_purchase_items_and_totals_are_recalculated(): void
    {
        $user = $this->userWithBranch();
        $branch = $user->branches()->first();
        $supplier = Supplier::factory()->create(['is_active' => true]);
        $product = Product::factory()->create(['is_active' => true]);

        $create = $this->actingAs($user)->postJson(route('purchase.add'), [
            'branch_id' => $branch->id,
            'supplier_id' => $supplier->id,
            'purchase_date' => '2026-12-25',
            'paid_amount' => 0,
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 2,
                    'unit_cost' => 10,
                    'discount_amount' => 0,
                    'tax_amount' => 0,
                ],
            ],
        ])->assertCreated();

        $purchase = Purchase::query()->with('items')->firstOrFail();
        $itemId = $purchase->items->first()->id;
        PurchasePayment::factory()->create([
            'purchase_id' => $purchase->id,
            'user_id' => $user->id,
            'amount' => 5,
            'payment_method' => 'cash',
        ]);

        // Client-supplied paid_amount must be ignored; payment records are the source of truth.
        $response = $this->actingAs($user)->putJson(route('purchase.update', $purchase->id), [
            'branch_id' => $branch->id,
            'supplier_id' => $supplier->id,
            'purchase_date' => '2026-12-25',
            'paid_amount' => 999,
            'items' => [
                [
                    'id' => $itemId,
                    'product_id' => $product->id,
                    'quantity' => 3,
                    'unit_cost' => 10,
                    'discount_amount' => 1,
                    'tax_amount' => 2,
                ],
                [
                    'product_id' => $product->id,
                    'quantity' => 1,
                    'unit_cost' => 4,
                    'discount_amount' => 0,
                    'tax_amount' => 0,
                ],
            ],
        ]);

        $response->assertOk();
        $purchase->refresh()->load('items');
        $this->assertCount(2, $purchase->items);
        // item1 gross 30 -1 +2 = 31, item2 gross 4 = 4, total 35
        $this->assertSame('34.00', $purchase->subtotal);
        $this->assertSame('1.00', $purchase->discount_amount);
        $this->assertSame('2.00', $purchase->tax_amount);
        $this->assertSame('35.00', $purchase->total_amount);
        $this->assertSame('5.00', $purchase->paid_amount);
        $this->assertSame('30.00', $purchase->balance_amount);
    }

    public function test_cannot_remove_purchase_item_that_has_received_quantity(): void
    {
        $user = $this->userWithBranch();
        $branch = $user->branches()->first();
        $supplier = Supplier::factory()->create(['is_active' => true]);
        $product = Product::factory()->create(['is_active' => true]);

        $purchase = Purchase::factory()->create([
            'branch_id' => $branch->id,
            'supplier_id' => $supplier->id,
            'user_id' => $user->id,
            'status' => 'draft',
            'subtotal' => 10,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'total_amount' => 10,
            'paid_amount' => 0,
            'balance_amount' => 10,
        ]);

        $item = $purchase->items()->create([
            'product_id' => $product->id,
            'produt_batch_id' => null,
            'quantity' => 2,
            'received_quantity' => 1,
            'unit_cost' => 5,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'line_total' => 10,
        ]);

        $response = $this->actingAs($user)->putJson(route('purchase.update', $purchase->id), [
            'branch_id' => $branch->id,
            'supplier_id' => $supplier->id,
            'purchase_date' => $purchase->purchase_date->format('Y-m-d'),
            'paid_amount' => 0,
            'items' => [], // attempt remove
        ]);

        $response->assertStatus(422);
        $this->assertDatabaseHas('purchase_items', ['id' => $item->id]);
    }

    public function test_product_search_and_batch_lookup_endpoints_return_accessible_data(): void
    {
        $user = $this->userWithBranch();
        $product = Product::factory()->create(['name' => 'Amoxicillin 500mg', 'sku' => 'AMX500', 'is_active' => true]);
        $batch = ProductBatch::factory()->create(['product_id' => $product->id, 'batch_number' => 'LOT-1', 'is_active' => true, 'expiry_date' => now()->addYear()->toDateString()]);

        $search = $this->actingAs($user)->getJson(route('purchase.products.search', ['q' => 'Amox']));
        $search->assertOk();
        $search->assertJsonFragment(['name' => 'Amoxicillin 500mg']);

        $batches = $this->actingAs($user)->getJson(route('purchase.products.batches', $product->id));
        $batches->assertOk();
        $batches->assertJsonFragment(['batch_number' => 'LOT-1']);
    }

    private function userWithBranch(): User
    {
        $user = User::factory()->create();
        $branch = Branch::factory()->create();
        $user->branches()->attach($branch->id, ['is_default' => true]);

        return $user;
    }
}
