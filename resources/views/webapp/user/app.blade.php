@extends('layouts.app')

@section('content')
    <div class="space-y-6">

        {{-- Page Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Roles</h1>
                <p class="mt-1 text-sm text-gray-500">
                    Manage your pharmacy roles.
                </p>
            </div>

            <button type="button" id="openRoleModal"
                class="inline-flex items-center justify-center gap-2 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-blue-700 transition">
                Add Role </button>
        </div>

        {{-- Role Table --}}
        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">

            {{-- Table Header --}}
            <div
                class="flex flex-col gap-3 border-b border-gray-200 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-base font-semibold text-gray-900">
                        All Roles
                    </h2>
                    <p class="mt-1 text-sm text-gray-500">
                        Overview of all registered pharmacy branches.
                    </p>
                </div>


            </div>

            {{-- Responsive Table --}}
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200" id="roleTable" data-url="{{ route('role.all') }}">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                #
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                Role Name
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                Permissions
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



        <div id="roleModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-gray-900/50 p-4">

            <div class="w-full max-w-3xl overflow-hidden rounded-xl bg-white shadow-xl">

                {{-- Modal Header --}}
                <div class="flex items-center justify-between border-b border-gray-200 px-6 py-4">

                    <div>
                        <h2 class="text-lg font-bold text-gray-900" id="roleModalTitle">
                            Add New Role
                        </h2>

                        <p class="mt-1 text-sm text-gray-500">
                            Create a role and assign permissions.
                        </p>
                    </div>

                    <button type="button" id="closeRoleModal"
                        class="rounded-lg p-2 text-gray-400 hover:bg-gray-100 hover:text-gray-700">
                        <i class="fa-solid fa-xmark text-lg"></i>
                    </button>

                </div>

                {{-- Modal Form --}}
                <form id="roleForm" action="{{ route('role.add') }}" method="POST" data-add-url="{{ route('role.add') }}">
                    @csrf

                    <div class="max-h-[65vh] space-y-5 overflow-y-auto px-6 py-6">

                        {{-- Role Name --}}
                        <div>

                            <label for="role_name" class="mb-2 block text-sm font-medium text-gray-700">
                                Role Name <span class="text-red-500">*</span>
                            </label>

                            <input type="text" name="name" id="role_name" maxlength="100"
                                placeholder="Example: Branch Manager"
                                class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">

                            <span class="role_name_error text-sm text-red-500"></span>

                        </div>

                        {{-- Permissions --}}
                        <div>

                            <div class="mb-3 flex items-center justify-between">

                                <h3 class="text-sm font-semibold text-gray-800">
                                    Assign Permissions
                                </h3>

                                <button type="button" id="selectAllPermissions"
                                    class="text-xs font-semibold text-blue-600 hover:underline">
                                    Select All
                                </button>

                            </div>

                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">

                                @foreach ($permissions as $module => $modulePermissions)
                                    <fieldset class="permission-group rounded-lg border border-gray-200 p-3">

                                        <legend class="px-1 text-xs font-bold uppercase tracking-wide text-gray-500">
                                            {{ \Illuminate\Support\Str::headline($module) }}
                                        </legend>

                                        <div class="mt-2 space-y-2">



                                            @foreach ($modulePermissions as $permission)
                                                <label class="flex cursor-pointer items-center gap-2 text-sm text-gray-600">

                                                    <input type="checkbox" name="permissions[]"
                                                        value="{{ $permission->name }}"
                                                        class="permission-checkbox rounded border-gray-300 text-blue-600 focus:ring-blue-500">

                                                    <span>
                                                        {{ \Illuminate\Support\Str::headline(\Illuminate\Support\Str::after($permission->name, '.')) }}
                                                    </span>

                                                </label>
                                            @endforeach

                                        </div>

                                    </fieldset>
                                @endforeach

                            </div>

                            <span class="permissions_error text-sm text-red-500"></span>

                        </div>

                    </div>

                    {{-- Modal Footer --}}
                    <div class="flex justify-end gap-3 border-t border-gray-200 bg-gray-50 px-6 py-4">

                        <button type="button" id="cancelRoleModal"
                            class="rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-100">
                            Cancel
                        </button>

                        <button type="submit" id="saveRoleBtn"
                            class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">

                            <span class="save-text">Save Role</span>

                            <span class="save-loading hidden">
                                Saving...
                            </span>

                        </button>

                    </div>

                </form>

            </div>
        </div>


    </div>
@endsection

@section('script')
    @vite('resources/js/role.js')
@endsection
