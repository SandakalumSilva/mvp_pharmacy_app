@extends('layouts.app')

@section('content')
    <div class="space-y-6">

        {{-- Page Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Product Management</h1>
                <p class="mt-1 text-sm text-gray-500">
                    Manage your pharmacy medicines and products.
                </p>
            </div>

            @can('products.create')
                <button type="button" id="openProductAddModal"
                    class="inline-flex items-center justify-center gap-2 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-blue-700 transition">
                    Add Product
                </button>
            @endcan
        </div>

        {{-- Product Table --}}
        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">

            {{-- Table Header --}}
            <div
                class="flex flex-col gap-3 border-b border-gray-200 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-base font-semibold text-gray-900">
                        All Products
                    </h2>
                    <p class="mt-1 text-sm text-gray-500">
                        Overview of all registered pharmacy products and medicines.
                    </p>
                </div>
            </div>

            {{-- Filters --}}
            <div class="grid grid-cols-1 gap-3 border-b border-gray-200 bg-gray-50 px-5 py-4 sm:grid-cols-3">
                <div>
                    <label for="filterCategory"
                        class="mb-1 block text-xs font-semibold uppercase tracking-wider text-gray-500">
                        Category
                    </label>
                    <select id="filterCategory"
                        class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                        <option value="">All Categories</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="filterUnit"
                        class="mb-1 block text-xs font-semibold uppercase tracking-wider text-gray-500">
                        Unit
                    </label>
                    <select id="filterUnit"
                        class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                        <option value="">All Units</option>
                        @foreach ($units as $unit)
                            <option value="{{ $unit->id }}">{{ $unit->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="barcodeSearch"
                        class="mb-1 block text-xs font-semibold uppercase tracking-wider text-gray-500">
                        Search Barcode / SKU
                    </label>
                    <input type="text" id="barcodeSearch" placeholder="Scan or enter barcode / SKU"
                        class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                </div>
            </div>

            {{-- Responsive Table --}}
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200" id="productTable"
                    data-url="{{ route('product.all') }}"
                    data-add-url="{{ route('product.add') }}"
                    data-view-url="{{ route('product.view', ':id') }}"
                    data-edit-url="{{ route('product.edit', ':id') }}"
                    data-update-url="{{ route('product.update', ':id') }}"
                    data-status-url="{{ route('product.status', ':id') }}"
                    data-delete-url="{{ route('product.delete', ':id') }}">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">#</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Product Name</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Generic Name</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Brand</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">SKU</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Barcode</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Category</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Unit</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Reorder Level</th>
                            <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">Status</th>
                            <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">Action</th>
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

        {{-- Add Product Modal --}}
        <div id="productAddModal"
            class="fixed inset-0 z-50 hidden items-center justify-center bg-gray-900/50 p-4">
            <div class="max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-xl bg-white shadow-xl">

                {{-- Modal Header --}}
                <div class="flex items-center justify-between border-b border-gray-200 px-6 py-4">
                    <div>
                        <h2 class="text-lg font-bold text-gray-900">Add New Product</h2>
                        <p class="mt-1 text-sm text-gray-500">
                            Enter the product information below.
                        </p>
                    </div>

                    <button type="button" id="closeProductAddModal"
                        class="rounded-lg p-2 text-gray-400 hover:bg-gray-100 hover:text-gray-700">
                        <i class="fa-solid fa-xmark text-lg"></i>
                    </button>
                </div>

                <form id="productAddForm" action="{{ route('product.add') }}" method="POST">
                    @csrf

                    <div class="grid grid-cols-1 gap-5 px-6 py-6 sm:grid-cols-2">

                        {{-- Product Name --}}
                        <div>
                            <label for="add_name" class="mb-2 block text-sm font-medium text-gray-700">
                                Product Name <span class="text-red-500">*</span>
                            </label>
                            <input type="text" name="name" id="add_name" maxlength="200"
                                placeholder="Example: Paracetamol 500mg"
                                class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                            <span class="name_error text-sm text-red-500"></span>
                        </div>

                        {{-- Generic Name --}}
                        <div>
                            <label for="add_generic_name" class="mb-2 block text-sm font-medium text-gray-700">
                                Generic Name
                            </label>
                            <input type="text" name="generic_name" id="add_generic_name" maxlength="200"
                                placeholder="Example: Paracetamol"
                                class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                            <span class="generic_name_error text-sm text-red-500"></span>
                        </div>

                        {{-- Brand Name --}}
                        <div>
                            <label for="add_brand_name" class="mb-2 block text-sm font-medium text-gray-700">
                                Brand Name
                            </label>
                            <input type="text" name="brand_name" id="add_brand_name" maxlength="150"
                                placeholder="Example: Panadol"
                                class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                            <span class="brand_name_error text-sm text-red-500"></span>
                        </div>

                        {{-- Category --}}
                        <div>
                            <label for="add_category_id" class="mb-2 block text-sm font-medium text-gray-700">
                                Category
                            </label>
                            <select name="category_id" id="add_category_id"
                                class="w-full rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                                <option value="">Select Category</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                                @endforeach
                            </select>
                            <span class="category_id_error text-sm text-red-500"></span>
                        </div>

                        {{-- Unit --}}
                        <div>
                            <label for="add_unit_id" class="mb-2 block text-sm font-medium text-gray-700">
                                Unit
                            </label>
                            <select name="unit_id" id="add_unit_id"
                                class="w-full rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                                <option value="">Select Unit</option>
                                @foreach ($units as $unit)
                                    <option value="{{ $unit->id }}">{{ $unit->name }}</option>
                                @endforeach
                            </select>
                            <span class="unit_id_error text-sm text-red-500"></span>
                        </div>

                        {{-- SKU --}}
                        <div>
                            <label for="add_sku" class="mb-2 block text-sm font-medium text-gray-700">
                                SKU <span class="text-red-500">*</span>
                            </label>
                            <input type="text" name="sku" id="add_sku" maxlength="60"
                                placeholder="Example: PCM-500-TAB"
                                class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                            <span class="sku_error text-sm text-red-500"></span>
                        </div>

                        {{-- Barcode --}}
                        <div class="sm:col-span-2">
                            <label for="add_barcode" class="mb-2 block text-sm font-medium text-gray-700">
                                Barcode
                            </label>
                            <input type="text" name="barcode" id="add_barcode" maxlength="100"
                                placeholder="Leave empty to auto-generate a Code 128 barcode"
                                class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                            <p class="mt-1 text-xs text-gray-500">
                                Leave blank to generate a unique internal barcode automatically.
                            </p>
                            <span class="barcode_error text-sm text-red-500"></span>
                        </div>

                        {{-- Reorder Level --}}
                        <div>
                            <label for="add_reorder_level" class="mb-2 block text-sm font-medium text-gray-700">
                                Reorder Level
                            </label>
                            <input type="number" name="reorder_level" id="add_reorder_level"
                                min="0" step="0.001" value="0"
                                class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                            <span class="reorder_level_error text-sm text-red-500"></span>
                        </div>

                        {{-- Prescription Required / Active Status --}}
                        <div class="flex flex-col justify-center gap-3">
                            <label class="flex cursor-pointer items-center gap-3">
                                <input type="hidden" name="prescription_required" value="0">
                                <input type="checkbox" name="prescription_required" value="1"
                                    class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                <span class="text-sm text-gray-700">Prescription Required</span>
                            </label>
                            <span class="prescription_required_error text-sm text-red-500"></span>

                            <label class="flex cursor-pointer items-center gap-3">
                                <input type="hidden" name="is_active" value="0">
                                <input type="checkbox" name="is_active" value="1" checked
                                    class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                <span class="text-sm text-gray-700">Active Product</span>
                            </label>
                            <span class="is_active_error text-sm text-red-500"></span>
                        </div>
                    </div>

                    {{-- Modal Footer --}}
                    <div class="flex justify-end gap-3 border-t border-gray-200 bg-gray-50 px-6 py-4">
                        <button type="button" id="cancelProductAddModal"
                            class="rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-100">
                            Cancel
                        </button>
                        <button type="submit" id="saveProductBtn"
                            class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">
                            Save Product
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- View Product Modal (Read Only) --}}
        <div id="productViewModal"
            class="fixed inset-0 z-50 hidden items-center justify-center bg-gray-900/50 p-4">
            <div class="max-h-[90vh] w-full max-w-xl overflow-y-auto rounded-xl bg-white shadow-xl">

                {{-- Modal Header --}}
                <div class="flex items-center justify-between border-b border-gray-200 px-6 py-4">
                    <div>
                        <h2 class="text-lg font-bold text-gray-900">Product Details</h2>
                        <p class="mt-1 text-sm text-gray-500">
                            Read-only product information.
                        </p>
                    </div>

                    <button type="button" id="closeProductViewModal"
                        class="rounded-lg p-2 text-gray-400 hover:bg-gray-100 hover:text-gray-700">
                        <i class="fa-solid fa-xmark text-lg"></i>
                    </button>
                </div>

                {{-- Read-Only Details --}}
                <dl class="grid grid-cols-1 gap-4 px-6 py-6 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Product Name</dt>
                        <dd id="view_name" class="mt-1 font-medium text-gray-900"></dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Generic Name</dt>
                        <dd id="view_generic_name" class="mt-1 text-gray-800"></dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Brand Name</dt>
                        <dd id="view_brand_name" class="mt-1 text-gray-800"></dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">SKU</dt>
                        <dd id="view_sku" class="mt-1 font-mono text-gray-800"></dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Barcode</dt>
                        <dd id="view_barcode" class="mt-1 font-mono text-gray-800"></dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Category</dt>
                        <dd id="view_category" class="mt-1 text-gray-800"></dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Unit</dt>
                        <dd id="view_unit" class="mt-1 text-gray-800"></dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Prescription Required</dt>
                        <dd id="view_prescription_required" class="mt-1 text-gray-800"></dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Reorder Level</dt>
                        <dd id="view_reorder_level" class="mt-1 text-gray-800"></dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Status</dt>
                        <dd id="view_status" class="mt-1"></dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Created At</dt>
                        <dd id="view_created_at" class="mt-1 text-gray-800"></dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Updated At</dt>
                        <dd id="view_updated_at" class="mt-1 text-gray-800"></dd>
                    </div>
                    <div id="view_barcode_image_wrapper" class="sm:col-span-2 hidden">
                        <dt class="mb-2 text-xs font-semibold uppercase tracking-wider text-gray-500">Barcode Image</dt>
                        <dd class="inline-block rounded-lg border border-gray-200 bg-white p-3">
                            <img id="view_barcode_image" src="" alt="Product barcode" class="max-w-full">
                        </dd>
                    </div>
                </dl>

                {{-- Modal Footer --}}
                <div class="flex justify-end border-t border-gray-200 bg-gray-50 px-6 py-4">
                    <button type="button" id="closeProductViewFooter"
                        class="rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-100">
                        Close
                    </button>
                </div>
            </div>
        </div>

        {{-- Update Product Modal --}}
        <div id="productEditModal"
            class="fixed inset-0 z-50 hidden items-center justify-center bg-gray-900/50 p-4">
            <div class="max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-xl bg-white shadow-xl">

                {{-- Modal Header --}}
                <div class="flex items-center justify-between border-b border-gray-200 px-6 py-4">
                    <div>
                        <h2 class="text-lg font-bold text-gray-900">Update Product</h2>
                        <p class="mt-1 text-sm text-gray-500">
                            Update the product information below.
                        </p>
                    </div>

                    <button type="button" id="closeProductEditModal"
                        class="rounded-lg p-2 text-gray-400 hover:bg-gray-100 hover:text-gray-700">
                        <i class="fa-solid fa-xmark text-lg"></i>
                    </button>
                </div>

                <form id="productEditForm" method="POST">
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-1 gap-5 px-6 py-6 sm:grid-cols-2">

                        {{-- Product Name --}}
                        <div>
                            <label for="edit_name" class="mb-2 block text-sm font-medium text-gray-700">
                                Product Name <span class="text-red-500">*</span>
                            </label>
                            <input type="text" name="name" id="edit_name" maxlength="200"
                                placeholder="Example: Paracetamol 500mg"
                                class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                            <span class="name_error text-sm text-red-500"></span>
                        </div>

                        {{-- Generic Name --}}
                        <div>
                            <label for="edit_generic_name" class="mb-2 block text-sm font-medium text-gray-700">
                                Generic Name
                            </label>
                            <input type="text" name="generic_name" id="edit_generic_name" maxlength="200"
                                placeholder="Example: Paracetamol"
                                class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                            <span class="generic_name_error text-sm text-red-500"></span>
                        </div>

                        {{-- Brand Name --}}
                        <div>
                            <label for="edit_brand_name" class="mb-2 block text-sm font-medium text-gray-700">
                                Brand Name
                            </label>
                            <input type="text" name="brand_name" id="edit_brand_name" maxlength="150"
                                placeholder="Example: Panadol"
                                class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                            <span class="brand_name_error text-sm text-red-500"></span>
                        </div>

                        {{-- Category --}}
                        <div>
                            <label for="edit_category_id" class="mb-2 block text-sm font-medium text-gray-700">
                                Category
                            </label>
                            <select name="category_id" id="edit_category_id"
                                class="w-full rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                                <option value="">Select Category</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                                @endforeach
                            </select>
                            <span class="category_id_error text-sm text-red-500"></span>
                        </div>

                        {{-- Unit --}}
                        <div>
                            <label for="edit_unit_id" class="mb-2 block text-sm font-medium text-gray-700">
                                Unit
                            </label>
                            <select name="unit_id" id="edit_unit_id"
                                class="w-full rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                                <option value="">Select Unit</option>
                                @foreach ($units as $unit)
                                    <option value="{{ $unit->id }}">{{ $unit->name }}</option>
                                @endforeach
                            </select>
                            <span class="unit_id_error text-sm text-red-500"></span>
                        </div>

                        {{-- SKU --}}
                        <div>
                            <label for="edit_sku" class="mb-2 block text-sm font-medium text-gray-700">
                                SKU <span class="text-red-500">*</span>
                            </label>
                            <input type="text" name="sku" id="edit_sku" maxlength="60"
                                placeholder="Example: PCM-500-TAB"
                                class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                            <span class="sku_error text-sm text-red-500"></span>
                        </div>

                        {{-- Barcode --}}
                        <div class="sm:col-span-2">
                            <label for="edit_barcode" class="mb-2 block text-sm font-medium text-gray-700">
                                Barcode
                            </label>
                            <input type="text" name="barcode" id="edit_barcode" maxlength="100"
                                placeholder="Leave empty to keep the existing barcode"
                                class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                            <p class="mt-1 text-xs text-gray-500">
                                The existing barcode is preserved unless you enter a new one.
                            </p>
                            <span class="barcode_error text-sm text-red-500"></span>
                        </div>

                        {{-- Reorder Level --}}
                        <div>
                            <label for="edit_reorder_level" class="mb-2 block text-sm font-medium text-gray-700">
                                Reorder Level
                            </label>
                            <input type="number" name="reorder_level" id="edit_reorder_level"
                                min="0" step="0.001" value="0"
                                class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                            <span class="reorder_level_error text-sm text-red-500"></span>
                        </div>

                        {{-- Prescription Required / Active Status --}}
                        <div class="flex flex-col justify-center gap-3">
                            <label class="flex cursor-pointer items-center gap-3">
                                <input type="hidden" name="prescription_required" value="0">
                                <input type="checkbox" name="prescription_required" value="1"
                                    class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                <span class="text-sm text-gray-700">Prescription Required</span>
                            </label>
                            <span class="prescription_required_error text-sm text-red-500"></span>

                            <label class="flex cursor-pointer items-center gap-3">
                                <input type="hidden" name="is_active" value="0">
                                <input type="checkbox" name="is_active" value="1" checked
                                    class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                <span class="text-sm text-gray-700">Active Product</span>
                            </label>
                            <span class="is_active_error text-sm text-red-500"></span>
                        </div>
                    </div>

                    {{-- Modal Footer --}}
                    <div class="flex justify-end gap-3 border-t border-gray-200 bg-gray-50 px-6 py-4">
                        <button type="button" id="cancelProductEditModal"
                            class="rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-100">
                            Cancel
                        </button>
                        <button type="submit" id="updateProductBtn"
                            class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">
                            Update Product
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </div>
@endsection

@section('script')
    @vite('resources/js/product.js')
@endsection
