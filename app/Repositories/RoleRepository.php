<?php

namespace App\Repositories;

use App\Interfaces\RoleInterface;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use App\Traits\RecordsActivity;


class RoleRepository implements RoleInterface
{
    use RecordsActivity;
    public function getAllRole($request)
    {

        $roles = Role::with('permissions:id,name')
            ->select('id', 'name')
            ->orderBy('id', 'desc');

        return $roles;
    }

    public function getAllPermissions()
    {
        return Permission::query()
            ->where('guard_name', 'web')
            ->orderBy('name')
            ->get(['id', 'name'])
            ->groupBy(fn($permission) => explode('.', $permission->name)[0]);
    }

    public function addRole($request)
    {
        $role = DB::transaction(function () use ($request) {

            // Create role
            $role = Role::create([
                'name' => $request->name,
                'guard_name' => 'web',
            ]);

            // Assign permissions
            $role->syncPermissions($request->permissions ?? []);

            $actor = $request->user();

            $this->recordActivity(
                $actor,
                'roles',
                'created',
                "Created role {$role->name}.",
                [
                    'role_id' => $role->id,
                    'permissions' => $validated['permissions'] ?? [],
                ],
                $role
            );

            return $role;
        });
    }


    public function roleUpdate($role, $request)
    {
        $role = DB::transaction(function () use ($role, $request) {

            // Update role name
            $role->update([
                'name' => $request->name,
            ]);

            // Synchronize permissions
            $role->syncPermissions($request->permissions ?? []);

            $actor = $request->user();

            $this->recordActivity(
                $actor,
                'roles',
                'updated',
                "Updated role {$role->name}.",
                [
                    'role_id' => $role->id,
                    'permissions' => $validated['permissions'] ?? [],
                ],
                $role
            );

            return $role->load('permissions');
        });

        return response()->json([
            'message' => 'Role updated successfully',
            'role' => $role,
        ], 200);
    }
}
