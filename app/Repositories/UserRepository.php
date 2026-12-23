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
use App\Traits\RecordsActivity;
use Illuminate\Support\Facades\Auth;

class UserRepository implements UserInterface
{
    use RecordsActivity;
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



    public function addUser($data): User
    {
        return DB::transaction(function () use ($data) {

            // Create user
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make(Str::random(64)),
            ]);

            // Prepare branch assignments
            $branches = [];

            foreach ($data['branches'] as $branchId) {
                $branches[$branchId] = [
                    'is_default' =>
                    (int) $branchId === (int) $data['default_branch'],
                ];
            }

            // Assign branches
            $user->branches()->sync($branches);

            // Assign role
            $user->assignRole($data['role']);

            // Activity log
            $this->recordActivity(
                Auth::user(),
                'users',
                'created',
                "Created user {$user->name}.",
                [
                    'user_id' => $user->id,
                    'role' => $data['role'],
                    'branches' => $data['branches'],
                ],
                $user
            );

            return $user;
        });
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

            $actor = Auth::user();
            $this->recordActivity(
                $actor,
                'users',
                'updated',
                "Updated user {$user->name}.",
                [
                    'user_id' => $user->id,
                ],
                $user
            );

            return $user;
        });
    }


    public function deleteUser($id)
    {
        return DB::transaction(function () use ($id) {

            $user = User::findOrFail($id);

            $actor = Auth::user();
            $this->recordActivity(
                $actor,
                'users',
                'deleted',
                "Deleted user {$user->name}.",
                [
                    'user_id' => $user->id,
                ],
                $user
            );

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
