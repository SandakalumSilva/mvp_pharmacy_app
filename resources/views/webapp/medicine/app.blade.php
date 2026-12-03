@extends('layouts.app')

@section('content')
    <div class="space-y-6">

        {{-- Page Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Roles</h1>
                <p class="mt-1 text-sm text-gray-500">
                    Manage your pharmacy Product & Medicine.
                </p>
            </div>

            <button type="button" id="openRoleModal"
                class="inline-flex items-center justify-center gap-2 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-blue-700 transition">
                Add Medicine </button>
        </div>

        {{-- Role Table --}}
        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">

            {{-- Table Header --}}
            <div
                class="flex flex-col gap-3 border-b border-gray-200 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-base font-semibold text-gray-900">
                        All Medicine & Products
                    </h2>
                    <p class="mt-1 text-sm text-gray-500">
                        Overview of all registered pharmacy products & medicine.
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

            <div class="w-full max-w-lg overflow-hidden rounded-xl bg-white shadow-xl">

                {{-- Modal Header --}}
                <div class="flex items-center justify-between border-b border-gray-200 px-6 py-4">
                    <div>
                        <h2 class="text-lg font-bold text-gray-900">Add New Role</h2>
                        <p class="mt-1 text-sm text-gray-500">
                            Enter the role name below.
                        </p>
                    </div>

                    <button type="button" id="closeRoleModal"
                        class="rounded-lg p-2 text-gray-400 hover:bg-gray-100 hover:text-gray-700">
                        <i class="fa-solid fa-xmark text-lg"></i>
                    </button>
                </div>

                {{-- Modal Form --}}
                <form action="{{ route('role.add') }}" method="POST" id="roleForm" data-add-url="{{ route('role.add') }}">
                    @csrf

                    <div class="px-6 py-6">
                        <label for="role_name" class="mb-2 block text-sm font-medium text-gray-700">
                            Role Name <span class="text-red-500">*</span>
                        </label>

                        <input type="text" name="name" id="role_name" placeholder="Example: Branch Manager"
                            maxlength="100"
                            class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">

                        <span class="role_name_error text-sm text-red-500"></span>
                    </div>

                    {{-- Modal Footer --}}
                    <div class="flex justify-end gap-3 border-t border-gray-200 bg-gray-50 px-6 py-4">

                        <button type="button" id="cancelRoleModal"
                            class="rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-100">
                            Cancel
                        </button>

                        <button type="submit" id="saveRoleBtn"
                            class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">
                            Save Role
                        </button>

                    </div>
                </form>
            </div>
        </div>

    </div>
@endsection

@section('script')
    @vite('resources/js/medicine.js')
@endsection
