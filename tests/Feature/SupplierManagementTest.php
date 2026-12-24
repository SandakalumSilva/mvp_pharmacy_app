<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\User;
use Database\Seeders\SupplierSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SupplierManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['dashboard.view', 'suppliers.view', 'suppliers.create', 'suppliers.update', 'suppliers.delete'] as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        $role = Role::create(['name' => 'Pharmacist', 'guard_name' => 'web'])
            ->givePermissionTo(['suppliers.view', 'suppliers.create', 'suppliers.update', 'suppliers.delete']);

        $this->user = User::factory()->create();
        $this->user->assignRole($role);
        $this->actingAs($this->user);
    }

    /** @param array<string, mixed> $overrides */
    private function supplierPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'ABC Medical Distributors',
            'contact_person' => 'Ahmed Khan',
            'phone' => '+92-300-1234567',
            'email' => 'sales@abcmedical.example.com',
            'address' => '42 Commercial Avenue, Gulberg III',
            'city' => 'Lahore',
            'notes' => 'Net 30 payment terms.',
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
                ['data' => 'contact_person', 'name' => 'contact_person', 'searchable' => 'false', 'orderable' => 'true'],
                ['data' => 'phone', 'name' => 'phone', 'searchable' => 'false', 'orderable' => 'false'],
                ['data' => 'email', 'name' => 'email', 'searchable' => 'false', 'orderable' => 'false'],
                ['data' => 'city', 'name' => 'city', 'searchable' => 'false', 'orderable' => 'true'],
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
        ])->get(route('supplier.all').'?'.http_build_query($this->dataTableParams($extra)));
    }

    public function test_supplier_listing_page_and_server_side_datatable(): void
    {
        $supplier = Supplier::factory()->create(['name' => 'ABC Medical Distributors', 'city' => 'Lahore']);

        $this->get(route('supplier.all'))
            ->assertOk()
            ->assertSee('Supplier Management')
            ->assertSee('Manage your pharmacy suppliers and supplier contact information.')
            ->assertSee('Add Supplier')
            ->assertSee('supplierTable')
            ->assertSee('supplierAddModal')
            ->assertSee('supplierViewModal')
            ->assertSee('supplierEditModal')
            ->assertSee('supplierAddForm')
            ->assertSee('supplierEditForm')
            ->assertSee('saveSupplierBtn')
            ->assertSee('updateSupplierBtn')
            ->assertSee('Lahore');

        $response = $this->dataTableResponse();

        $response->assertOk()
            ->assertJsonPath('recordsTotal', 1)
            ->assertJsonPath('recordsFiltered', 1)
            ->assertJsonPath('data.0.name', 'ABC Medical Distributors')
            ->assertJsonPath('data.0.city', 'Lahore');

        $this->assertStringContainsString('Active', $response->json('data.0.is_active'));
        $this->assertStringContainsString('view-supplier', $response->json('data.0.action'));
        $this->assertStringContainsString('edit-supplier', $response->json('data.0.action'));
        $this->assertStringContainsString('delete-supplier', $response->json('data.0.action'));
        $this->assertNotNull($supplier->created_at);
    }

    public function test_datatable_search_supports_name_contact_person_phone_email_and_city(): void
    {
        $supplier = Supplier::factory()->create([
            'name' => 'ABC Medical Distributors',
            'contact_person' => 'Ahmed Khan',
            'phone' => '+92-300-1234567',
            'email' => 'sales@abcmedical.example.com',
            'city' => 'Lahore',
        ]);
        Supplier::factory()->create([
            'name' => 'HealthCare Pharmaceuticals',
            'contact_person' => 'Sara Malik',
            'phone' => '+92-321-7890123',
            'email' => 'orders@healthcare.example.com',
            'city' => 'Karachi',
        ]);

        foreach (['ABC Medical', 'Ahmed Khan', '+92-300-1234567', 'sales@abcmedical', 'Lahore'] as $keyword) {
            $response = $this->dataTableResponse(['search' => ['value' => $keyword, 'regex' => 'false']]);
            $response->assertOk();
            $this->assertSame(1, $response->json('recordsFiltered'), "Search keyword: {$keyword}");
            $this->assertSame($supplier->id, $response->json('data.0.id'));
        }
    }

    public function test_datatable_filters_by_status_and_city(): void
    {
        $inactive = Supplier::factory()->create(['city' => 'Lahore', 'is_active' => false]);
        Supplier::factory()->create(['city' => 'Karachi', 'is_active' => true]);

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

    public function test_supplier_can_be_created_with_contact_fields_and_activity_is_logged(): void
    {
        $response = $this->postJson(route('supplier.add'), $this->supplierPayload());

        $response->assertCreated()->assertJsonPath('status', true);

        $this->assertDatabaseHas('suppliers', [
            'name' => 'ABC Medical Distributors',
            'contact_person' => 'Ahmed Khan',
            'phone' => '+92-300-1234567',
            'email' => 'sales@abcmedical.example.com',
            'address' => '42 Commercial Avenue, Gulberg III',
            'city' => 'Lahore',
            'notes' => 'Net 30 payment terms.',
            'is_active' => 1,
        ]);

        $supplier = Supplier::where('name', 'ABC Medical Distributors')->firstOrFail();

        $this->assertDatabaseHas('activity_log', [
            'log_name' => 'suppliers',
            'event' => 'created',
            'subject_type' => Supplier::class,
            'subject_id' => $supplier->id,
            'causer_id' => $this->user->id,
        ]);
    }

    public function test_required_supplier_name_validation(): void
    {
        $this->postJson(route('supplier.add'), ['name' => '   '])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name']);
    }

    public function test_maximum_supplier_name_and_contact_person_length_validation(): void
    {
        $this->postJson(route('supplier.add'), $this->supplierPayload([
            'name' => str_repeat('a', 181),
            'contact_person' => str_repeat('b', 151),
        ]))->assertUnprocessable()->assertJsonValidationErrors(['name', 'contact_person']);
    }

    public function test_phone_validation_accepts_international_format_and_enforces_max_length(): void
    {
        $this->postJson(route('supplier.add'), $this->supplierPayload(['phone' => '+44 20 7946 0958']))
            ->assertCreated();

        $this->assertDatabaseHas('suppliers', [
            'name' => 'ABC Medical Distributors',
            'phone' => '+44 20 7946 0958',
        ]);

        $this->postJson(route('supplier.add'), $this->supplierPayload([
            'name' => 'Another Supplier',
            'phone' => str_repeat('1', 31),
        ]))->assertUnprocessable()->assertJsonValidationErrors(['phone']);
    }

    public function test_email_and_city_validation(): void
    {
        $this->postJson(route('supplier.add'), $this->supplierPayload([
            'email' => 'not-an-email',
            'city' => str_repeat('c', 101),
        ]))->assertUnprocessable()->assertJsonValidationErrors(['email', 'city']);
    }

    public function test_ajax_validation_errors_return_422_json(): void
    {
        $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'application/json'])
            ->post(route('supplier.add'), [])
            ->assertUnprocessable()
            ->assertJsonStructure(['message', 'errors' => ['name']]);
    }

    public function test_supplier_details_can_be_viewed(): void
    {
        $supplier = Supplier::factory()->create($this->supplierPayload());

        $this->getJson(route('supplier.view', $supplier->id))
            ->assertOk()
            ->assertJsonPath('id', $supplier->id)
            ->assertJsonPath('name', 'ABC Medical Distributors')
            ->assertJsonPath('contact_person', 'Ahmed Khan')
            ->assertJsonPath('phone', '+92-300-1234567')
            ->assertJsonPath('email', 'sales@abcmedical.example.com')
            ->assertJsonPath('address', '42 Commercial Avenue, Gulberg III')
            ->assertJsonPath('city', 'Lahore')
            ->assertJsonPath('notes', 'Net 30 payment terms.')
            ->assertJsonPath('is_active', true)
            ->assertJsonPath('created_at', $supplier->created_at->format('d M Y, h:i A'))
            ->assertJsonPath('updated_at', $supplier->updated_at->format('d M Y, h:i A'));
    }

    public function test_supplier_edit_endpoint_returns_current_values(): void
    {
        $supplier = Supplier::factory()->create(['is_active' => false]);

        $this->getJson(route('supplier.edit', $supplier->id))
            ->assertOk()
            ->assertJsonPath('id', $supplier->id)
            ->assertJsonPath('name', $supplier->name)
            ->assertJsonPath('contact_person', $supplier->contact_person)
            ->assertJsonPath('phone', $supplier->phone)
            ->assertJsonPath('email', $supplier->email)
            ->assertJsonPath('address', $supplier->address)
            ->assertJsonPath('city', $supplier->city)
            ->assertJsonPath('notes', $supplier->notes)
            ->assertJsonPath('is_active', false);
    }

    public function test_supplier_can_be_updated_and_logs_activity(): void
    {
        $supplier = Supplier::factory()->create();

        $this->putJson(route('supplier.update', $supplier->id), $this->supplierPayload([
            'name' => 'Updated Medical Distributors',
            'is_active' => 0,
        ]))->assertOk()->assertJsonPath('status', true);

        $this->assertDatabaseHas('suppliers', [
            'id' => $supplier->id,
            'name' => 'Updated Medical Distributors',
            'contact_person' => 'Ahmed Khan',
            'phone' => '+92-300-1234567',
            'email' => 'sales@abcmedical.example.com',
            'address' => '42 Commercial Avenue, Gulberg III',
            'city' => 'Lahore',
            'notes' => 'Net 30 payment terms.',
            'is_active' => 0,
        ]);

        $this->assertDatabaseHas('activity_log', [
            'log_name' => 'suppliers',
            'event' => 'deactivated',
            'subject_id' => $supplier->id,
        ]);
    }

    public function test_update_rejects_invalid_email(): void
    {
        $supplier = Supplier::factory()->create();

        $this->putJson(route('supplier.update', $supplier->id), $this->supplierPayload(['email' => 'bad-email']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);
    }

    public function test_status_toggle_activates_deactivates_and_logs_without_duplicate_entries(): void
    {
        $supplier = Supplier::factory()->create(['is_active' => true]);

        $this->patchJson(route('supplier.status', $supplier->id), ['is_active' => 0])
            ->assertOk()
            ->assertJsonPath('is_active', false);

        $this->assertDatabaseHas('suppliers', ['id' => $supplier->id, 'is_active' => 0]);
        $this->assertSame(1, Activity::where('log_name', 'suppliers')->where('event', 'deactivated')->count());

        $this->patchJson(route('supplier.status', $supplier->id), ['is_active' => 0])->assertOk();
        $this->assertSame(1, Activity::where('log_name', 'suppliers')->where('event', 'deactivated')->count());

        $this->patchJson(route('supplier.status', $supplier->id), ['is_active' => 1])
            ->assertOk()
            ->assertJsonPath('is_active', true);

        $this->assertSame(1, Activity::where('log_name', 'suppliers')->where('event', 'activated')->count());
    }

    public function test_unreferenced_supplier_can_be_deleted_and_logged(): void
    {
        $supplier = Supplier::factory()->create();

        $this->deleteJson(route('supplier.delete', $supplier->id))
            ->assertOk()
            ->assertJsonPath('status', true);

        $this->assertDatabaseMissing('suppliers', ['id' => $supplier->id]);
        $this->assertDatabaseHas('activity_log', [
            'log_name' => 'suppliers',
            'event' => 'deleted',
            'subject_id' => $supplier->id,
        ]);
    }

    public function test_supplier_referenced_by_purchase_cannot_be_deleted(): void
    {
        $supplier = Supplier::factory()->create();
        $branch = Branch::create([
            'name' => 'Main Branch',
            'code' => 'MAIN',
            'phone' => '+92-300-1111111',
            'is_active' => true,
        ]);

        DB::table('purchases')->insert([
            'branch_id' => $branch->id,
            'supplier_id' => $supplier->id,
            'user_id' => $this->user->id,
            'purchase_number' => 'PUR-0001',
            'purchase_date' => now()->toDateString(),
            'status' => 'draft',
        ]);

        $this->deleteJson(route('supplier.delete', $supplier->id))
            ->assertStatus(409)
            ->assertJsonPath('status', false)
            ->assertJson(fn ($json) => $json->etc()->where('message', fn ($value) => str_contains($value, 'Deactivate the supplier instead of deleting it.')));

        $this->assertDatabaseHas('suppliers', ['id' => $supplier->id]);
        $this->assertDatabaseHas('purchases', ['supplier_id' => $supplier->id]);
    }

    public function test_unauthorized_users_cannot_access_supplier_endpoints(): void
    {
        $outsider = User::factory()->create();
        $supplier = Supplier::factory()->create();
        $this->actingAs($outsider);

        $this->get(route('supplier.all'))->assertForbidden();
        $this->getJson(route('supplier.view', $supplier->id))->assertForbidden();
        $this->getJson(route('supplier.edit', $supplier->id))->assertForbidden();
        $this->postJson(route('supplier.add'), $this->supplierPayload())->assertForbidden();
        $this->putJson(route('supplier.update', $supplier->id), $this->supplierPayload())->assertForbidden();
        $this->patchJson(route('supplier.status', $supplier->id), ['is_active' => 0])->assertForbidden();
        $this->deleteJson(route('supplier.delete', $supplier->id))->assertForbidden();

        $this->assertDatabaseHas('suppliers', ['id' => $supplier->id]);
        $this->assertSame(0, Activity::where('log_name', 'suppliers')->count());
    }

    public function test_guest_is_redirected_to_login(): void
    {
        auth()->logout();

        $this->get(route('supplier.all'))->assertRedirect(route('login'));
        $this->postJson(route('supplier.add'), $this->supplierPayload())->assertUnauthorized();
    }

    public function test_sidebar_supplier_link_is_hidden_without_permission(): void
    {
        $role = Role::create(['name' => 'Viewer', 'guard_name' => 'web'])
            ->givePermissionTo('dashboard.view');
        $this->user->syncRoles($role);

        $this->assertStringNotContainsString(route('supplier.all'), view('layouts.sidebar')->render());

        $this->user->assignRole('Pharmacist');

        $this->assertStringContainsString(route('supplier.all'), view('layouts.sidebar')->render());
    }

    public function test_supplier_has_purchases_relationship(): void
    {
        $supplier = Supplier::factory()->create();
        $branch = Branch::create([
            'name' => 'Main Branch',
            'code' => 'MAIN',
            'phone' => '+92-300-1111111',
            'is_active' => true,
        ]);

        DB::table('purchases')->insert([
            'branch_id' => $branch->id,
            'supplier_id' => $supplier->id,
            'user_id' => $this->user->id,
            'purchase_number' => 'PUR-0002',
            'purchase_date' => now()->toDateString(),
            'status' => 'draft',
        ]);

        $this->assertCount(1, $supplier->fresh()->purchases);
        $this->assertInstanceOf(Purchase::class, $supplier->fresh()->purchases->first());
    }

    public function test_supplier_seeder_creates_realistic_records_safely(): void
    {
        $this->seed(SupplierSeeder::class);
        $this->seed(SupplierSeeder::class);

        $this->assertSame(6, Supplier::count());
        $this->assertSame(6, Supplier::pluck('name')->unique()->count());
        $this->assertDatabaseHas('suppliers', [
            'name' => 'ABC Medical Distributors',
            'city' => 'Lahore',
        ]);
    }
}
