<?php

namespace App\Http\Controllers;

use App\Http\Requests\AddBranchRequest;
use App\Http\Requests\UpdateBranchRequest;
use Illuminate\Http\Request;
use App\Interfaces\BranchInterface;
use App\Models\Branch;

class BranchController extends Controller
{
    protected $branchRepository;

    public function __construct(BranchInterface $branchRepository){
            $this->branchRepository = $branchRepository;
    }

    public function getAllBranch(Request $request){
        return $this->branchRepository->getAllBranch($request);
    }

    public function addBranch(AddBranchRequest $request){
        return $this->branchRepository->addBranch($request);
    }

    public function editBranch(Branch $branch){
        return response()->json($branch);
    }

    public function updateBranch(Branch $branch, UpdateBranchRequest $request){
        return $this->branchRepository->updateBranch($branch,$request);
    }

    public function deleteBranch(Branch $branch){
        $branch->delete();

        return response()->json([
            'status' => true,
            'message' => 'Branch deleted successfully!',
        ]);
    }
}
