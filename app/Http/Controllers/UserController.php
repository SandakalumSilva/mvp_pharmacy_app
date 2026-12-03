<?php

namespace App\Http\Controllers;

use App\Interfaces\UserInterface;
use Illuminate\Http\Request;

class UserController extends Controller
{
    protected $userRepository;
    public function __construct(UserInterface $userRepository)
    {
        $this->userRepository =$userRepository;
    }
    public function getAllUsers(Request $request){
        return $this->userRepository->getAllUsers($request);
    }
}
