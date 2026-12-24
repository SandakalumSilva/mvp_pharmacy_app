@extends('layouts.app')

@section('content')
    <div class="space-y-6">

        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Customer Management</h1>
                <p class="mt-1 text-sm text-gray-500">
                    Manage your pharmacy customers and their contact information.
                </p>
            </div>

            @can('customers.create')
                <button type="button" id="openCustomerAddModal"
                    class="inline-flex items-center justify-center gap-2 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-blue-700 transition">
                    Add Customer
                </button>
            @endcan
        </div>

        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">

            <div class="flex flex-col gap-3 border-b border-gray-200 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-base font-semibold text-gray-900">All Customers</h2>
                    <p class="mt-1 text-sm text-gray-500">Overview of all registered pharmacy customers.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-3 border-b border-gray-200 bg-gray-50 px-5 py-4 sm:grid-cols-3">
                <div>
                    <label for="filterCustomerStatus" class="mb-1 block text-xs font-semibold uppercase tracking-wider text-gray-500">
                        Status
                    </label>
                    <select id="filterCustomerStatus"
                        class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                        <option value="">All Status</option>
                        <option value="1">Active</option>
                        <option value="0">Inactive</option>
                    </select>
                </div>
                <div>
                    <label for="filterCustomerCity" class="mb-1 block text-xs font-semibold uppercase tracking-wider text-gray-500">
                        City
                    </label>
                    <select id="filterCustomerCity"
                        class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                        <option value="">All Cities</option>
                        @foreach ($cities as $city)
                            <option value="{{ $city }}">{{ $city }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="customerSearch" class="mb-1 block text-xs font-semibold uppercase tracking-wider text-gray-500">
                        Search (Name / Phone / Email / City)
                    </label>
                    <input type="text" id="customerSearch" placeholder="Search customer name, phone, email or city"
                        class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200" id="customerTable"
                    data-url="{{ route('customer.all') }}"
                    data-add-url="{{ route('customer.add') }}"
                    data-view-url="{{ route('customer.view', ':id') }}"
                    data-edit-url="{{ route('customer.edit', ':id') }}"
                    data-update-url="{{ route('customer.update', ':id') }}"
                    data-status-url="{{ route('customer.status', ':id') }}"
                    data-delete-url="{{ route('customer.delete', ':id') }}">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">#</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Customer Name</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Phone</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Email</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">City</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Date of Birth</th>
                            <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">Status</th>
                            <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 bg-white"></tbody>
                </table>
            </div>

            <div class="border-t border-gray-200 px-5 py-4"></div>
        </div>

        {{-- Add Customer Modal --}}
        <div id="customerAddModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-gray-900/50 p-4">
            <div class="w-full max-w-2xl overflow-hidden rounded-xl bg-white shadow-xl">
                <div class="flex items-center justify-between border-b border-gray-200 px-6 py-4">
                    <div>
                        <h2 class="text-lg font-bold text-gray-900">Add New Customer</h2>
                        <p class="mt-1 text-sm text-gray-500">Enter the customer information below.</p>
                    </div>
                    <button type="button" id="closeCustomerAddModal" class="rounded-lg p-2 text-gray-400 hover:bg-gray-100 hover:text-gray-700">
                        <i class="fa-solid fa-xmark text-lg"></i>
                    </button>
                </div>

                <form id="customerAddForm" action="{{ route('customer.add') }}" method="POST">
                    @csrf
                    <div class="space-y-5 px-6 py-6">
                        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                            <div>
                                <label for="add_customer_name" class="mb-2 block text-sm font-medium text-gray-700">Customer Name <span class="text-red-500">*</span></label>
                                <input type="text" name="name" id="add_customer_name" maxlength="180" placeholder="Example: John Silva"
                                    class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                                <span class="name_error text-sm text-red-500"></span>
                            </div>
                            <div>
                                <label for="add_phone" class="mb-2 block text-sm font-medium text-gray-700">Phone</label>
                                <input type="text" name="phone" id="add_phone" maxlength="30" placeholder="Example: +92 300 123-4567"
                                    class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                                <span class="phone_error text-sm text-red-500"></span>
                            </div>
                            <div>
                                <label for="add_email" class="mb-2 block text-sm font-medium text-gray-700">Email</label>
                                <input type="email" name="email" id="add_email" maxlength="255" placeholder="Example: customer@example.com"
                                    class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                                <span class="email_error text-sm text-red-500"></span>
                            </div>
                            <div>
                                <label for="add_date_of_birth" class="mb-2 block text-sm font-medium text-gray-700">Date of Birth</label>
                                <input type="date" name="date_of_birth" id="add_date_of_birth"
                                    class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                                <span class="date_of_birth_error text-sm text-red-500"></span>
                            </div>
                            <div>
                                <label for="add_city" class="mb-2 block text-sm font-medium text-gray-700">City</label>
                                <input type="text" name="city" id="add_city" maxlength="100" placeholder="Example: Lahore"
                                    class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                                <span class="city_error text-sm text-red-500"></span>
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Customer Status</label>
                                <label class="flex cursor-pointer items-center gap-3 pt-2">
                                    <input type="hidden" name="is_active" value="0">
                                    <input type="checkbox" name="is_active" value="1" checked class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                    <span class="text-sm text-gray-700">Active Customer</span>
                                </label>
                                <span class="is_active_error text-sm text-red-500"></span>
                            </div>
                        </div>
                        <div>
                            <label for="add_address" class="mb-2 block text-sm font-medium text-gray-700">Address</label>
                            <textarea name="address" id="add_address" rows="3" placeholder="Street, area, postal code"
                                class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100"></textarea>
                            <span class="address_error text-sm text-red-500"></span>
                        </div>
                        <div>
                            <label for="add_notes" class="mb-2 block text-sm font-medium text-gray-700">Notes</label>
                            <textarea name="notes" id="add_notes" rows="3" placeholder="Any useful notes about the customer"
                                class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100"></textarea>
                            <span class="notes_error text-sm text-red-500"></span>
                        </div>
                    </div>
                    <div class="flex justify-end gap-3 border-t border-gray-200 bg-gray-50 px-6 py-4">
                        <button type="button" id="cancelCustomerAddModal" class="rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-100">Cancel</button>
                        <button type="submit" id="saveCustomerBtn" class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">Save Customer</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- View Customer Modal --}}
        <div id="customerViewModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-gray-900/50 p-4">
            <div class="w-full max-w-2xl overflow-hidden rounded-xl bg-white shadow-xl">
                <div class="flex items-center justify-between border-b border-gray-200 px-6 py-4">
                    <div>
                        <h2 class="text-lg font-bold text-gray-900">Customer Details</h2>
                        <p class="mt-1 text-sm text-gray-500">Read-only customer and contact information.</p>
                    </div>
                    <button type="button" id="closeCustomerViewModal" class="rounded-lg p-2 text-gray-400 hover:bg-gray-100 hover:text-gray-700">
                        <i class="fa-solid fa-xmark text-lg"></i>
                    </button>
                </div>
                <dl class="grid grid-cols-1 gap-4 px-6 py-6 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Customer Name</dt>
                        <dd id="view_customer_name" class="mt-1 font-medium text-gray-900"></dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Phone</dt>
                        <dd id="view_customer_phone" class="mt-1 text-gray-800"></dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Email</dt>
                        <dd id="view_customer_email" class="mt-1 text-gray-800"></dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Date of Birth</dt>
                        <dd id="view_customer_date_of_birth" class="mt-1 text-gray-800"></dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">City</dt>
                        <dd id="view_customer_city" class="mt-1 text-gray-800"></dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Status</dt>
                        <dd id="view_customer_status" class="mt-1"></dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Address</dt>
                        <dd id="view_customer_address" class="mt-1 whitespace-pre-line text-gray-800"></dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Notes</dt>
                        <dd id="view_customer_notes" class="mt-1 whitespace-pre-line text-gray-800"></dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Created Date</dt>
                        <dd id="view_customer_created_at" class="mt-1 text-gray-800"></dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Updated Date</dt>
                        <dd id="view_customer_updated_at" class="mt-1 text-gray-800"></dd>
                    </div>
                </dl>
                <div class="flex justify-end border-t border-gray-200 bg-gray-50 px-6 py-4">
                    <button type="button" id="closeCustomerViewFooter" class="rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-100">Close</button>
                </div>
            </div>
        </div>

        {{-- Update Customer Modal --}}
        <div id="customerEditModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-gray-900/50 p-4">
            <div class="w-full max-w-2xl overflow-hidden rounded-xl bg-white shadow-xl">
                <div class="flex items-center justify-between border-b border-gray-200 px-6 py-4">
                    <div>
                        <h2 class="text-lg font-bold text-gray-900">Update Customer</h2>
                        <p class="mt-1 text-sm text-gray-500">Update the customer information below.</p>
                    </div>
                    <button type="button" id="closeCustomerEditModal" class="rounded-lg p-2 text-gray-400 hover:bg-gray-100 hover:text-gray-700">
                        <i class="fa-solid fa-xmark text-lg"></i>
                    </button>
                </div>

                <form id="customerEditForm" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="space-y-5 px-6 py-6">
                        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                            <div>
                                <label for="edit_customer_name" class="mb-2 block text-sm font-medium text-gray-700">Customer Name <span class="text-red-500">*</span></label>
                                <input type="text" name="name" id="edit_customer_name" maxlength="180" placeholder="Example: John Silva"
                                    class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                                <span class="name_error text-sm text-red-500"></span>
                            </div>
                            <div>
                                <label for="edit_phone" class="mb-2 block text-sm font-medium text-gray-700">Phone</label>
                                <input type="text" name="phone" id="edit_phone" maxlength="30" placeholder="Example: +92 300 123-4567"
                                    class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                                <span class="phone_error text-sm text-red-500"></span>
                            </div>
                            <div>
                                <label for="edit_email" class="mb-2 block text-sm font-medium text-gray-700">Email</label>
                                <input type="email" name="email" id="edit_email" maxlength="255" placeholder="Example: customer@example.com"
                                    class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                                <span class="email_error text-sm text-red-500"></span>
                            </div>
                            <div>
                                <label for="edit_date_of_birth" class="mb-2 block text-sm font-medium text-gray-700">Date of Birth</label>
                                <input type="date" name="date_of_birth" id="edit_date_of_birth"
                                    class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                                <span class="date_of_birth_error text-sm text-red-500"></span>
                            </div>
                            <div>
                                <label for="edit_city" class="mb-2 block text-sm font-medium text-gray-700">City</label>
                                <input type="text" name="city" id="edit_city" maxlength="100" placeholder="Example: Lahore"
                                    class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                                <span class="city_error text-sm text-red-500"></span>
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Customer Status</label>
                                <label class="flex cursor-pointer items-center gap-3 pt-2">
                                    <input type="hidden" name="is_active" value="0">
                                    <input type="checkbox" name="is_active" value="1" checked class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                    <span class="text-sm text-gray-700">Active Customer</span>
                                </label>
                                <span class="is_active_error text-sm text-red-500"></span>
                            </div>
                        </div>
                        <div>
                            <label for="edit_address" class="mb-2 block text-sm font-medium text-gray-700">Address</label>
                            <textarea name="address" id="edit_address" rows="3" placeholder="Street, area, postal code"
                                class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100"></textarea>
                            <span class="address_error text-sm text-red-500"></span>
                        </div>
                        <div>
                            <label for="edit_notes" class="mb-2 block text-sm font-medium text-gray-700">Notes</label>
                            <textarea name="notes" id="edit_notes" rows="3" placeholder="Any useful notes about the customer"
                                class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100"></textarea>
                            <span class="notes_error text-sm text-red-500"></span>
                        </div>
                    </div>
                    <div class="flex justify-end gap-3 border-t border-gray-200 bg-gray-50 px-6 py-4">
                        <button type="button" id="cancelCustomerEditModal" class="rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-100">Cancel</button>
                        <button type="submit" id="updateCustomerBtn" class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">Update Customer</button>
                    </div>
                </form>
            </div>
        </div>

    </div>
@endsection

@section('script')
    @vite('resources/js/customer.js')
@endsection
