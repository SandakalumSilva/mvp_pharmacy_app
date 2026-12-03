<?php
namespace App\Repositories;

use App\Interfaces\MedicineInterface;

class MedicineRepository implements MedicineInterface{
    public function getAllMedicine($request){
        return view('webapp.medicine.app');
    }
}
