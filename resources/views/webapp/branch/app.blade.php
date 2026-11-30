```blade
@extends('layouts.app')

@section('content')
    <div class="space-y-6">

        {{-- Page Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Branch</h1>
                <p class="mt-1 text-sm text-gray-500">
                    Manage your pharmacy branches.
                </p>
            </div>

            <button type="button" id="openBranchModal"
                class="inline-flex items-center justify-center gap-2 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-blue-700 transition">
                Add Branch </button>
        </div>

        {{-- Branch Table --}}
        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">

            {{-- Table Header --}}
            <div
                class="flex flex-col gap-3 border-b border-gray-200 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-base font-semibold text-gray-900">
                        All Branches
                    </h2>
                    <p class="mt-1 text-sm text-gray-500">
                        Overview of all registered pharmacy branches.
                    </p>
                </div>

                <span class="text-sm font-medium text-gray-500">
                    Total: 4 Branches
                </span>
            </div>

            {{-- Responsive Table --}}
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">

                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                #
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                Branch Name
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                City
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                Status
                            </th>
                            <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">
                                Action
                            </th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-gray-100 bg-white">

                        {{-- Dummy Row 1 --}}
                        <tr class="hover:bg-gray-50 transition">
                            <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-500">01</td>
                            <td class="whitespace-nowrap px-6 py-4">
                                <span class="text-sm font-semibold text-gray-900">Main Branch</span>
                            </td>
                            <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-600">Colombo</td>
                            <td class="whitespace-nowrap px-6 py-4">
                                <span
                                    class="inline-flex rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700">
                                    Active
                                </span>
                            </td>
                            <td class="whitespace-nowrap px-6 py-4 text-right">
                                <div class="flex justify-end gap-2">
                                    <a href="#" class="rounded-lg p-2 text-blue-600 hover:bg-blue-50" title="Edit">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none"
                                            viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="m16.862 4.487 2.651 2.651M7.5 20.25H3.75V16.5L16.862 3.388a1.875 1.875 0 0 1 2.651 2.651L7.5 20.25Z" />
                                        </svg>
                                    </a>
                                    <button type="button" class="rounded-lg p-2 text-red-600 hover:bg-red-50"
                                        title="Delete">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none"
                                            viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M6 7h12m-10 0 .5 13h7L16 7M9 7V4h6v3" />
                                        </svg>
                                    </button>
                                </div>
                            </td>
                        </tr>

                        {{-- Dummy Row 2 --}}
                        <tr class="hover:bg-gray-50 transition">
                            <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-500">02</td>
                            <td class="whitespace-nowrap px-6 py-4">
                                <span class="text-sm font-semibold text-gray-900">City Branch</span>
                            </td>
                            <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-600">Kandy</td>
                            <td class="whitespace-nowrap px-6 py-4">
                                <span
                                    class="inline-flex rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700">
                                    Active
                                </span>
                            </td>
                            <td class="whitespace-nowrap px-6 py-4 text-right">
                                <div class="flex justify-end gap-2">
                                    <a href="#" class="rounded-lg p-2 text-blue-600 hover:bg-blue-50" title="Edit">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none"
                                            viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="m16.862 4.487 2.651 2.651M7.5 20.25H3.75V16.5L16.862 3.388a1.875 1.875 0 0 1 2.651 2.651L7.5 20.25Z" />
                                        </svg>
                                    </a>
                                    <button type="button" class="rounded-lg p-2 text-red-600 hover:bg-red-50"
                                        title="Delete">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none"
                                            viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M6 7h12m-10 0 .5 13h7L16 7M9 7V4h6v3" />
                                        </svg>
                                    </button>
                                </div>
                            </td>
                        </tr>

                        {{-- Dummy Row 3 --}}
                        <tr class="hover:bg-gray-50 transition">
                            <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-500">03</td>
                            <td class="whitespace-nowrap px-6 py-4">
                                <span class="text-sm font-semibold text-gray-900">North Branch</span>
                            </td>
                            <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-600">Jaffna</td>
                            <td class="whitespace-nowrap px-6 py-4">
                                <span
                                    class="inline-flex rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-600">
                                    Inactive
                                </span>
                            </td>
                            <td class="whitespace-nowrap px-6 py-4 text-right">
                                <div class="flex justify-end gap-2">
                                    <a href="#" class="rounded-lg p-2 text-blue-600 hover:bg-blue-50" title="Edit">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none"
                                            viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="m16.862 4.487 2.651 2.651M7.5 20.25H3.75V16.5L16.862 3.388a1.875 1.875 0 0 1 2.651 2.651L7.5 20.25Z" />
                                        </svg>
                                    </a>
                                    <button type="button" class="rounded-lg p-2 text-red-600 hover:bg-red-50"
                                        title="Delete">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none"
                                            viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M6 7h12m-10 0 .5 13h7L16 7M9 7V4h6v3" />
                                        </svg>
                                    </button>
                                </div>
                            </td>
                        </tr>

                        {{-- Dummy Row 4 --}}
                        <tr class="hover:bg-gray-50 transition">
                            <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-500">04</td>
                            <td class="whitespace-nowrap px-6 py-4">
                                <span class="text-sm font-semibold text-gray-900">South Branch</span>
                            </td>
                            <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-600">Galle</td>
                            <td class="whitespace-nowrap px-6 py-4">
                                <span
                                    class="inline-flex rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700">
                                    Active
                                </span>
                            </td>
                            <td class="whitespace-nowrap px-6 py-4 text-right">
                                <div class="flex justify-end gap-2">
                                    <a href="#" class="rounded-lg p-2 text-blue-600 hover:bg-blue-50"
                                        title="Edit">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none"
                                            viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="m16.862 4.487 2.651 2.651M7.5 20.25H3.75V16.5L16.862 3.388a1.875 1.875 0 0 1 2.651 2.651L7.5 20.25Z" />
                                        </svg>
                                    </a>
                                    <button type="button" class="rounded-lg p-2 text-red-600 hover:bg-red-50"
                                        title="Delete">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none"
                                            viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M6 7h12m-10 0 .5 13h7L16 7M9 7V4h6v3" />
                                        </svg>
                                    </button>
                                </div>
                            </td>
                        </tr>

                    </tbody>
                </table>
            </div>

            {{-- Table Footer --}}
            <div
                class="flex flex-col gap-3 border-t border-gray-200 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-sm text-gray-500">
                    Showing <span class="font-medium text-gray-900">1</span> to
                    <span class="font-medium text-gray-900">4</span> of
                    <span class="font-medium text-gray-900">4</span> branches
                </p>

                <div class="flex items-center gap-2">
                    <button type="button" disabled
                        class="rounded-lg border border-gray-200 px-3 py-2 text-sm text-gray-400">
                        Previous
                    </button>
                    <button type="button" class="rounded-lg bg-blue-600 px-3 py-2 text-sm font-medium text-white">
                        1
                    </button>
                    <button type="button" disabled
                        class="rounded-lg border border-gray-200 px-3 py-2 text-sm text-gray-400">
                        Next
                    </button>
                </div>
            </div>

        </div>

        {{-- Add Branch Modal --}}
        <div id="branchModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-gray-900/50 p-4">

            <div class="w-full max-w-2xl overflow-hidden rounded-xl bg-white shadow-xl">

                {{-- Modal Header --}}
                <div class="flex items-center justify-between border-b border-gray-200 px-6 py-4">
                    <div>
                        <h2 class="text-lg font-bold text-gray-900">Add New Branch</h2>
                        <p class="mt-1 text-sm text-gray-500">
                            Enter the branch information below.
                        </p>
                    </div>

                    <button type="button" id="closeBranchModal"
                        class="rounded-lg p-2 text-gray-400 hover:bg-gray-100 hover:text-gray-700">
                        <i class="fa-solid fa-xmark text-lg"></i>
                    </button>
                </div>

                {{-- Modal Form --}}
                <form action="{{ route('branch.add') }}" method="POST" id="branchForm">
                    @csrf

                    <div class="grid grid-cols-1 gap-5 px-6 py-6 sm:grid-cols-2">

                        {{-- Branch Name --}}
                        <div>
                            <label for="name" class="mb-2 block text-sm font-medium text-gray-700">
                                Branch Name <span class="text-red-500">*</span>
                            </label>
                            <input type="text" name="name" id="name" placeholder="Enter branch name"
                                maxlength="150"
                                class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                        </div>

                        {{-- Branch Code --}}
                        <div>
                            <label for="code" class="mb-2 block text-sm font-medium text-gray-700">
                                Branch Code <span class="text-red-500">*</span>
                            </label>
                            <input type="text" name="code" id="code" placeholder="Example: BR-001"
                                maxlength="20"
                                class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                        </div>

                        {{-- Phone --}}
                        <div>
                            <label for="phone" class="mb-2 block text-sm font-medium text-gray-700">
                                Phone <span class="text-red-500">*</span>
                            </label>
                            <input type="number" name="phone" id="phone" placeholder="Enter phone number"
                                maxlength="30"
                                class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                        </div>

                        {{-- Email --}}
                        <div>
                            <label for="email" class="mb-2 block text-sm font-medium text-gray-700">
                                Email Address
                            </label>
                            <input type="text" name="email" id="email" placeholder="branch@example.com"
                                class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                        </div>

                        {{-- City --}}
                        <div>
                            <label for="city" class="mb-2 block text-sm font-medium text-gray-700">
                                City
                            </label>
                            <input type="text" name="city" id="city" placeholder="Enter city"
                                maxlength="100"
                                class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                        </div>

                        {{-- Status --}}
                        <div>
                            <label class="mb-2 block text-sm font-medium text-gray-700">
                                Branch Status
                            </label>

                            <label class="flex h-[42px] cursor-pointer items-center gap-3">
                                <input type="hidden" name="is_active" value="0">
                                <input type="checkbox" name="is_active" value="1" checked
                                    class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500">

                                <span class="text-sm text-gray-700">Active Branch</span>
                            </label>
                        </div>

                        {{-- Address --}}
                        <div class="sm:col-span-2">
                            <label for="address" class="mb-2 block text-sm font-medium text-gray-700">
                                Address
                            </label>
                            <textarea name="address" id="address" rows="3" placeholder="Enter complete branch address"
                                class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100"></textarea>
                        </div>

                    </div>

                    {{-- Modal Footer --}}
                    <div class="flex justify-end gap-3 border-t border-gray-200 bg-gray-50 px-6 py-4">
                        <button type="button" id="cancelBranchModal"
                            class="rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-100">
                            Cancel
                        </button>

                        <button type="submit"
                            class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">
                            Save Branch
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@section('script')
    @vite('resources/js/branch.js')
@endsection
