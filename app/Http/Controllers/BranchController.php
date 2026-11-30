<?php

namespace App\Http\Controllers;

use App\Http\Requests\AddBranchRequest;
use Illuminate\Http\Request;
use App\Interfaces\BranchInterface;

class BranchController extends Controller
{
    protected $branchRepository;

    public function __construct(BranchInterface $branchRepository){
            $this->branchRepository = $branchRepository;
    }

    public function getAllBranch(){
        return $this->branchRepository->getAllBranch();
    }

    public function addBranch(AddBranchRequest $request){
        return $this->branchRepository->addBranch($request);
    }
}
