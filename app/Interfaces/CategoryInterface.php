<?php
namespace App\Interfaces;

interface CategoryInterface{
    public function categoryAll($request);
    public function categoryAdd($request);
    public function categoryUpdate($request,$category);
}
