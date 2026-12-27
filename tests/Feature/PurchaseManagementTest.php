<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PurchaseManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_view_purchases_page(): void
    {
        $user = $this->userWithBranch();

        $response = $this->actingAs($user)->get(route('purchase.all'));

        $response->assertOk();
        $response->assertViewIs('webapp.purchase.app');
    }

    public function test_guest_cannot_access_purchases_page(): void
    {
        $this->get(route('purchase.all'))->assertRedirect(route('login'));
    }

    public function test_purchase_index_returns_datatable_json_for_accessible_branch_only(): void
    {
        $user = $this->userWithBranch();
        $branch = $user->branches()->first();
        $otherBranch = Branch::factory()->create();

        $supplier = Supplier::factory()->create(['name' => 'Acme Supplier']);
        $otherSupplier = Supplier::factory()->create(['name' => 'Other Supplier']);

        $visible = Purchase::factory()->create([
            'branch_id' => $branch->id,
            'supplier_id' => $supplier->id,
            'user_id' => $user->id,
            'purchase_number' => 'PUR-20260101-0001',
            'status' => 'draft',
        ]);

        $hidden = Purchase::factory()->create([
            'branch_id' => $otherBranch->id,
            'supplier_id' => $otherSupplier->id,
            'user_id' => $user->id,
            'purchase_number' => 'PUR-20260101-9999',
            'status' => 'draft',
        ]);

        $response = $this->actingAs($user)->getJson(route('purchase.all'), [
            'HTTP_X-Requested-With' => 'XMLHttpRequest',
        ]);

        $response->assertOk();
        $response->assertJsonFragment(['purchase_number' => $visible->purchase_number]);
        $response->assertJsonMissing(['purchase_number' => $hidden->purchase_number]);
    }

    public function test_user_can_create_draft_purchase_and_system_generates_number_and_totals(): void
    {
        $user = $this->userWithBranch();
        $branch = $user->branches()->first();
        $supplier = Supplier::factory()->create(['is_active' => true]);

        $response = $this->actingAs($user)->postJson(route('purchase.add'), [
            'branch_id' => $branch->id,
            'supplier_id' => $supplier->id,
            'supplier_invoice_number' => 'INV-100',
            'purchase_date' => '2026-12-25',
            'due_date' => '2026-12-30',
            'subtotal' => 1000,
            'discount_amount' => 50,
            'tax_amount' => 25,
            'notes' => 'Header only draft',
        ]);

        $response->assertCreated();
        $response->assertJsonPath('status', true);

        $purchase = Purchase::query()->first();
        $this->assertNotNull($purchase);
        $this->assertSame($user->id, $purchase->user_id);
        $this->assertSame('draft', $purchase->status);
        $this->assertStringStartsWith('PUR-20261225-', $purchase->purchase_number);
        $this->assertSame('1000.00', $purchase->subtotal);
        $this->assertSame('50.00', $purchase->discount_amount);
        $this->assertSame('25.00', $purchase->tax_amount);
        $this->assertSame('975.00', $purchase->total_amount);
        $this->assertSame('0.00', $purchase->paid_amount);
        $this->assertSame('975.00', $purchase->balance_amount);
        $this->assertNull($purchase->received_at);
    }

    public function test_user_cannot_create_purchase_for_unassigned_branch(): void
    {
        $user = $this->userWithBranch();
        $otherBranch = Branch::factory()->create();
        $supplier = Supplier::factory()->create(['is_active' => true]);

        $response = $this->actingAs($user)->postJson(route('purchase.add'), [
            'branch_id' => $otherBranch->id,
            'supplier_id' => $supplier->id,
            'purchase_date' => '2026-12-25',
            'subtotal' => 100,
            'discount_amount' => 0,
            'tax_amount' => 0,
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['branch_id']);
        $this->assertDatabaseCount('purchases', 0);
    }

    public function test_user_can_update_draft_purchase_header(): void
    {
        $user = $this->userWithBranch();
        $branch = $user->branches()->first();
        $supplier = Supplier::factory()->create(['is_active' => true]);
        $supplier2 = Supplier::factory()->create(['is_active' => true]);

        $purchase = Purchase::factory()->create([
            'branch_id' => $branch->id,
            'supplier_id' => $supplier->id,
            'user_id' => $user->id,
            'status' => 'draft',
            'purchase_number' => 'PUR-20261225-0001',
            'subtotal' => 100,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'total_amount' => 100,
            'paid_amount' => 0,
            'balance_amount' => 100,
        ]);

        $response = $this->actingAs($user)->putJson(route('purchase.update', $purchase->id), [
            'branch_id' => $branch->id,
            'supplier_id' => $supplier2->id,
            'supplier_invoice_number' => 'INV-UPDATED',
            'purchase_date' => '2026-12-26',
            'due_date' => '2026-12-31',
            'subtotal' => 200,
            'discount_amount' => 10,
            'tax_amount' => 5,
            'notes' => 'Updated',
        ]);

        $response->assertOk();
        $purchase->refresh();
        $this->assertSame($supplier2->id, $purchase->supplier_id);
        $this->assertSame('INV-UPDATED', $purchase->supplier_invoice_number);
        $this->assertSame('200.00', $purchase->subtotal);
        $this->assertSame('10.00', $purchase->discount_amount);
        $this->assertSame('5.00', $purchase->tax_amount);
        $this->assertSame('195.00', $purchase->total_amount);
        $this->assertSame('195.00', $purchase->balance_amount);
        $this->assertSame('PUR-20261225-0001', $purchase->purchase_number);
    }

    public function test_received_purchase_cannot_be_updated_or_deleted(): void
    {
        $user = $this->userWithBranch();
        $branch = $user->branches()->first();
        $supplier = Supplier::factory()->create(['is_active' => true]);
        $purchase = Purchase::factory()->received()->create([
            'branch_id' => $branch->id,
            'supplier_id' => $supplier->id,
            'user_id' => $user->id,
        ]);

        $update = $this->actingAs($user)->putJson(route('purchase.update', $purchase->id), [
            'branch_id' => $branch->id,
            'supplier_id' => $supplier->id,
            'purchase_date' => '2026-12-25',
            'subtotal' => 100,
            'discount_amount' => 0,
            'tax_amount' => 0,
        ]);

        $update->assertStatus(409);

        $delete = $this->actingAs($user)->deleteJson(route('purchase.delete', $purchase->id));
        $delete->assertStatus(409);
        $this->assertDatabaseHas('purchases', ['id' => $purchase->id]);
    }

    public function test_user_cannot_view_or_edit_purchase_from_unassigned_branch(): void
    {
        $user = $this->userWithBranch();
        $otherBranch = Branch::factory()->create();
        $supplier = Supplier::factory()->create();
        $purchase = Purchase::factory()->create([
            'branch_id' => $otherBranch->id,
            'supplier_id' => $supplier->id,
            'user_id' => $user->id,
        ]);

        $this->actingAs($user)->getJson(route('purchase.view', $purchase->id))->assertForbidden();
        $this->actingAs($user)->getJson(route('purchase.edit', $purchase->id))->assertForbidden();
        $this->actingAs($user)->deleteJson(route('purchase.delete', $purchase->id))->assertForbidden();
    }

    public function test_user_can_delete_editable_draft_purchase(): void
    {
        $user = $this->userWithBranch();
        $branch = $user->branches()->first();
        $supplier = Supplier::factory()->create();
        $purchase = Purchase::factory()->create([
            'branch_id' => $branch->id,
            'supplier_id' => $supplier->id,
            'user_id' => $user->id,
            'status' => 'draft',
            'received_at' => null,
        ]);

        $response = $this->actingAs($user)->deleteJson(route('purchase.delete', $purchase->id));

        $response->assertOk();
        $this->assertDatabaseMissing('purchases', ['id' => $purchase->id]);
    }

    public function test_discount_cannot_exceed_subtotal(): void
    {
        $user = $this->userWithBranch();
        $branch = $user->branches()->first();
        $supplier = Supplier::factory()->create(['is_active' => true]);

        $response = $this->actingAs($user)->postJson(route('purchase.add'), [
            'branch_id' => $branch->id,
            'supplier_id' => $supplier->id,
            'purchase_date' => '2026-12-25',
            'subtotal' => 100,
            'discount_amount' => 200,
            'tax_amount' => 0,
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['discount_amount']);
    }

    private function userWithBranch(): User
    {
        $user = User::factory()->create();
        $branch = Branch::factory()->create();
        $user->branches()->attach($branch->id, ['is_default' => true]);

        return $user;
    }
}
