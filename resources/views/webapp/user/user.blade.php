@extends('layouts.app')

@section('content')
    <div class="space-y-6">

        {{-- Page Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Users</h1>
                <p class="mt-1 text-sm text-gray-500">
                    Manage your pharmacy users.
                </p>
            </div>

            <button type="button" id="openUserModal"
                class="inline-flex items-center justify-center gap-2 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-blue-700 transition">
                Add User </button>
        </div>

        {{-- User Table --}}
        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">

            {{-- Table Header --}}
            <div
                class="flex flex-col gap-3 border-b border-gray-200 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-base font-semibold text-gray-900">
                        All Users
                    </h2>
                    <p class="mt-1 text-sm text-gray-500">
                        Overview of all registered pharmacy Users.
                    </p>
                </div>


            </div>

            {{-- Responsive Table --}}
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200" id="userTable" data-url="{{ route('user.all') }}">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                #
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                User Name
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                Branches
                            </th>
                            <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">
                                Action
                            </th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-gray-100 bg-white">
                    </tbody>
                </table>
            </div>

            {{-- Table Footer --}}
            <div
                class="flex flex-col gap-3 border-t border-gray-200 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">

            </div>

        </div>



        <div id="userModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-gray-900/50 p-4">

            <div class="w-full max-w-lg overflow-hidden rounded-xl bg-white shadow-xl">

                {{-- Modal Header --}}
                <div class="flex items-center justify-between border-b border-gray-200 px-6 py-4">
                    <div>
                        <h2 class="text-lg font-bold text-gray-900">Add New User</h2>
                        <p class="mt-1 text-sm text-gray-500">
                            Enter the user information below.
                        </p>
                    </div>

                    <button type="button" id="closeUserModal"
                        class="rounded-lg p-2 text-gray-400 hover:bg-gray-100 hover:text-gray-700">
                        <i class="fa-solid fa-xmark text-lg"></i>
                    </button>
                </div>

                {{-- Modal Form --}}
                <form action="{{ route('user.add') }}" method="POST" id="userForm" data-add-url="{{ route('user.add') }}">
                    @csrf

                    <div class="space-y-5 px-6 py-6">

                        {{-- Name --}}
                        <div>
                            <label for="user_name" class="mb-2 block text-sm font-medium text-gray-700">
                                Full Name <span class="text-red-500">*</span>
                            </label>

                            <input type="text" name="name" id="user_name" placeholder="Enter full name"
                                class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">

                            <span class="name_error text-sm text-red-500"></span>
                        </div>

                        {{-- Email --}}
                        <div>
                            <label for="user_email" class="mb-2 block text-sm font-medium text-gray-700">
                                Email Address <span class="text-red-500">*</span>
                            </label>

                            <input type="email" name="email" id="user_email" placeholder="user@example.com"
                                class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">

                            <span class="email_error text-sm text-red-500"></span>
                        </div>

                        {{-- Phone --}}
                        <div>
                            <label for="user_phone" class="mb-2 block text-sm font-medium text-gray-700">
                                Phone Number
                            </label>

                            <input type="text" name="phone" id="user_phone" placeholder="Enter phone number"
                                class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">

                            <span class="phone_error text-sm text-red-500"></span>
                        </div>

                        {{-- Role --}}
                        <div>
                            <label for="user_role" class="mb-2 block text-sm font-medium text-gray-700">
                                User Role <span class="text-red-500">*</span>
                            </label>

                            <select name="role" id="user_role"
                                class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                                <option value="">Select Role</option>
                                @foreach ($roles as $role)
                                    <option value="{{ $role->name }}">
                                        {{ $role->name }}
                                    </option>
                                @endforeach
                            </select>

                            <span class="role_error text-sm text-red-500"></span>
                        </div>

                        {{-- Branches --}}
                        <div>
                            <label class="mb-2 block text-sm font-medium text-gray-700">
                                Assign Branches <span class="text-red-500">*</span>
                            </label>

                            <div class="space-y-2 rounded-lg border border-gray-200 p-3">
                                @foreach ($branches as $branch)
                                    <label class="flex items-center gap-3">
                                        <input type="checkbox" name="branches[]" value="{{ $branch->id }}"
                                            class="h-4 w-4 rounded border-gray-300 text-blue-600">

                                        <span class="text-sm text-gray-700">
                                            {{ $branch->name }}
                                        </span>
                                    </label>
                                @endforeach
                            </div>

                            <span class="branches_error text-sm text-red-500"></span>
                        </div>

                        {{-- Default Branch --}}
                        <div>
                            <label for="default_branch" class="mb-2 block text-sm font-medium text-gray-700">
                                Default Branch <span class="text-red-500">*</span>
                            </label>

                            <select name="default_branch" id="default_branch"
                                class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                                <option value="">Select Default Branch</option>
                                @foreach ($branches as $branch)
                                    <option value="{{ $branch->id }}">
                                        {{ $branch->name }}
                                    </option>
                                @endforeach
                            </select>

                            <span class="default_branch_error text-sm text-red-500"></span>
                        </div>

                    </div>

                    {{-- Modal Footer --}}
                    <div class="flex justify-end gap-3 border-t border-gray-200 bg-gray-50 px-6 py-4">

                        <button type="button" id="cancelUserModal"
                            class="rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-100">
                            Cancel
                        </button>

                        <button type="submit" id="saveUserBtn"
                            class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">
                            Save User
                        </button>

                    </div>
                </form>
            </div>
        </div>


    </div>
@endsection

@section('script')
    @vite('resources/js/user.js')
@endsection
