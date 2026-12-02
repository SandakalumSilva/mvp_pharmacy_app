<?php
namespace App\Repositories;

use App\Interfaces\RoleInterface;
use Spatie\Permission\Models\Role;
use Yajra\DataTables\Facades\DataTables;

class RoleRepository implements RoleInterface{
    public function getAllRole($request){
if ($request->ajax()) {

        $roles = Role::select(
            'id',
            'name'
        )->orderBy('id', 'desc');

        return DataTables::of($roles)
            ->addIndexColumn()

            ->addColumn('action', function ($roles) {
                return '
                    <div class="flex justify-end gap-2">
                        <button type="button"
                            class="edit-role rounded-lg bg-blue-50 px-3 py-1.5 text-sm font-medium text-blue-700 hover:bg-blue-100"
                            data-id="' . $roles->id . '">
                            Edit
                        </button>

                        <button type="button"
                            class="delete-role rounded-lg bg-red-50 px-3 py-1.5 text-sm font-medium text-red-700 hover:bg-red-100"
                            data-id="' . $roles->id . '">
                            Delete
                        </button>
                    </div>
                ';
            })
            ->rawColumns(['action', 'is_active'])
            ->make(true);
    }
       return view('webapp.user.app');
    }

    public function addRole($request){

        $role = Role::create([
            "name" => $request->name
        ]);
        return response()->json([
            "role"=>$role,
            "message" => "Role created"
        ],201);
    }

    public function roleUpdate($role,$request){
        $role->update([
            'name'=>$request->name
        ]);
        return response()->json([
            "message"=> "Role Updated",
            "role"=> $role
        ],200);
    }
}
