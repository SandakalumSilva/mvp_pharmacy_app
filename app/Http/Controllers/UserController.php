<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateUserRequest;
use App\Http\Requests\UserRequest;
use App\Interfaces\UserInterface;
use App\Jobs\SendUserPasswordSetupEmail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Yajra\DataTables\Facades\DataTables;

class UserController extends Controller
{
    protected $userRepository;
    public function __construct(UserInterface $userRepository)
    {
        $this->userRepository = $userRepository;
    }
    public function getAllUsers(Request $request)
    {
        $allUsers = $this->userRepository->getAllUsers($request);


        if ($request->ajax()) {

            return DataTables::of($allUsers)

                ->addIndexColumn()

                // Display assigned branches
                ->addColumn('branches', function ($user) {

                    return $user->branches
                        ->map(function ($branch) {

                            $defaultLabel = $branch->pivot->is_default
                                ? ' (Default)'
                                : '';

                            return '<span class="inline-block rounded-md bg-blue-50 px-2 py-1 text-xs font-medium text-blue-700 mr-1 mb-1">'
                                . e($branch->name . $defaultLabel)
                                . '</span>';
                        })
                        ->implode(' ');
                })

                // Action buttons
                ->addColumn('action', function ($user) {

                    return '
                <div class="flex justify-end gap-2">

                    <button type="button"
                        class="edit-user rounded-lg bg-blue-50 px-3 py-1.5 text-sm font-medium text-blue-700 hover:bg-blue-100"
                        data-id="' . $user->id . '">
                        Edit
                    </button>

                    <button type="button"
                        class="delete-user rounded-lg bg-red-50 px-3 py-1.5 text-sm font-medium text-red-700 hover:bg-red-100"
                        data-id="' . $user->id . '">
                        Delete
                    </button>

                </div>
            ';
                })

                ->rawColumns(['branches', 'action'])
                ->make(true);
        }


        $roles = $this->userRepository->getAllRoles();
        $branches = $this->userRepository->getAllBranches();
        return view('webapp.user.user', compact('roles', 'branches'));
    }

    public function addUser(UserRequest $request)
    {
        try {
            $user = $this->userRepository->addUser(
                $request->validated()
            );

            SendUserPasswordSetupEmail::dispatch($user);

            return response()->json([
                'user' => $user,
                'status' => true,
                'message' => 'User created successfully. Password setup email sent!'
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
        $user = $this->userRepository->editUser($id);

        return response()->json($user);
    }


    public function updateUser(UpdateUserRequest $request, $id)
    {
        $result = $this->userRepository->updateUser($id, $request->validated());

        return response()->json([
            'status' => true,
            'message' => 'User updated successfully.',
        ]);
    }

    public function deleteUser($id)
    {
        $this->userRepository->deleteUser($id);

        return response()->json([
            'status' => true,
            'message' => 'User deleted successfully.',
        ]);
    }
}
