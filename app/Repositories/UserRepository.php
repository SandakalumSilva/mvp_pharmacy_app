<?php

namespace App\Repositories;

use App\Interfaces\UserInterface;
use App\Models\Branch;
use App\Models\User;
use App\Models\UserBranch;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

class UserRepository implements UserInterface
{
    public function getAllRoles()
    {
        $roles = Role::where('guard_name', 'web')->get();
        return $roles;
    }

    public function getAllBranches()
    {
        $branches = Branch::where('is_active', true)->get();
        return $branches;
    }

    public function getAllUsers($request)
    {
        $allUsers = User::with('branches')
            ->orderBy('id', 'desc');

        return $allUsers;
    }


    public function addUser($request)
    {
        try {
            // Create user and assign branches and role
            $user = DB::transaction(function () use ($request) {

                // Create user
                $user = User::create([
                    'name' => $request->name,
                    'email' => $request->email,
                    'password' => Hash::make(Str::random(64)),
                ]);

                // Prepare branch assignments
                $branches = [];

                foreach ($request->branches as $branchId) {

                    $branches[$branchId] = [
                        'is_default' => $branchId == $request->default_branch ? 1 : 0,
                    ];
                }

                // Assign branches
                $user->branches()->sync($branches);

                // Assign role
                $user->assignRole($request->role);

                return $user;
            });

            // Send password reset email after transaction commits
            $status = Password::sendResetLink([
                'email' => $user->email,
            ]);

            if ($status !== Password::RESET_LINK_SENT) {

                return response()->json([
                    'status' => false,
                    'message' => 'User created successfully, but password setup email could not be sent.',
                ], 500);
            }

            return response()->json([
                'status' => true,
                'message' => 'User created successfully. Password setup email sent!',
            ], 201);
        } catch (\Throwable $e) {

            Log::error('User creation failed', [
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'status' => false,
                'message' => 'Something went wrong while creating the user.',
            ], 500);
        }
    }


    public function editUser($id)
    {
        $user = User::with(['branches', 'roles'])
            ->findOrFail($id);

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,

            // Assigned role
            'role' => $user->roles->first()?->name,

            // Assigned branches with pivot information
            'branches' => $user->branches->map(function ($branch) {
                return [
                    'id' => $branch->id,
                    'name' => $branch->name,
                    'pivot' => [
                        'is_default' => $branch->pivot->is_default,
                    ],
                ];
            }),
        ];
    }



    public function updateUser($id,  $data)
    {
        return DB::transaction(function () use ($id, $data) {

            $user = User::findOrFail($id);

            // Update basic user information
            $user->update([
                'name' => $data['name'],
                'email' => $data['email'],
            ]);

            // Update branch assignments
            $branches = [];

            foreach ($data['branches'] as $branchId) {
                $branches[$branchId] = [
                    'is_default' => $branchId == $data['default_branch'] ? 1 : 0,
                ];
            }

            $user->branches()->sync($branches);

            // Update assigned role
            $user->syncRoles($data['role']);

            return $user;
        });
    }


    public function deleteUser($id)
    {
        return DB::transaction(function () use ($id) {

            $user = User::findOrFail($id);

            // Remove branch assignments
            $user->branches()->detach();

            // Remove assigned roles
            $user->syncRoles([]);

            // Delete user
            $user->delete();

            return true;
        });
    }
}
