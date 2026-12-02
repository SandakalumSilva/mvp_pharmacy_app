<?php
namespace App\Interfaces;

interface RoleInterface{
    public function getAllRole($request);
    public function addRole($request);
    public function roleUpdate($role,$request);
}
