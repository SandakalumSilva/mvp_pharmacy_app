<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/** Creates the granular `module.action` permission catalogue. */
final class PermissionSeeder extends Seeder
{
    /** @var array<string, array<int, string>> */
    public const MODULES = [
        'dashboard' => ['view'],
        'branches' => ['view', 'create', 'update', 'delete', 'manage_all'],
        'users' => ['view', 'create', 'update', 'delete'],
        'roles' => ['view', 'create', 'update', 'delete'],
        'categories' => ['view', 'create', 'update', 'delete'],
        'products' => ['view', 'create', 'update', 'delete'],
        'units' => ['view', 'create', 'update', 'delete'],
        'suppliers' => ['view', 'create', 'update', 'delete'],
        'customers' => ['view', 'create', 'update', 'delete'],
        'purchases' => ['view', 'create', 'update', 'delete', 'approve'],
        'inventory' => ['view', 'create', 'update', 'delete', 'adjust', 'transfer'],
        'sales' => ['view', 'create', 'update', 'delete', 'refund'],
        'transfers' => ['view', 'create', 'update', 'delete', 'approve', 'receive'],
        'returns' => ['view', 'create', 'update', 'delete', 'approve'],
        'reports' => ['view', 'export'],
        'settings' => ['view', 'update'],
    ];

    public function run(): void
    {
        foreach (self::MODULES as $module => $actions) {
            foreach ($actions as $action) {
                Permission::firstOrCreate([
                    'name' => "{$module}.{$action}",
                    'guard_name' => 'web',
                ]);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
