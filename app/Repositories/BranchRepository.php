<?php
namespace App\Repositories;

use App\Interfaces\BranchInterface;
use App\Models\Branch;

class BranchRepository implements BranchInterface{

    public function getAllBranch(){
        $allBranch = Branch::all();
        return view('webapp.branch.app');
    }

    public function addBranch($request){
        $branch = Branch::create([
        'name' => $request->name,
        'code' => $request->code,
        'phone' => $request->phone,
        'email' => $request->email,
        'address' => $request->address,
        'city' => $request->city,
        'is_active' => $request->is_active,
    ]);

    return response()->json([
        'status' => true,
        'message' => 'Branch created successfully!',
        'data' => $branch,
    ], 201);
    }

}
