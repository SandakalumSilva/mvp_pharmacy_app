<?php

namespace Tests\Feature;

use App\Interfaces\PurchasePaymentInterface;
use App\Models\Branch;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\PurchasePayment;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class PurchasePaymentManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_payment_index_returns_datatable_json_for_purchase(): void
    {
        [$user, $purchase] = $this->purchaseContext();
        $payment = PurchasePayment::factory()->create([
            'purchase_id' => $purchase->id,
            'user_id' => $user->id,
            'payment_method' => 'cash',
            'amount' => 100,
            'reference_number' => 'REF-001',
            'paid_at' => now(),
        ]);
        $this->syncPurchaseTotals($purchase);

        $response = $this->actingAs($user)->getJson(route('purchase.payments.index', $purchase->id), [
            'HTTP_X-Requested-With' => 'XMLHttpRequest',
        ]);

        $response->assertOk();
        $response->assertJsonFragment(['reference_number' => 'REF-001']);
        $response->assertJsonFragment(['id' => $payment->id]);
    }

    public function test_user_can_record_payment_and_purchase_totals_are_recalculated(): void
    {
        [$user, $purchase] = $this->purchaseContext(['total_amount' => 1000, 'subtotal' => 1000, 'balance_amount' => 1000]);

        $response = $this->actingAs($user)->postJson(route('purchase.payments.store', $purchase->id), [
            'payment_method' => 'cash',
            'amount' => 250.50,
            'reference_number' => 'CASH-1',
            'paid_at' => now()->format('Y-m-d H:i:s'),
            'notes' => 'First installment',
        ]);

        $response->assertCreated();
        $response->assertJsonPath('status', true);

        $purchase->refresh();
        $this->assertSame('250.50', $purchase->paid_amount);
        $this->assertSame('749.50', $purchase->balance_amount);
        $this->assertDatabaseHas('purchase_pyments', [
            'purchase_id' => $purchase->id,
            'user_id' => $user->id,
            'amount' => '250.50',
            'payment_method' => 'cash',
        ]);
    }

    public function test_payment_requires_valid_method_amount_and_date(): void
    {
        [$user, $purchase] = $this->purchaseContext();

        $response = $this->actingAs($user)->postJson(route('purchase.payments.store', $purchase->id), [
            'payment_method' => 'bitcoin',
            'amount' => '',
            'paid_at' => 'not-a-date',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['payment_method', 'amount', 'paid_at']);
    }

    public function test_negative_and_zero_amounts_are_rejected(): void
    {
        [$user, $purchase] = $this->purchaseContext();

        $zero = $this->actingAs($user)->postJson(route('purchase.payments.store', $purchase->id), [
            'payment_method' => 'cash',
            'amount' => 0,
            'paid_at' => now()->toDateTimeString(),
        ]);
        $zero->assertStatus(422)->assertJsonValidationErrors(['amount']);

        $negative = $this->actingAs($user)->postJson(route('purchase.payments.store', $purchase->id), [
            'payment_method' => 'cash',
            'amount' => -10,
            'paid_at' => now()->toDateTimeString(),
        ]);
        $negative->assertStatus(422)->assertJsonValidationErrors(['amount']);
    }

    public function test_overpayment_is_prevented(): void
    {
        [$user, $purchase] = $this->purchaseContext(['total_amount' => 500, 'subtotal' => 500, 'balance_amount' => 500]);

        $response = $this->actingAs($user)->postJson(route('purchase.payments.store', $purchase->id), [
            'payment_method' => 'bank_transfer',
            'amount' => 600,
            'paid_at' => now()->toDateTimeString(),
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['amount']);
        $this->assertDatabaseCount('purchase_pyments', 0);
    }

    public function test_reference_number_max_length_is_validated(): void
    {
        [$user, $purchase] = $this->purchaseContext();

        $response = $this->actingAs($user)->postJson(route('purchase.payments.store', $purchase->id), [
            'payment_method' => 'card',
            'amount' => 10,
            'reference_number' => str_repeat('A', 101),
            'paid_at' => now()->toDateTimeString(),
        ]);

        $response->assertStatus(422)->assertJsonValidationErrors(['reference_number']);
    }

    public function test_authenticated_user_is_assigned_and_client_user_id_is_ignored(): void
    {
        [$user, $purchase] = $this->purchaseContext();
        $otherUser = User::factory()->create();

        $response = $this->actingAs($user)->postJson(route('purchase.payments.store', $purchase->id), [
            'user_id' => $otherUser->id,
            'payment_method' => 'cash',
            'amount' => 50,
            'paid_at' => now()->toDateTimeString(),
        ]);

        $response->assertCreated();
        $this->assertDatabaseHas('purchase_pyments', [
            'purchase_id' => $purchase->id,
            'user_id' => $user->id,
            'amount' => '50.00',
        ]);
    }

    public function test_user_can_view_payment_details_for_same_purchase(): void
    {
        [$user, $purchase] = $this->purchaseContext();
        $payment = PurchasePayment::factory()->create([
            'purchase_id' => $purchase->id,
            'user_id' => $user->id,
            'payment_method' => 'cheque',
            'amount' => 75,
            'reference_number' => 'CHQ-1',
        ]);

        $response = $this->actingAs($user)->getJson(route('purchase.payments.show', [$purchase->id, $payment->id]));

        $response->assertOk();
        $response->assertJsonPath('id', $payment->id);
        $response->assertJsonPath('reference_number', 'CHQ-1');
        $response->assertJsonPath('payment_method', 'cheque');
    }

    public function test_user_can_update_payment_and_totals_are_recalculated(): void
    {
        [$user, $purchase] = $this->purchaseContext(['total_amount' => 1000, 'subtotal' => 1000, 'balance_amount' => 1000]);
        $payment = PurchasePayment::factory()->create([
            'purchase_id' => $purchase->id,
            'user_id' => $user->id,
            'payment_method' => 'cash',
            'amount' => 200,
            'paid_at' => now()->subDay(),
        ]);
        $this->syncPurchaseTotals($purchase);

        $response = $this->actingAs($user)->putJson(route('purchase.payments.update', [$purchase->id, $payment->id]), [
            'payment_method' => 'card',
            'amount' => 350,
            'reference_number' => 'CARD-22',
            'paid_at' => now()->toDateTimeString(),
            'notes' => 'Updated amount',
        ]);

        $response->assertOk();
        $purchase->refresh();
        $payment->refresh();
        $this->assertSame('350.00', $payment->amount);
        $this->assertSame('card', $payment->payment_method);
        $this->assertSame('350.00', $purchase->paid_amount);
        $this->assertSame('650.00', $purchase->balance_amount);
    }

    public function test_update_cannot_overpay_when_excluding_current_payment(): void
    {
        [$user, $purchase] = $this->purchaseContext(['total_amount' => 500, 'subtotal' => 500, 'balance_amount' => 500]);
        $p1 = PurchasePayment::factory()->create(['purchase_id' => $purchase->id, 'user_id' => $user->id, 'amount' => 200, 'payment_method' => 'cash']);
        $p2 = PurchasePayment::factory()->create(['purchase_id' => $purchase->id, 'user_id' => $user->id, 'amount' => 100, 'payment_method' => 'cash']);
        $this->syncPurchaseTotals($purchase);

        $response = $this->actingAs($user)->putJson(route('purchase.payments.update', [$purchase->id, $p2->id]), [
            'payment_method' => 'cash',
            'amount' => 350, // 200 existing other + 350 = 550 > 500
            'paid_at' => now()->toDateTimeString(),
        ]);

        $response->assertStatus(422)->assertJsonValidationErrors(['amount']);
        $this->assertSame('100.00', $p2->fresh()->amount);
    }

    public function test_user_can_delete_payment_and_totals_are_recalculated(): void
    {
        [$user, $purchase] = $this->purchaseContext(['total_amount' => 500, 'subtotal' => 500, 'balance_amount' => 500]);
        $payment = PurchasePayment::factory()->create([
            'purchase_id' => $purchase->id,
            'user_id' => $user->id,
            'amount' => 125,
            'payment_method' => 'cash',
        ]);
        $this->syncPurchaseTotals($purchase);

        $response = $this->actingAs($user)->deleteJson(route('purchase.payments.destroy', [$purchase->id, $payment->id]));

        $response->assertOk();
        $this->assertDatabaseMissing('purchase_pyments', ['id' => $payment->id]);
        $purchase->refresh();
        $this->assertSame('0.00', $purchase->paid_amount);
        $this->assertSame('500.00', $purchase->balance_amount);
    }

    public function test_user_cannot_access_payment_from_unassigned_branch(): void
    {
        [$user, $purchase] = $this->purchaseContext();
        $payment = PurchasePayment::factory()->create(['purchase_id' => $purchase->id, 'user_id' => $user->id, 'amount' => 10, 'payment_method' => 'cash']);
        $this->syncPurchaseTotals($purchase);

        $otherUser = $this->userWithBranch();

        $this->actingAs($otherUser)->getJson(route('purchase.payments.index', $purchase->id))->assertForbidden();
        $this->actingAs($otherUser)->postJson(route('purchase.payments.store', $purchase->id), [
            'payment_method' => 'cash', 'amount' => 10, 'paid_at' => now()->toDateTimeString(),
        ])->assertForbidden();
        $this->actingAs($otherUser)->getJson(route('purchase.payments.show', [$purchase->id, $payment->id]))->assertForbidden();
        $this->actingAs($otherUser)->deleteJson(route('purchase.payments.destroy', [$purchase->id, $payment->id]))->assertForbidden();
    }

    public function test_payment_cannot_be_accessed_across_purchases(): void
    {
        [$user, $purchase] = $this->purchaseContext();
        [$user2, $otherPurchase] = $this->purchaseContext();
        // give user access to other branch too for a real cross-purchase case
        $otherPurchaseBranch = $otherPurchase->branch;
        $user->branches()->attach($otherPurchaseBranch->id);

        $payment = PurchasePayment::factory()->create(['purchase_id' => $otherPurchase->id, 'user_id' => $user2->id, 'amount' => 10, 'payment_method' => 'cash']);

        $response = $this->actingAs($user)->getJson(route('purchase.payments.show', [$purchase->id, $payment->id]));
        $response->assertStatus(404);
    }

    public function test_cannot_record_payment_for_non_draft_purchase(): void
    {
        [$user, $purchase] = $this->purchaseContext(['status' => 'received', 'received_at' => now()]);

        $response = $this->actingAs($user)->postJson(route('purchase.payments.store', $purchase->id), [
            'payment_method' => 'cash',
            'amount' => 10,
            'paid_at' => now()->toDateTimeString(),
        ]);

        $response->assertStatus(409);
        $this->assertDatabaseCount('purchase_pyments', 0);
    }

    public function test_activity_is_logged_for_payment_create_update_delete(): void
    {
        [$user, $purchase] = $this->purchaseContext(['total_amount' => 500, 'subtotal' => 500, 'balance_amount' => 500]);

        $this->actingAs($user)->postJson(route('purchase.payments.store', $purchase->id), [
            'payment_method' => 'cash',
            'amount' => 100,
            'paid_at' => now()->toDateTimeString(),
        ])->assertCreated();
        $payment = PurchasePayment::query()->first();

        $this->actingAs($user)->putJson(route('purchase.payments.update', [$purchase->id, $payment->id]), [
            'payment_method' => 'cash',
            'amount' => 120,
            'paid_at' => now()->toDateTimeString(),
        ])->assertOk();

        $this->actingAs($user)->deleteJson(route('purchase.payments.destroy', [$purchase->id, $payment->id]))->assertOk();

        $this->assertTrue(Activity::query()->where('log_name', 'purchase_payments')->where('event', 'created')->exists());
        $this->assertTrue(Activity::query()->where('log_name', 'purchase_payments')->where('event', 'updated')->exists());
        $this->assertTrue(Activity::query()->where('log_name', 'purchase_payments')->where('event', 'deleted')->exists());
    }

    public function test_payment_summary_endpoint_returns_current_totals(): void
    {
        [$user, $purchase] = $this->purchaseContext(['total_amount' => 300, 'subtotal' => 300, 'balance_amount' => 300]);
        PurchasePayment::factory()->create(['purchase_id' => $purchase->id, 'user_id' => $user->id, 'amount' => 50, 'payment_method' => 'cash']);
        $this->syncPurchaseTotals($purchase);

        $response = $this->actingAs($user)->getJson(route('purchase.payments.summary', $purchase->id));

        $response->assertOk();
        $response->assertJsonPath('paid_amount', '50.00');
        $response->assertJsonPath('balance_amount', '250.00');
    }

    public function test_purchase_sidebar_contains_only_purchase_and_batch_links(): void
    {
        $sidebar = view('layouts.sidebar')->render();

        $this->assertStringContainsString(route('purchase.all'), $sidebar);
        $this->assertStringContainsString(route('product_batch.all'), $sidebar);
        $this->assertStringNotContainsString('Purchase Items', $sidebar);
        $this->assertStringNotContainsString('Purchase Payments', $sidebar);
    }

    public function test_purchase_relationships_and_view_payload_include_items_and_payment_summary(): void
    {
        [$user, $purchase] = $this->purchaseContext(['total_amount' => 400, 'subtotal' => 400, 'balance_amount' => 400]);
        $product = Product::factory()->create(['is_active' => true]);
        $item = PurchaseItem::create([
            'purchase_id' => $purchase->id,
            'product_id' => $product->id,
            'quantity' => 2,
            'unit_cost' => 200,
            'line_total' => 400,
        ]);
        $payment = PurchasePayment::factory()->create([
            'purchase_id' => $purchase->id,
            'user_id' => $user->id,
            'amount' => 150,
            'payment_method' => 'cash',
        ]);
        $this->syncPurchaseTotals($purchase);

        $purchase->refresh()->load(['items', 'payments', 'branch', 'supplier', 'user']);
        $payment->refresh()->load(['purchase', 'user']);

        $this->assertTrue($purchase->items->contains('id', $item->id));
        $this->assertTrue($purchase->payments->contains('id', $payment->id));
        $this->assertTrue($payment->purchase->is($purchase));
        $this->assertTrue($payment->user->is($user));

        $this->actingAs($user)->getJson(route('purchase.view', $purchase->id))
            ->assertOk()
            ->assertJsonPath('purchase_number', $purchase->purchase_number)
            ->assertJsonPath('total_amount', '400.00')
            ->assertJsonPath('paid_amount', '150.00')
            ->assertJsonPath('balance_amount', '250.00')
            ->assertJsonPath('can_add_payment', true)
            ->assertJsonPath('payment_methods.cash', 'Cash')
            ->assertJsonPath('items.0.id', $item->id);
    }

    public function test_creating_a_purchase_does_not_create_a_payment(): void
    {
        $user = $this->userWithBranch();
        $branch = $user->branches()->first();
        $supplier = Supplier::factory()->create(['is_active' => true]);
        $product = Product::factory()->create(['is_active' => true]);

        $this->actingAs($user)->postJson(route('purchase.add'), [
            'branch_id' => $branch->id,
            'supplier_id' => $supplier->id,
            'purchase_date' => now()->toDateString(),
            'paid_amount' => 500,
            'items' => [['product_id' => $product->id, 'quantity' => 2, 'unit_cost' => 100]],
        ])->assertCreated();

        $purchase = Purchase::query()->firstOrFail();
        $this->assertDatabaseCount('purchase_pyments', 0);
        $this->assertSame('0.00', $purchase->paid_amount);
        $this->assertSame('200.00', $purchase->balance_amount);
    }

    public function test_multiple_payments_accumulate_and_purchase_datatable_reflects_totals(): void
    {
        [$user, $purchase] = $this->purchaseContext(['total_amount' => 300, 'subtotal' => 300, 'balance_amount' => 300]);

        foreach ([['cash', 100], ['card', 125], ['bank_transfer', 75]] as [$method, $amount]) {
            $this->actingAs($user)->postJson(route('purchase.payments.store', $purchase->id), [
                'payment_method' => $method,
                'amount' => $amount,
                'paid_at' => now()->toDateTimeString(),
            ])->assertCreated();
        }

        $purchase->refresh();
        $this->assertSame('300.00', $purchase->paid_amount);
        $this->assertSame('0.00', $purchase->balance_amount);
        $this->assertDatabaseCount('purchase_pyments', 3);

        $this->actingAs($user)->postJson(route('purchase.payments.store', $purchase->id), [
            'payment_method' => 'cash',
            'amount' => 1,
            'paid_at' => now()->toDateTimeString(),
        ])->assertStatus(422)->assertJsonValidationErrors(['amount']);

        $this->actingAs($user)->getJson(route('purchase.all'), ['HTTP_X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->assertJsonFragment(['paid_amount' => '$300.00'])
            ->assertJsonFragment(['balance_amount' => '$0.00']);
    }

    public function test_payment_history_only_returns_payments_for_selected_purchase(): void
    {
        [$user, $purchase] = $this->purchaseContext();
        [, $otherPurchase] = $this->purchaseContext();
        $user->branches()->attach($otherPurchase->branch_id);

        $own = PurchasePayment::factory()->create([
            'purchase_id' => $purchase->id,
            'user_id' => $user->id,
            'amount' => 25,
            'payment_method' => 'cash',
        ]);
        PurchasePayment::factory()->create([
            'purchase_id' => $otherPurchase->id,
            'user_id' => $user->id,
            'amount' => 50,
            'payment_method' => 'card',
        ]);

        $response = $this->actingAs($user)->getJson(route('purchase.payments.index', $purchase->id), [
            'HTTP_X-Requested-With' => 'XMLHttpRequest',
        ]);

        $response->assertOk();
        $this->assertEquals([$own->id], collect($response->json('data'))->pluck('id')->all());
    }

    public function test_purchase_total_cannot_be_lowered_below_amount_already_paid(): void
    {
        [$user, $purchase] = $this->purchaseContext(['total_amount' => 200, 'subtotal' => 200, 'balance_amount' => 200]);
        PurchasePayment::factory()->create([
            'purchase_id' => $purchase->id,
            'user_id' => $user->id,
            'amount' => 150,
            'payment_method' => 'cash',
        ]);
        $this->syncPurchaseTotals($purchase);
        $product = Product::factory()->create(['is_active' => true]);

        $this->actingAs($user)->putJson(route('purchase.update', $purchase->id), [
            'branch_id' => $purchase->branch_id,
            'supplier_id' => $purchase->supplier_id,
            'purchase_date' => now()->toDateString(),
            'items' => [['product_id' => $product->id, 'quantity' => 1, 'unit_cost' => 100]],
        ])->assertStatus(422)->assertJsonValidationErrors(['paid_amount']);

        $purchase->refresh();
        $this->assertSame('200.00', $purchase->total_amount);
        $this->assertSame('150.00', $purchase->paid_amount);
        $this->assertSame('50.00', $purchase->balance_amount);
        $this->assertCount(0, $purchase->items);
    }

    public function test_consecutive_payment_requests_cannot_exceed_purchase_total(): void
    {
        [$user, $purchase] = $this->purchaseContext(['total_amount' => 200, 'subtotal' => 200, 'balance_amount' => 200]);

        $this->actingAs($user)->postJson(route('purchase.payments.store', $purchase->id), [
            'payment_method' => 'cash',
            'amount' => 150,
            'paid_at' => now()->toDateTimeString(),
        ])->assertCreated();

        $this->actingAs($user)->postJson(route('purchase.payments.store', $purchase->id), [
            'payment_method' => 'card',
            'amount' => 100,
            'paid_at' => now()->toDateTimeString(),
        ])->assertStatus(422)->assertJsonValidationErrors(['amount']);

        $this->assertDatabaseCount('purchase_pyments', 1);
        $purchase->refresh();
        $this->assertSame('150.00', $purchase->paid_amount);
        $this->assertSame('50.00', $purchase->balance_amount);
    }

    public function test_failed_payment_transaction_rolls_back_totals_and_activity(): void
    {
        [$user, $purchase] = $this->purchaseContext(['total_amount' => 500, 'subtotal' => 500, 'balance_amount' => 500]);

        $this->mock(PurchasePaymentInterface::class, function ($mock) {
            $mock->shouldReceive('sumForPurchase')->once()->andReturn(0.0);
            $mock->shouldReceive('create')->once()->andThrow(new RuntimeException('Simulated database failure'));
        });

        $this->actingAs($user)->postJson(route('purchase.payments.store', $purchase->id), [
            'payment_method' => 'cash',
            'amount' => 100,
            'paid_at' => now()->toDateTimeString(),
        ])->assertStatus(409);

        $this->assertDatabaseCount('purchase_pyments', 0);
        $purchase->refresh();
        $this->assertSame('0.00', $purchase->paid_amount);
        $this->assertSame('500.00', $purchase->balance_amount);
        $this->assertSame(0, Activity::query()->where('log_name', 'purchase_payments')->count());
    }

    public function test_purchase_view_contains_integrated_payment_modals_and_fields(): void
    {
        [$user] = $this->purchaseContext();

        $this->actingAs($user)->get(route('purchase.all'))
            ->assertOk()
            ->assertSee('id="purchasePaymentSection"', false)
            ->assertSee('id="openPurchasePaymentAddModal"', false)
            ->assertSee('id="purchasePaymentAddModal"', false)
            ->assertSee('id="purchasePaymentViewModal"', false)
            ->assertSee('id="purchasePaymentEditModal"', false)
            ->assertSee('id="payment_add_amount"', false)
            ->assertSee('id="payment_add_payment_method"', false)
            ->assertSee('id="payment_add_paid_at"', false)
            ->assertSee('id="purchasePaymentEditForm"', false)
            ->assertDontSee('name="purchase_id"', false)
            ->assertDontSee('name="user_id"', false);
    }

    public function test_browser_visit_to_payment_index_renders_purchase_view_with_payments(): void
    {
        [$user, $purchase] = $this->purchaseContext(['total_amount' => 400, 'subtotal' => 400, 'balance_amount' => 400]);
        PurchasePayment::factory()->create([
            'purchase_id' => $purchase->id,
            'user_id' => $user->id,
            'amount' => 125,
            'payment_method' => 'cash',
            'reference_number' => 'REF-BROWSER-1',
        ]);
        $this->syncPurchaseTotals($purchase);

        $response = $this->actingAs($user)->get(route('purchase.payments.index', $purchase->id));

        $response->assertOk()
            ->assertViewIs('webapp.purchase.app')
            ->assertViewHas('initialViewPurchaseId', $purchase->id)
            ->assertSee('id="purchaseViewModal"', false)
            ->assertSee('id="purchasePaymentSection"', false)
            ->assertSee('id="purchasePaymentTable"', false)
            ->assertSee('window.__initialPurchaseViewId = '.$purchase->id, false)
            ->assertSee('Payment History');

        $this->assertStringStartsWith('<!DOCTYPE html>', trim($response->getContent()));
    }

    public function test_ajax_payment_index_returns_datatables_json(): void
    {
        [$user, $purchase] = $this->purchaseContext();
        $payment = PurchasePayment::factory()->create([
            'purchase_id' => $purchase->id,
            'user_id' => $user->id,
            'amount' => 75,
            'payment_method' => 'card',
            'reference_number' => 'REF-AJAX-1',
        ]);

        $this->actingAs($user)->get(route('purchase.payments.index', $purchase->id), [
            'HTTP_X-Requested-With' => 'XMLHttpRequest',
            'draw' => 1,
        ])->assertOk()
            ->assertJsonPath('recordsTotal', 1)
            ->assertJsonPath('data.0.id', $payment->id)
            ->assertJsonPath('data.0.reference_number_display', 'REF-AJAX-1');
    }

    public function test_browser_visit_to_payment_index_for_inaccessible_branch_is_forbidden(): void
    {
        [$user, $purchase] = $this->purchaseContext();
        $outsider = User::factory()->create();

        $this->actingAs($outsider)->get(route('purchase.payments.index', $purchase->id))
            ->assertForbidden();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array{0: User, 1: Purchase}
     */
    private function purchaseContext(array $overrides = []): array
    {
        $user = $this->userWithBranch();
        $branch = $user->branches()->first();
        $supplier = Supplier::factory()->create(['is_active' => true]);

        $purchase = Purchase::factory()->create(array_merge([
            'branch_id' => $branch->id,
            'supplier_id' => $supplier->id,
            'user_id' => $user->id,
            'status' => 'draft',
            'subtotal' => 1000,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'total_amount' => 1000,
            'paid_amount' => 0,
            'balance_amount' => 1000,
            'received_at' => null,
        ], $overrides));

        return [$user, $purchase];
    }

    private function userWithBranch(): User
    {
        $user = User::factory()->create();
        $branch = Branch::factory()->create();
        $user->branches()->attach($branch->id, ['is_default' => true]);

        return $user;
    }

    private function syncPurchaseTotals(Purchase $purchase): void
    {
        $paid = round((float) PurchasePayment::query()->where('purchase_id', $purchase->id)->sum('amount'), 2);
        $purchase->forceFill([
            'paid_amount' => $paid,
            'balance_amount' => round((float) $purchase->total_amount - $paid, 2),
        ])->save();
    }
}
