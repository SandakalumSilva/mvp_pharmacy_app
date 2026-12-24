<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Customer;
use App\Models\User;
use Database\Seeders\CustomerSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CustomerManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['dashboard.view', 'customers.view', 'customers.create', 'customers.update', 'customers.delete'] as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        $role = Role::create(['name' => 'Pharmacist', 'guard_name' => 'web'])
            ->givePermissionTo(['customers.view', 'customers.create', 'customers.update', 'customers.delete']);

        $this->user = User::factory()->create();
        $this->user->assignRole($role);
        $this->actingAs($this->user);
    }

    /** @param array<string, mixed> $overrides */
    private function customerPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'John Silva',
            'phone' => '+92-300-1234567',
            'email' => 'john.silva@example.com',
            'date_of_birth' => '1990-05-15',
            'address' => '12 Main Street',
            'city' => 'Lahore',
            'notes' => 'Regular customer.',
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
                ['data' => 'phone', 'name' => 'phone', 'searchable' => 'true', 'orderable' => 'false'],
                ['data' => 'email', 'name' => 'email', 'searchable' => 'true', 'orderable' => 'false'],
                ['data' => 'city', 'name' => 'city', 'searchable' => 'true', 'orderable' => 'true'],
                ['data' => 'date_of_birth', 'name' => 'date_of_birth', 'searchable' => 'false', 'orderable' => 'true'],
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
        ])->get(route('customer.all').'?'.http_build_query($this->dataTableParams($extra)));
    }

    public function test_customer_listing_page_and_server_side_datatable(): void
    {
        $customer = Customer::factory()->create(['name' => 'John Silva', 'city' => 'Lahore']);

        $this->get(route('customer.all'))
            ->assertOk()
            ->assertSee('Customer Management')
            ->assertSee('Manage your pharmacy customers and their contact information.')
            ->assertSee('Add Customer')
            ->assertSee('customerTable')
            ->assertSee('customerAddModal')
            ->assertSee('customerViewModal')
            ->assertSee('customerEditModal')
            ->assertSee('customerAddForm')
            ->assertSee('customerEditForm')
            ->assertSee('saveCustomerBtn')
            ->assertSee('updateCustomerBtn')
            ->assertSee('Lahore');

        $response = $this->dataTableResponse();

        $response->assertOk()
            ->assertJsonPath('recordsTotal', 1)
            ->assertJsonPath('recordsFiltered', 1)
            ->assertJsonPath('data.0.name', 'John Silva')
            ->assertJsonPath('data.0.city', 'Lahore');

        $this->assertStringContainsString('Active', $response->json('data.0.is_active'));
        $this->assertStringContainsString('view-customer', $response->json('data.0.action'));
        $this->assertStringContainsString('edit-customer', $response->json('data.0.action'));
        $this->assertStringContainsString('delete-customer', $response->json('data.0.action'));
        $this->assertNotNull($customer->created_at);
    }

    public function test_datatable_search_supports_name_phone_email_and_city(): void
    {
        $customer = Customer::factory()->create([
            'name' => 'John Silva',
            'phone' => '+92-300-1234567',
            'email' => 'john.silva@example.com',
            'city' => 'Lahore',
        ]);
        Customer::factory()->create([
            'name' => 'Sarah Williams',
            'phone' => '+92-321-9999999',
            'email' => 'sarah.williams@example.com',
            'city' => 'Karachi',
        ]);

        foreach (['John Silva', '+92-300-1234567', 'john.silva@', 'Lahore'] as $keyword) {
            $response = $this->dataTableResponse(['search' => ['value' => $keyword, 'regex' => 'false']]);
            $response->assertOk();
            $this->assertSame(1, $response->json('recordsFiltered'), "Search keyword: {$keyword}");
            $this->assertSame($customer->id, $response->json('data.0.id'));
        }
    }

    public function test_datatable_filters_by_status_and_city(): void
    {
        $inactive = Customer::factory()->create(['city' => 'Lahore', 'is_active' => false]);
        Customer::factory()->create(['city' => 'Karachi', 'is_active' => true]);

        $this->dataTableResponse(['is_active' => '0'])
            ->assertOk()
            ->assertJsonPath('recordsFiltered', 1)
            ->assertJsonPath('data.0.id', $inactive->id);

        $this->dataTableResponse(['city' => 'Lahore'])
            ->assertOk()
            ->assertJsonPath('recordsFiltered', 1)
            ->assertJsonPath('data.0.id', $inactive->id);

        $this->dataTableResponse(['is_active' => '1', 'city' => 'Lahore'])
            ->assertOk()
            ->assertJsonPath('recordsFiltered', 0);
    }

    public function test_customer_can_be_created_and_activity_is_logged(): void
    {
        $response = $this->postJson(route('customer.add'), $this->customerPayload());

        $response->assertCreated()->assertJsonPath('status', true);

        $this->assertDatabaseHas('customers', [
            'name' => 'John Silva',
            'phone' => '+92-300-1234567',
            'email' => 'john.silva@example.com',
            'date_of_birth' => '1990-05-15 00:00:00',
            'address' => '12 Main Street',
            'city' => 'Lahore',
            'notes' => 'Regular customer.',
            'is_active' => 1,
        ]);

        $customer = Customer::where('name', 'John Silva')->firstOrFail();

        $this->assertDatabaseHas('activity_log', [
            'log_name' => 'customers',
            'event' => 'created',
            'subject_type' => Customer::class,
            'subject_id' => $customer->id,
            'causer_id' => $this->user->id,
        ]);
    }

    public function test_required_name_and_max_length_validation(): void
    {
        $this->postJson(route('customer.add'), ['name' => '   '])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name']);

        $this->postJson(route('customer.add'), $this->customerPayload(['name' => str_repeat('a', 181)]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name']);
    }

    public function test_phone_email_and_future_date_of_birth_validation(): void
    {
        $this->postJson(route('customer.add'), $this->customerPayload(['phone' => '+44 (20) 7946-0958']))
            ->assertCreated();
        $this->assertDatabaseHas('customers', ['phone' => '+44 (20) 7946-0958']);

        $this->postJson(route('customer.add'), $this->customerPayload([
            'name' => 'Another Customer',
            'phone' => str_repeat('1', 31),
            'email' => 'not-an-email',
            'date_of_birth' => now()->addDay()->toDateString(),
        ]))->assertUnprocessable()->assertJsonValidationErrors(['phone', 'email', 'date_of_birth']);
    }

    public function test_ajax_validation_errors_return_422_json(): void
    {
        $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'application/json'])
            ->post(route('customer.add'), [])
            ->assertUnprocessable()
            ->assertJsonStructure(['message', 'errors' => ['name']]);
    }

    public function test_customer_details_can_be_viewed(): void
    {
        $customer = Customer::factory()->create($this->customerPayload());

        $this->getJson(route('customer.view', $customer->id))
            ->assertOk()
            ->assertJsonPath('id', $customer->id)
            ->assertJsonPath('name', 'John Silva')
            ->assertJsonPath('phone', '+92-300-1234567')
            ->assertJsonPath('email', 'john.silva@example.com')
            ->assertJsonPath('date_of_birth', '1990-05-15')
            ->assertJsonPath('city', 'Lahore')
            ->assertJsonPath('is_active', true);
    }

    public function test_customer_edit_endpoint_returns_current_values(): void
    {
        $customer = Customer::factory()->create(['is_active' => false]);

        $this->getJson(route('customer.edit', $customer->id))
            ->assertOk()
            ->assertJsonPath('id', $customer->id)
            ->assertJsonPath('name', $customer->name)
            ->assertJsonPath('is_active', false);
    }

    public function test_customer_can_be_updated_and_logs_activity(): void
    {
        $customer = Customer::factory()->create();

        $this->putJson(route('customer.update', $customer->id), $this->customerPayload([
            'name' => 'Updated Customer',
            'is_active' => 0,
        ]))->assertOk()->assertJsonPath('status', true);

        $this->assertDatabaseHas('customers', ['id' => $customer->id, 'name' => 'Updated Customer', 'is_active' => 0]);
        $this->assertDatabaseHas('activity_log', [
            'log_name' => 'customers',
            'event' => 'deactivated',
            'subject_id' => $customer->id,
        ]);
    }

    public function test_update_rejects_invalid_email(): void
    {
        $customer = Customer::factory()->create();

        $this->putJson(route('customer.update', $customer->id), $this->customerPayload(['email' => 'bad-email']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);
    }

    public function test_status_toggle_activates_deactivates_and_logs_without_duplicate_entries(): void
    {
        $customer = Customer::factory()->create(['is_active' => true]);

        $this->patchJson(route('customer.status', $customer->id), ['is_active' => 0])
            ->assertOk()
            ->assertJsonPath('is_active', false);

        $this->assertDatabaseHas('customers', ['id' => $customer->id, 'is_active' => 0]);
        $this->assertSame(1, Activity::where('log_name', 'customers')->where('event', 'deactivated')->count());

        $this->patchJson(route('customer.status', $customer->id), ['is_active' => 0])->assertOk();
        $this->assertSame(1, Activity::where('log_name', 'customers')->where('event', 'deactivated')->count());

        $this->patchJson(route('customer.status', $customer->id), ['is_active' => 1])
            ->assertOk()
            ->assertJsonPath('is_active', true);
        $this->assertSame(1, Activity::where('log_name', 'customers')->where('event', 'activated')->count());
    }

    public function test_unreferenced_customer_can_be_deleted_and_logged(): void
    {
        $customer = Customer::factory()->create();

        $this->deleteJson(route('customer.delete', $customer->id))
            ->assertOk()
            ->assertJsonPath('status', true);

        $this->assertDatabaseMissing('customers', ['id' => $customer->id]);
        $this->assertDatabaseHas('activity_log', [
            'log_name' => 'customers',
            'event' => 'deleted',
            'subject_id' => $customer->id,
        ]);
    }

    public function test_customer_referenced_by_sales_cannot_be_deleted(): void
    {
        $customer = Customer::factory()->create();
        $branch = Branch::create([
            'name' => 'Main Branch',
            'code' => 'MAIN',
            'phone' => '+92-300-1111111',
            'is_active' => true,
        ]);

        DB::table('sales')->insert([
            'branch_id' => $branch->id,
            'customer_id' => $customer->id,
            'user_id' => $this->user->id,
            'invoice_number' => 'INV-0001',
            'status' => 'completed',
            'sold_at' => now(),
            'subtotal' => 100,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'total_amount' => 100,
            'paid_amount' => 100,
            'balance_amount' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->deleteJson(route('customer.delete', $customer->id))
            ->assertStatus(409)
            ->assertJsonPath('status', false)
            ->assertJson(fn ($json) => $json->etc()->where('message', fn ($value) => str_contains($value, 'Deactivate the customer instead of deleting it.')));

        $this->assertDatabaseHas('customers', ['id' => $customer->id]);
        $this->assertDatabaseHas('sales', ['customer_id' => $customer->id]);
    }

    public function test_walk_in_customer_seeder_is_idempotent_and_creates_demo_customers(): void
    {
        $this->seed(CustomerSeeder::class);
        $this->seed(CustomerSeeder::class);

        $walkIns = Customer::query()->where('name', Customer::WALK_IN_NAME)->get();
        $this->assertCount(1, $walkIns);
        $this->assertTrue($walkIns->first()->is_active);
        $this->assertNull($walkIns->first()->phone);
        $this->assertDatabaseHas('customers', ['name' => 'John Silva']);
    }

    public function test_walk_in_customer_cannot_be_deleted_or_deactivated(): void
    {
        $this->seed(CustomerSeeder::class);
        $walkIn = Customer::where('name', Customer::WALK_IN_NAME)->firstOrFail();

        $this->deleteJson(route('customer.delete', $walkIn->id))
            ->assertStatus(409)
            ->assertJsonPath('status', false)
            ->assertJsonPath('message', 'The Walk-in Customer is a default POS customer and cannot be deleted.');

        $this->patchJson(route('customer.status', $walkIn->id), ['is_active' => 0])
            ->assertStatus(409)
            ->assertJsonPath('status', false)
            ->assertJsonPath('message', 'The Walk-in Customer must remain active for POS sales.');

        $this->assertDatabaseHas('customers', ['id' => $walkIn->id, 'name' => Customer::WALK_IN_NAME, 'is_active' => 1]);
    }

    public function test_unauthorized_users_cannot_access_customer_endpoints(): void
    {
        $outsider = User::factory()->create();
        $customer = Customer::factory()->create();
        $this->actingAs($outsider);

        $this->get(route('customer.all'))->assertForbidden();
        $this->getJson(route('customer.view', $customer->id))->assertForbidden();
        $this->getJson(route('customer.edit', $customer->id))->assertForbidden();
        $this->postJson(route('customer.add'), $this->customerPayload())->assertForbidden();
        $this->putJson(route('customer.update', $customer->id), $this->customerPayload())->assertForbidden();
        $this->patchJson(route('customer.status', $customer->id), ['is_active' => 0])->assertForbidden();
        $this->deleteJson(route('customer.delete', $customer->id))->assertForbidden();

        $this->assertDatabaseHas('customers', ['id' => $customer->id]);
        $this->assertSame(0, Activity::where('log_name', 'customers')->count());
    }

    public function test_guest_is_redirected_to_login(): void
    {
        auth()->logout();

        $this->get(route('customer.all'))->assertRedirect(route('login'));
        $this->postJson(route('customer.add'), $this->customerPayload())->assertUnauthorized();
    }

    public function test_sidebar_customer_link_is_hidden_without_permission(): void
    {
        $role = Role::create(['name' => 'Viewer', 'guard_name' => 'web'])
            ->givePermissionTo('dashboard.view');
        $this->user->syncRoles($role);

        $this->assertStringNotContainsString(route('customer.all'), view('layouts.sidebar')->render());

        $this->user->assignRole('Pharmacist');

        $this->assertStringContainsString(route('customer.all'), view('layouts.sidebar')->render());
    }
}
