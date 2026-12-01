<?php
namespace App\Interfaces;

interface BranchInterface{
    public function getAllBranch($request);
    public function addBranch($request);
    public function updateBranch($branch,$request);
}
