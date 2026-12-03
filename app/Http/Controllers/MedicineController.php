<?php

namespace App\Http\Controllers;

use App\Interfaces\MedicineInterface;
use Illuminate\Http\Request;

class MedicineController extends Controller
{
    protected $medicineRepository;

    public function __construct(MedicineInterface $medicineRepository)
    {
        $this->medicineRepository = $medicineRepository;
    }

    public function getAllMedicine(Request $request){
        return $this->medicineRepository->getAllMedicine($request);
    }
}
