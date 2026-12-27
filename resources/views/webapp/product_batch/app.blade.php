@extends('layouts.app')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Product Batch Management</h1>
                <p class="mt-1 text-sm text-gray-500">Manage product batches, manufacturing dates, expiry dates, purchase prices, and selling prices.</p>
            </div>
            <button type="button" id="openProductBatchAddModal" class="inline-flex items-center justify-center gap-2 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-blue-700 transition">Add Product Batch</button>
        </div>

        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
            <div class="flex flex-col gap-3 border-b border-gray-200 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-base font-semibold text-gray-900">All Product Batches</h2>
                    <p class="mt-1 text-sm text-gray-500">Track batch pricing and expiry status across products.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-3 border-b border-gray-200 bg-gray-50 px-5 py-4 sm:grid-cols-4">
                <div>
                    <label for="filterBatchProduct" class="mb-1 block text-xs font-semibold uppercase tracking-wider text-gray-500">Product</label>
                    <select id="filterBatchProduct" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                        <option value="">All Products</option>
                        @foreach ($products as $product)
                            <option value="{{ $product->id }}">{{ $product->name }} @if($product->sku) ({{ $product->sku }}) @endif</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="filterBatchStatus" class="mb-1 block text-xs font-semibold uppercase tracking-wider text-gray-500">Status</label>
                    <select id="filterBatchStatus" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                        <option value="">All Status</option>
                        <option value="1">Active</option>
                        <option value="0">Inactive</option>
                    </select>
                </div>
                <div>
                    <label for="filterBatchExpiry" class="mb-1 block text-xs font-semibold uppercase tracking-wider text-gray-500">Expiry Status</label>
                    <select id="filterBatchExpiry" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                        <option value="">All Batches</option>
                        <option value="expired">Expired</option>
                        <option value="expiring_soon">Expiring Soon</option>
                        <option value="valid">Valid</option>
                        <option value="no_expiry">No Expiry Date</option>
                    </select>
                </div>
                <div>
                    <label for="productBatchSearch" class="mb-1 block text-xs font-semibold uppercase tracking-wider text-gray-500">Search</label>
                    <input type="text" id="productBatchSearch" placeholder="Search batch number, product name or SKU" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200" id="productBatchTable"
                    data-url="{{ route('product_batch.all') }}"
                    data-add-url="{{ route('product_batch.add') }}"
                    data-view-url="{{ route('product_batch.view', ':id') }}"
                    data-edit-url="{{ route('product_batch.edit', ':id') }}"
                    data-update-url="{{ route('product_batch.update', ':id') }}"
                    data-status-url="{{ route('product_batch.status', ':id') }}"
                    data-delete-url="{{ route('product_batch.delete', ':id') }}"
                    data-products-url="{{ route('product_batch.products') }}">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">#</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Product Name</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Batch Number</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Manufacturing Date</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Expiry Date</th>
                            <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">Purchase Price</th>
                            <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">Selling Price</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Expiry Status</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Status</th>
                            <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 bg-white"></tbody>
                </table>
            </div>
            <div class="border-t border-gray-200 px-5 py-4"></div>
        </div>

        <div id="productBatchAddModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-gray-900/50 p-4">
            <div class="max-h-[90vh] w-full max-w-3xl overflow-y-auto rounded-xl bg-white shadow-xl">
                <div class="flex items-center justify-between border-b border-gray-200 px-6 py-4">
                    <div>
                        <h2 class="text-lg font-bold text-gray-900">Add Product Batch</h2>
                        <p class="mt-1 text-sm text-gray-500">Create a batch for an existing product. Stock quantity is not changed by this form.</p>
                    </div>
                    <button type="button" id="closeProductBatchAddModal" class="rounded-lg p-2 text-gray-400 hover:bg-gray-100 hover:text-gray-700"><i class="fa-solid fa-xmark text-lg"></i></button>
                </div>
                <form id="productBatchAddForm" action="{{ route('product_batch.add') }}" method="POST">
                    @csrf
                    <div class="space-y-5 px-6 py-6">
                        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                            <div>
                                <label for="add_batch_product_id" class="mb-2 block text-sm font-medium text-gray-700">Product <span class="text-red-500">*</span></label>
                                <select name="product_id" id="add_batch_product_id" class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                                    <option value="">Select product</option>
                                    @foreach ($products as $product)
                                        @if($product->is_active)
                                            <option value="{{ $product->id }}">{{ $product->name }} @if($product->sku) ({{ $product->sku }}) @endif</option>
                                        @endif
                                    @endforeach
                                </select>
                                <span class="product_id_error text-sm text-red-500"></span>
                            </div>
                            <div>
                                <label for="add_batch_number" class="mb-2 block text-sm font-medium text-gray-700">Batch Number <span class="text-red-500">*</span></label>
                                <input type="text" name="batch_number" id="add_batch_number" maxlength="100" class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                                <span class="batch_number_error text-sm text-red-500"></span>
                            </div>
                            <div>
                                <label for="add_manufacturing_date" class="mb-2 block text-sm font-medium text-gray-700">Manufacturing Date</label>
                                <input type="date" name="manufacturing_date" id="add_manufacturing_date" class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                                <span class="manufacturing_date_error text-sm text-red-500"></span>
                            </div>
                            <div>
                                <label for="add_expiry_date" class="mb-2 block text-sm font-medium text-gray-700">Expiry Date</label>
                                <input type="date" name="expiry_date" id="add_expiry_date" class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                                <span class="expiry_date_error text-sm text-red-500"></span>
                            </div>
                            <div>
                                <label for="add_purchase_price" class="mb-2 block text-sm font-medium text-gray-700">Purchase Price <span class="text-red-500">*</span></label>
                                <input type="number" step="0.01" min="0" name="purchase_price" id="add_purchase_price" value="0.00" class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                                <span class="purchase_price_error text-sm text-red-500"></span>
                            </div>
                            <div>
                                <label for="add_selling_price" class="mb-2 block text-sm font-medium text-gray-700">Selling Price <span class="text-red-500">*</span></label>
                                <input type="number" step="0.01" min="0" name="selling_price" id="add_selling_price" value="0.00" class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                                <span class="selling_price_error text-sm text-red-500"></span>
                            </div>
                        </div>
                        <label class="flex cursor-pointer items-center gap-3">
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" name="is_active" value="1" checked class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                            <span class="text-sm text-gray-700">Active Batch</span>
                        </label>
                        <span class="is_active_error text-sm text-red-500"></span>
                    </div>
                    <div class="flex justify-end gap-3 border-t border-gray-200 bg-gray-50 px-6 py-4">
                        <button type="button" id="cancelProductBatchAddModal" class="rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-100">Cancel</button>
                        <button type="submit" id="saveProductBatchBtn" class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">Save Batch</button>
                    </div>
                </form>
            </div>
        </div>

        <div id="productBatchViewModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-gray-900/50 p-4">
            <div class="max-h-[90vh] w-full max-w-3xl overflow-y-auto rounded-xl bg-white shadow-xl">
                <div class="flex items-center justify-between border-b border-gray-200 px-6 py-4">
                    <div>
                        <h2 class="text-lg font-bold text-gray-900">Product Batch Details</h2>
                        <p class="mt-1 text-sm text-gray-500">Read-only batch information.</p>
                    </div>
                    <button type="button" id="closeProductBatchViewModal" class="rounded-lg p-2 text-gray-400 hover:bg-gray-100 hover:text-gray-700"><i class="fa-solid fa-xmark text-lg"></i></button>
                </div>
                <dl class="grid grid-cols-1 gap-4 px-6 py-6 text-sm sm:grid-cols-2">
                    <div><dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Product Name</dt><dd id="view_batch_product_name" class="mt-1 font-medium text-gray-900"></dd></div>
                    <div><dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Product SKU</dt><dd id="view_batch_product_sku" class="mt-1 text-gray-800"></dd></div>
                    <div><dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Batch Number</dt><dd id="view_batch_number" class="mt-1 text-gray-800"></dd></div>
                    <div><dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Expiry Status</dt><dd id="view_batch_expiry_status" class="mt-1"></dd></div>
                    <div><dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Manufacturing Date</dt><dd id="view_batch_manufacturing_date" class="mt-1 text-gray-800"></dd></div>
                    <div><dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Expiry Date</dt><dd id="view_batch_expiry_date" class="mt-1 text-gray-800"></dd></div>
                    <div><dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Purchase Price</dt><dd id="view_batch_purchase_price" class="mt-1 text-gray-800"></dd></div>
                    <div><dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Selling Price</dt><dd id="view_batch_selling_price" class="mt-1 text-gray-800"></dd></div>
                    <div><dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Active Status</dt><dd id="view_batch_is_active" class="mt-1"></dd></div>
                    <div><dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Created Date</dt><dd id="view_batch_created_at" class="mt-1 text-gray-800"></dd></div>
                    <div><dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Updated Date</dt><dd id="view_batch_updated_at" class="mt-1 text-gray-800"></dd></div>
                </dl>
                <div class="flex justify-end border-t border-gray-200 bg-gray-50 px-6 py-4">
                    <button type="button" id="closeProductBatchViewFooter" class="rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-100">Close</button>
                </div>
            </div>
        </div>

        <div id="productBatchEditModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-gray-900/50 p-4">
            <div class="max-h-[90vh] w-full max-w-3xl overflow-y-auto rounded-xl bg-white shadow-xl">
                <div class="flex items-center justify-between border-b border-gray-200 px-6 py-4">
                    <div>
                        <h2 class="text-lg font-bold text-gray-900">Edit Product Batch</h2>
                        <p class="mt-1 text-sm text-gray-500">Update batch details. Historical transaction safety is enforced where references exist.</p>
                    </div>
                    <button type="button" id="closeProductBatchEditModal" class="rounded-lg p-2 text-gray-400 hover:bg-gray-100 hover:text-gray-700"><i class="fa-solid fa-xmark text-lg"></i></button>
                </div>
                <form id="productBatchEditForm" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="space-y-5 px-6 py-6">
                        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                            <div>
                                <label for="edit_batch_product_id" class="mb-2 block text-sm font-medium text-gray-700">Product <span class="text-red-500">*</span></label>
                                <select name="product_id" id="edit_batch_product_id" class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                                    <option value="">Select product</option>
                                    @foreach ($products as $product)
                                        <option value="{{ $product->id }}">{{ $product->name }} @if($product->sku) ({{ $product->sku }}) @endif @unless($product->is_active) (Inactive) @endunless</option>
                                    @endforeach
                                </select>
                                <span class="product_id_error text-sm text-red-500"></span>
                            </div>
                            <div>
                                <label for="edit_batch_number" class="mb-2 block text-sm font-medium text-gray-700">Batch Number <span class="text-red-500">*</span></label>
                                <input type="text" name="batch_number" id="edit_batch_number" maxlength="100" class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                                <span class="batch_number_error text-sm text-red-500"></span>
                            </div>
                            <div>
                                <label for="edit_manufacturing_date" class="mb-2 block text-sm font-medium text-gray-700">Manufacturing Date</label>
                                <input type="date" name="manufacturing_date" id="edit_manufacturing_date" class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                                <span class="manufacturing_date_error text-sm text-red-500"></span>
                            </div>
                            <div>
                                <label for="edit_expiry_date" class="mb-2 block text-sm font-medium text-gray-700">Expiry Date</label>
                                <input type="date" name="expiry_date" id="edit_expiry_date" class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                                <span class="expiry_date_error text-sm text-red-500"></span>
                            </div>
                            <div>
                                <label for="edit_purchase_price" class="mb-2 block text-sm font-medium text-gray-700">Purchase Price <span class="text-red-500">*</span></label>
                                <input type="number" step="0.01" min="0" name="purchase_price" id="edit_purchase_price" class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                                <span class="purchase_price_error text-sm text-red-500"></span>
                            </div>
                            <div>
                                <label for="edit_selling_price" class="mb-2 block text-sm font-medium text-gray-700">Selling Price <span class="text-red-500">*</span></label>
                                <input type="number" step="0.01" min="0" name="selling_price" id="edit_selling_price" class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                                <span class="selling_price_error text-sm text-red-500"></span>
                            </div>
                        </div>
                        <label class="flex cursor-pointer items-center gap-3">
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" name="is_active" id="edit_is_active" value="1" class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                            <span class="text-sm text-gray-700">Active Batch</span>
                        </label>
                        <span class="is_active_error text-sm text-red-500"></span>
                    </div>
                    <div class="flex justify-end gap-3 border-t border-gray-200 bg-gray-50 px-6 py-4">
                        <button type="button" id="cancelProductBatchEditModal" class="rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-100">Cancel</button>
                        <button type="submit" id="updateProductBatchBtn" class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">Update Batch</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@section('script')
    @vite('resources/js/product_batch.js')
@endsection
