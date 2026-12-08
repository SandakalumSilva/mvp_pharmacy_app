<?php
namespace App\Repositories;

use App\Interfaces\UserInterface;
use App\Models\Branch;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

class UserRepository implements UserInterface{
    public function getAllUsers($request){
        
        $roles = Role::where('guard_name', 'web')->get();
        $branches = Branch::where('is_active', true)->get();

        return view('webapp.user.user', compact('roles', 'branches'));
    }

    public function addUser($request){

        // Create user with a random password
        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make(Str::random(64)),
        ]);

        // Send password reset email
        $status = Password::sendResetLink([
            'email' => $user->email,
        ]);

        if ($status !== Password::RESET_LINK_SENT) {
            return response()->json([
                'status' => false,
                'message' => 'User created, but the password reset email could not be sent.',
            ], 500);
        }

        return response()->json([
            'status' => true,
            'message' => 'User created successfully. Password setup email sent!',
        ], 201);
    }
}
