<?php

namespace App\Http\Controllers;

use App\Interfaces\RoleInterface;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    protected $roleRepository;

    public function __construct(RoleInterface $roleRepository)
    {
        $this->roleRepository = $roleRepository;
    }

    public function getAllRole(Request $request){
       return $this->roleRepository->getAllRole($request);
    }

    public function addRole(Request $request){
        $request->validate([
            "name"=> ['required','max:20']
        ]);
        return $this->roleRepository->addRole($request);
    }

    public function roleEdit(Role $role){
        return response()->json($role);
    }

    public function roleUpdate(Role $role,Request $request){
        $request->validate([
            "name"=> ['required','max:20']
        ]);
      return  $this->roleRepository->roleUpdate($role,$request);
    }

    public function deleteRole(Role $role){
        $role->delete();
        return response()->json([
            'message'=> 'Role deleted'
        ],200);
    }
}
