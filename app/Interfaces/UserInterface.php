<?php
namespace App\Interfaces;

interface UserInterface{
    public function getAllUsers($request);
    public function addUser($request);
}
