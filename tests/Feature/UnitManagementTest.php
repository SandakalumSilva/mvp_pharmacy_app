<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\UnitSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UnitManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['dashboard.view', 'units.view', 'units.create', 'units.update', 'units.delete'] as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        $role = Role::create(['name' => 'Pharmacist', 'guard_name' => 'web'])
            ->givePermissionTo(['units.view', 'units.create', 'units.update', 'units.delete']);

        $this->user = User::factory()->create();
        $this->user->assignRole($role);
        $this->actingAs($this->user);
    }

    /** @param array<string, mixed> $overrides */
    private function unitPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Tablet',
            'short_name' => 'tab',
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
                ['data' => 'short_name', 'name' => 'short_name', 'searchable' => 'true', 'orderable' => 'true'],
                ['data' => 'is_active', 'name' => 'is_active', 'searchable' => 'false', 'orderable' => 'false'],
                ['data' => 'created_at', 'name' => 'created_at', 'searchable' => 'false', 'orderable' => 'true'],
                ['data' => 'action', 'name' => 'action', 'searchable' => 'false', 'orderable' => 'false'],
            ],
        ], $extra);
    }

    private function dataTableResponse(array $extra = []): TestResponse
    {
        return $this->withHeaders([
            'X-Requested-With' => 'XMLHttpRequest',
            'Accept' => 'application/json',
        ])->get(route('unit.all').'?'.http_build_query($this->dataTableParams($extra)));
    }

    public function test_unit_listing_page_and_server_side_datatable(): void
    {
        $unit = Unit::factory()->create(['name' => 'Tablet', 'short_name' => 'tab']);

        $this->get(route('unit.all'))
            ->assertOk()
            ->assertSee('Unit Management')
            ->assertSee('Manage measurement units used for pharmacy products.')
            ->assertSee('Add Unit')
            ->assertSee('unitTable')
            ->assertSee('unitAddModal')
            ->assertSee('unitViewModal')
            ->assertSee('unitEditModal')
            ->assertSee('unitAddForm')
            ->assertSee('unitEditForm')
            ->assertSee('saveUnitBtn')
            ->assertSee('updateUnitBtn');

        $response = $this->dataTableResponse();

        $response->assertOk()
            ->assertJsonPath('recordsTotal', 1)
            ->assertJsonPath('recordsFiltered', 1)
            ->assertJsonPath('data.0.name', 'Tablet')
            ->assertJsonPath('data.0.short_name', 'tab');

        $this->assertStringContainsString('Active', $response->json('data.0.is_active'));
        $this->assertStringContainsString('view-unit', $response->json('data.0.action'));
        $this->assertStringContainsString('edit-unit', $response->json('data.0.action'));
        $this->assertStringContainsString('delete-unit', $response->json('data.0.action'));
        $this->assertNotNull($unit->created_at);
    }

    public function test_datatable_supports_search_by_name_and_short_name_and_status_filter(): void
    {
        Unit::factory()->create(['name' => 'Tablet', 'short_name' => 'tab', 'is_active' => true]);
        $inactive = Unit::factory()->create(['name' => 'Bottle', 'short_name' => 'btl', 'is_active' => false]);

        $this->dataTableResponse(['search' => ['value' => 'Tablet', 'regex' => 'false']])
            ->assertOk()
            ->assertJsonPath('recordsFiltered', 1)
            ->assertJsonPath('data.0.name', 'Tablet');

        $this->dataTableResponse(['search' => ['value' => 'btl', 'regex' => 'false']])
            ->assertOk()
            ->assertJsonPath('recordsFiltered', 1)
            ->assertJsonPath('data.0.id', $inactive->id);

        $this->dataTableResponse(['is_active' => '0'])
            ->assertOk()
            ->assertJsonPath('recordsFiltered', 1)
            ->assertJsonPath('data.0.id', $inactive->id);
    }

    public function test_unit_can_be_created_and_activity_is_logged(): void
    {
        $response = $this->postJson(route('unit.add'), $this->unitPayload());

        $response->assertCreated()->assertJsonPath('status', true);

        $this->assertDatabaseHas('units', [
            'name' => 'Tablet',
            'short_name' => 'tab',
            'is_active' => 1,
        ]);

        $unit = Unit::where('name', 'Tablet')->firstOrFail();

        $this->assertDatabaseHas('activity_log', [
            'log_name' => 'units',
            'event' => 'created',
            'subject_type' => Unit::class,
            'subject_id' => $unit->id,
            'causer_id' => $this->user->id,
        ]);
    }

    public function test_required_name_and_short_name_validation(): void
    {
        $this->postJson(route('unit.add'), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'short_name']);
    }

    public function test_name_and_short_name_max_length_validation(): void
    {
        $this->postJson(route('unit.add'), [
            'name' => str_repeat('a', 101),
            'short_name' => str_repeat('b', 21),
            'is_active' => 1,
        ])->assertUnprocessable()->assertJsonValidationErrors(['name', 'short_name']);
    }

    public function test_duplicate_unit_name_and_short_name_are_rejected(): void
    {
        Unit::factory()->create(['name' => 'Tablet', 'short_name' => 'tab']);

        $this->postJson(route('unit.add'), $this->unitPayload(['short_name' => 'tbl']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name']);

        $this->postJson(route('unit.add'), $this->unitPayload(['name' => 'Tablet 2', 'short_name' => 'tab']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['short_name']);
    }

    public function test_unit_details_can_be_viewed(): void
    {
        $unit = Unit::factory()->create(['name' => 'Milliliter', 'short_name' => 'ml']);

        $this->getJson(route('unit.view', $unit->id))
            ->assertOk()
            ->assertJsonPath('id', $unit->id)
            ->assertJsonPath('name', 'Milliliter')
            ->assertJsonPath('short_name', 'ml')
            ->assertJsonPath('is_active', true)
            ->assertJsonPath('created_at', $unit->created_at->format('d M Y, h:i A'))
            ->assertJsonPath('updated_at', $unit->updated_at->format('d M Y, h:i A'));
    }

    public function test_unit_edit_endpoint_returns_current_values(): void
    {
        $unit = Unit::factory()->create(['name' => 'Capsule', 'short_name' => 'cap', 'is_active' => false]);

        $this->getJson(route('unit.edit', $unit->id))
            ->assertOk()
            ->assertJsonPath('id', $unit->id)
            ->assertJsonPath('name', 'Capsule')
            ->assertJsonPath('short_name', 'cap')
            ->assertJsonPath('is_active', false);
    }

    public function test_unit_can_be_updated_and_logs_activity(): void
    {
        $unit = Unit::factory()->create(['name' => 'Tablet', 'short_name' => 'tab', 'is_active' => true]);

        $this->putJson(route('unit.update', $unit->id), [
            'name' => 'Tablet Updated',
            'short_name' => 'tabu',
            'is_active' => 0,
        ])->assertOk()->assertJsonPath('status', true);

        $this->assertDatabaseHas('units', [
            'id' => $unit->id,
            'name' => 'Tablet Updated',
            'short_name' => 'tabu',
            'is_active' => 0,
        ]);

        $this->assertDatabaseHas('activity_log', [
            'log_name' => 'units',
            'event' => 'deactivated',
            'subject_id' => $unit->id,
        ]);
    }

    public function test_update_allows_same_unique_values_for_same_unit(): void
    {
        $unit = Unit::factory()->create(['name' => 'Tablet', 'short_name' => 'tab']);

        $this->putJson(route('unit.update', $unit->id), $this->unitPayload())
            ->assertOk()
            ->assertJsonPath('status', true);
    }

    public function test_update_rejects_name_or_short_name_used_by_another_unit(): void
    {
        Unit::factory()->create(['name' => 'Tablet', 'short_name' => 'tab']);
        $unit = Unit::factory()->create(['name' => 'Capsule', 'short_name' => 'cap']);

        $this->putJson(route('unit.update', $unit->id), $this->unitPayload(['name' => 'Tablet', 'short_name' => 'cap']))
            ->assertUnprocessable()->assertJsonValidationErrors(['name']);

        $this->putJson(route('unit.update', $unit->id), $this->unitPayload(['name' => 'Capsule', 'short_name' => 'tab']))
            ->assertUnprocessable()->assertJsonValidationErrors(['short_name']);
    }

    public function test_status_toggle_activates_deactivates_and_logs_without_duplicate_entries(): void
    {
        $unit = Unit::factory()->create(['is_active' => true]);

        $this->patchJson(route('unit.status', $unit->id), ['is_active' => 0])
            ->assertOk()
            ->assertJsonPath('is_active', false);

        $this->assertDatabaseHas('units', ['id' => $unit->id, 'is_active' => 0]);
        $this->assertSame(1, Activity::where('log_name', 'units')->where('event', 'deactivated')->count());

        $this->patchJson(route('unit.status', $unit->id), ['is_active' => 0])->assertOk();
        $this->assertSame(1, Activity::where('log_name', 'units')->where('event', 'deactivated')->count());

        $this->patchJson(route('unit.status', $unit->id), ['is_active' => 1])
            ->assertOk()
            ->assertJsonPath('is_active', true);

        $this->assertSame(1, Activity::where('log_name', 'units')->where('event', 'activated')->count());
    }

    public function test_unreferenced_unit_can_be_deleted_and_logged(): void
    {
        $unit = Unit::factory()->create(['name' => 'Strip', 'short_name' => 'strip']);

        $this->deleteJson(route('unit.delete', $unit->id))
            ->assertOk()
            ->assertJsonPath('status', true);

        $this->assertDatabaseMissing('units', ['id' => $unit->id]);
        $this->assertDatabaseHas('activity_log', [
            'log_name' => 'units',
            'event' => 'deleted',
            'subject_id' => $unit->id,
        ]);
    }

    public function test_unit_referenced_by_product_cannot_be_deleted(): void
    {
        $unit = Unit::factory()->create(['name' => 'Box', 'short_name' => 'box']);

        Product::factory()->create(['unit_id' => $unit->id, 'category_id' => null]);

        $this->deleteJson(route('unit.delete', $unit->id))
            ->assertStatus(409)
            ->assertJsonPath('status', false)
            ->assertJson(fn ($json) => $json->etc()->where('message', fn ($value) => str_contains($value, 'Deactivate the unit instead of deleting it.')));

        $this->assertDatabaseHas('units', ['id' => $unit->id]);
    }

    public function test_unauthorized_users_cannot_access_unit_endpoints(): void
    {
        $outsider = User::factory()->create();
        $unit = Unit::factory()->create();
        $this->actingAs($outsider);

        $this->get(route('unit.all'))->assertForbidden();
        $this->getJson(route('unit.view', $unit->id))->assertForbidden();
        $this->getJson(route('unit.edit', $unit->id))->assertForbidden();
        $this->postJson(route('unit.add'), $this->unitPayload())->assertForbidden();
        $this->putJson(route('unit.update', $unit->id), $this->unitPayload())->assertForbidden();
        $this->patchJson(route('unit.status', $unit->id), ['is_active' => 0])->assertForbidden();
        $this->deleteJson(route('unit.delete', $unit->id))->assertForbidden();

        $this->assertDatabaseHas('units', ['id' => $unit->id]);
        $this->assertSame(0, Activity::where('log_name', 'units')->count());
    }

    public function test_guest_is_redirected_to_login(): void
    {
        auth()->logout();

        $this->get(route('unit.all'))->assertRedirect(route('login'));
        $this->postJson(route('unit.add'), $this->unitPayload())->assertUnauthorized();
    }

    public function test_unit_seeder_creates_realistic_unique_units(): void
    {
        $this->seed(UnitSeeder::class);
        $this->seed(UnitSeeder::class); // safe to re-run

        $this->assertSame(12, Unit::count());
        $this->assertSame(12, Unit::pluck('name')->unique()->count());
        $this->assertSame(12, Unit::pluck('short_name')->unique()->count());
        $this->assertDatabaseHas('units', ['name' => 'Ampoule', 'short_name' => 'amp']);
    }

    public function test_sidebar_units_link_is_hidden_without_permission(): void
    {
        $role = Role::create(['name' => 'Viewer', 'guard_name' => 'web'])
            ->givePermissionTo('dashboard.view');
        $this->user->syncRoles($role);

        $this->assertStringNotContainsString(route('unit.all'), view('layouts.sidebar')->render());

        $this->user->assignRole('Pharmacist');

        $this->assertStringContainsString(route('unit.all'), view('layouts.sidebar')->render());
    }

    public function test_unit_has_products_relationship(): void
    {
        $unit = Unit::factory()->create();
        Product::factory()->count(2)->create(['unit_id' => $unit->id, 'category_id' => null]);

        $this->assertCount(2, $unit->fresh()->products);
    }
}
