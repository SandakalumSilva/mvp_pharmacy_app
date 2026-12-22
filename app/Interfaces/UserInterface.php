<?php

namespace App\Interfaces;

interface UserInterface
{
    public function getAllBranches();
    public function getAllRoles();
    public function getAllUsers($request);
    public function addUser($request);
    public function editUser($request);
    public function updateUser($id,$data);
    public function deleteUser($id);
}
