<?php
namespace App\Repositories;

use App\Interfaces\UserInterface;

class UserRepository implements UserInterface{
    public function getAllUsers($request){
        return view('webapp.user.user');
    }
}
