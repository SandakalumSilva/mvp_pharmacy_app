@extends('layouts.app')

@section('content')
    <div class="space-y-6">

        {{-- Page Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Unit Management</h1>
                <p class="mt-1 text-sm text-gray-500">
                    Manage measurement units used for pharmacy products.
                </p>
            </div>

            {{-- @can('units.create') --}}
                <button type="button" id="openUnitAddModal"
                    class="inline-flex items-center justify-center gap-2 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-blue-700 transition">
                    Add Unit
                </button>
            {{-- @endcan --}}
        </div>

        {{-- Unit Table --}}
        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">

            <div class="flex flex-col gap-3 border-b border-gray-200 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-base font-semibold text-gray-900">All Units</h2>
                    <p class="mt-1 text-sm text-gray-500">Overview of all measurement units.</p>
                </div>
            </div>

            {{-- Filters --}}
            <div class="grid grid-cols-1 gap-3 border-b border-gray-200 bg-gray-50 px-5 py-4 sm:grid-cols-2">
                <div>
                    <label for="filterUnitStatus" class="mb-1 block text-xs font-semibold uppercase tracking-wider text-gray-500">
                        Status
                    </label>
                    <select id="filterUnitStatus"
                        class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                        <option value="">All Status</option>
                        <option value="1">Active</option>
                        <option value="0">Inactive</option>
                    </select>
                </div>
                <div>
                    <label for="unitSearch" class="mb-1 block text-xs font-semibold uppercase tracking-wider text-gray-500">
                        Search (Name / Short Name)
                    </label>
                    <input type="text" id="unitSearch" placeholder="Search unit name or short name"
                        class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200" id="unitTable"
                    data-url="{{ route('unit.all') }}"
                    data-add-url="{{ route('unit.add') }}"
                    data-view-url="{{ route('unit.view', ':id') }}"
                    data-edit-url="{{ route('unit.edit', ':id') }}"
                    data-update-url="{{ route('unit.update', ':id') }}"
                    data-status-url="{{ route('unit.status', ':id') }}"
                    data-delete-url="{{ route('unit.delete', ':id') }}">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">#</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Unit Name</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Short Name</th>
                            <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Created Date</th>
                            <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 bg-white"></tbody>
                </table>
            </div>

            <div class="border-t border-gray-200 px-5 py-4"></div>
        </div>

        {{-- Add Unit Modal --}}
        <div id="unitAddModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-gray-900/50 p-4">
            <div class="w-full max-w-lg overflow-hidden rounded-xl bg-white shadow-xl">
                <div class="flex items-center justify-between border-b border-gray-200 px-6 py-4">
                    <div>
                        <h2 class="text-lg font-bold text-gray-900">Add New Unit</h2>
                        <p class="mt-1 text-sm text-gray-500">Enter the unit information below.</p>
                    </div>
                    <button type="button" id="closeUnitAddModal" class="rounded-lg p-2 text-gray-400 hover:bg-gray-100 hover:text-gray-700">
                        <i class="fa-solid fa-xmark text-lg"></i>
                    </button>
                </div>

                <form id="unitAddForm" action="{{ route('unit.add') }}" method="POST">
                    @csrf
                    <div class="space-y-5 px-6 py-6">
                        <div>
                            <label for="add_unit_name" class="mb-2 block text-sm font-medium text-gray-700">Unit Name <span class="text-red-500">*</span></label>
                            <input type="text" name="name" id="add_unit_name" maxlength="100" placeholder="Example: Tablet"
                                class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                            <span class="name_error text-sm text-red-500"></span>
                        </div>
                        <div>
                            <label for="add_short_name" class="mb-2 block text-sm font-medium text-gray-700">Short Name <span class="text-red-500">*</span></label>
                            <input type="text" name="short_name" id="add_short_name" maxlength="20" placeholder="Example: tab"
                                class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                            <span class="short_name_error text-sm text-red-500"></span>
                        </div>
                        <div>
                            <label class="mb-2 block text-sm font-medium text-gray-700">Unit Status</label>
                            <label class="flex cursor-pointer items-center gap-3">
                                <input type="hidden" name="is_active" value="0">
                                <input type="checkbox" name="is_active" value="1" checked class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                <span class="text-sm text-gray-700">Active Unit</span>
                            </label>
                            <span class="is_active_error text-sm text-red-500"></span>
                        </div>
                    </div>
                    <div class="flex justify-end gap-3 border-t border-gray-200 bg-gray-50 px-6 py-4">
                        <button type="button" id="cancelUnitAddModal" class="rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-100">Cancel</button>
                        <button type="submit" id="saveUnitBtn" class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">Save Unit</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- View Unit Modal (Read Only) --}}
        <div id="unitViewModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-gray-900/50 p-4">
            <div class="w-full max-w-lg overflow-hidden rounded-xl bg-white shadow-xl">
                <div class="flex items-center justify-between border-b border-gray-200 px-6 py-4">
                    <div>
                        <h2 class="text-lg font-bold text-gray-900">Unit Details</h2>
                        <p class="mt-1 text-sm text-gray-500">Read-only unit information.</p>
                    </div>
                    <button type="button" id="closeUnitViewModal" class="rounded-lg p-2 text-gray-400 hover:bg-gray-100 hover:text-gray-700">
                        <i class="fa-solid fa-xmark text-lg"></i>
                    </button>
                </div>
                <dl class="grid grid-cols-1 gap-4 px-6 py-6 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Unit Name</dt>
                        <dd id="view_unit_name" class="mt-1 font-medium text-gray-900"></dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Short Name</dt>
                        <dd id="view_unit_short_name" class="mt-1 text-gray-800"></dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Status</dt>
                        <dd id="view_unit_status" class="mt-1"></dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Created Date</dt>
                        <dd id="view_unit_created_at" class="mt-1 text-gray-800"></dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Updated Date</dt>
                        <dd id="view_unit_updated_at" class="mt-1 text-gray-800"></dd>
                    </div>
                </dl>
                <div class="flex justify-end border-t border-gray-200 bg-gray-50 px-6 py-4">
                    <button type="button" id="closeUnitViewFooter" class="rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-100">Close</button>
                </div>
            </div>
        </div>

        {{-- Update Unit Modal --}}
        <div id="unitEditModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-gray-900/50 p-4">
            <div class="w-full max-w-lg overflow-hidden rounded-xl bg-white shadow-xl">
                <div class="flex items-center justify-between border-b border-gray-200 px-6 py-4">
                    <div>
                        <h2 class="text-lg font-bold text-gray-900">Update Unit</h2>
                        <p class="mt-1 text-sm text-gray-500">Update the unit information below.</p>
                    </div>
                    <button type="button" id="closeUnitEditModal" class="rounded-lg p-2 text-gray-400 hover:bg-gray-100 hover:text-gray-700">
                        <i class="fa-solid fa-xmark text-lg"></i>
                    </button>
                </div>

                <form id="unitEditForm" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="space-y-5 px-6 py-6">
                        <div>
                            <label for="edit_unit_name" class="mb-2 block text-sm font-medium text-gray-700">Unit Name <span class="text-red-500">*</span></label>
                            <input type="text" name="name" id="edit_unit_name" maxlength="100" placeholder="Example: Tablet"
                                class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                            <span class="name_error text-sm text-red-500"></span>
                        </div>
                        <div>
                            <label for="edit_short_name" class="mb-2 block text-sm font-medium text-gray-700">Short Name <span class="text-red-500">*</span></label>
                            <input type="text" name="short_name" id="edit_short_name" maxlength="20" placeholder="Example: tab"
                                class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                            <span class="short_name_error text-sm text-red-500"></span>
                        </div>
                        <div>
                            <label class="mb-2 block text-sm font-medium text-gray-700">Unit Status</label>
                            <label class="flex cursor-pointer items-center gap-3">
                                <input type="hidden" name="is_active" value="0">
                                <input type="checkbox" name="is_active" value="1" checked class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                <span class="text-sm text-gray-700">Active Unit</span>
                            </label>
                            <span class="is_active_error text-sm text-red-500"></span>
                        </div>
                    </div>
                    <div class="flex justify-end gap-3 border-t border-gray-200 bg-gray-50 px-6 py-4">
                        <button type="button" id="cancelUnitEditModal" class="rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-100">Cancel</button>
                        <button type="submit" id="updateUnitBtn" class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">Update Unit</button>
                    </div>
                </form>
            </div>
        </div>

    </div>
@endsection

@section('script')
    @vite('resources/js/unit.js')
@endsection
