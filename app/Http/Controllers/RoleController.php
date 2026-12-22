<?php

namespace App\Http\Controllers;

use App\Interfaces\RoleInterface;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;
use Yajra\DataTables\Facades\DataTables;
use App\Traits\RecordsActivity;

class RoleController extends Controller
{
    use RecordsActivity;

    protected $roleRepository;

    public function __construct(RoleInterface $roleRepository)
    {
        $this->roleRepository = $roleRepository;
    }

    public function getAllRole(Request $request)
    {
        $roles = $this->roleRepository->getAllRole($request);

        if ($request->ajax()) {

            return DataTables::of($roles)
                ->addIndexColumn()

                ->addColumn('permissions', function ($role) {

                    return $role->permissions
                        ->pluck('name')
                        ->map(function ($permission) {
                            return '<span class="inline-block rounded-md bg-blue-50 px-2 py-1 text-xs font-medium text-blue-700 mr-1 mb-1">'
                                . e(\Illuminate\Support\Str::headline(str_replace('.', ' ', $permission)))
                                . '</span>';
                        })
                        ->implode(' ');
                })

                ->addColumn('action', function ($role) {
                    return '
                <div class="flex justify-end gap-2">
                    <button type="button"
                        class="edit-role rounded-lg bg-blue-50 px-3 py-1.5 text-sm font-medium text-blue-700 hover:bg-blue-100"
                        data-id="' . $role->id . '">
                        Edit
                    </button>

                    <button type="button"
                        class="delete-role rounded-lg bg-red-50 px-3 py-1.5 text-sm font-medium text-red-700 hover:bg-red-100"
                        data-id="' . $role->id . '">
                        Delete
                    </button>
                </div>
            ';
                })

                ->rawColumns(['action', 'permissions'])
                ->make(true);
        }
        $permissions = $this->roleRepository->getAllPermissions();

        return view('webapp.user.app', compact('permissions'));
    }

    public function addRole(Request $request)
    {
        $validated = $request->validate([
            "name" => ['required', 'max:20'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['exists:permissions,name'],
        ]);

        $role = $this->roleRepository->addRole($request);

        return response()->json([
            'role' => $role,
            'message' => 'Role created successfully',
        ], 201);
    }

    public function roleEdit(Role $role)
    {
        return response()->json([
            'id' => $role->id,
            'name' => $role->name,
            'permissions' => $role->permissions->pluck('name'),
        ]);
    }

    public function roleUpdate(Role $role, Request $request)
    {
        $request->validate([
            "name" => ['required', 'max:20']
        ]);
        return  $this->roleRepository->roleUpdate($role, $request);
    }

    public function deleteRole(Role $role)
    {
        $role->delete();
        return response()->json([
            'message' => 'Role deleted'
        ], 200);
    }
}
