@extends('layouts.app')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Purchase Management</h1>
                <p class="mt-1 text-sm text-gray-500">Create and manage draft purchases with item lines and payments. Receiving and stock posting are not implemented yet.</p>
            </div>
            <button type="button" id="openPurchaseAddModal" class="inline-flex items-center justify-center gap-2 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-blue-700 transition">Add Purchase</button>
        </div>

        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
            <div class="flex flex-col gap-3 border-b border-gray-200 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-base font-semibold text-gray-900">All Purchases</h2>
                    <p class="mt-1 text-sm text-gray-500">Draft purchase headers visible only for branches you can access.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-3 border-b border-gray-200 bg-gray-50 px-5 py-4 sm:grid-cols-5">
                <div>
                    <label for="filterPurchaseSupplier" class="mb-1 block text-xs font-semibold uppercase tracking-wider text-gray-500">Supplier</label>
                    <select id="filterPurchaseSupplier" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                        <option value="">All Suppliers</option>
                        @foreach ($suppliers as $supplier)
                            <option value="{{ $supplier->id }}">{{ $supplier->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="filterPurchaseBranch" class="mb-1 block text-xs font-semibold uppercase tracking-wider text-gray-500">Branch</label>
                    <select id="filterPurchaseBranch" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                        <option value="">All Accessible Branches</option>
                        @foreach ($branches as $branch)
                            <option value="{{ $branch->id }}">{{ $branch->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="filterPurchaseStatus" class="mb-1 block text-xs font-semibold uppercase tracking-wider text-gray-500">Status</label>
                    <select id="filterPurchaseStatus" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                        <option value="">All Status</option>
                        <option value="draft">Draft</option>
                        <option value="finalized">Finalized</option>
                        <option value="received">Received</option>
                        <option value="cancelled">Cancelled</option>
                    </select>
                </div>
                <div>
                    <label for="filterPurchaseDateFrom" class="mb-1 block text-xs font-semibold uppercase tracking-wider text-gray-500">Date From</label>
                    <input type="date" id="filterPurchaseDateFrom" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                </div>
                <div>
                    <label for="filterPurchaseDateTo" class="mb-1 block text-xs font-semibold uppercase tracking-wider text-gray-500">Date To</label>
                    <input type="date" id="filterPurchaseDateTo" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                </div>
            </div>

            <div class="border-b border-gray-200 bg-gray-50 px-5 py-4">
                <label for="purchaseSearch" class="mb-1 block text-xs font-semibold uppercase tracking-wider text-gray-500">Search</label>
                <input type="text" id="purchaseSearch" placeholder="Search purchase number, supplier invoice, supplier or branch" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100 sm:max-w-md">
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200" id="purchaseTable"
                    data-url="{{ route('purchase.all') }}"
                    data-add-url="{{ route('purchase.add') }}"
                    data-view-url="{{ route('purchase.view', ':id') }}"
                    data-edit-url="{{ route('purchase.edit', ':id') }}"
                    data-update-url="{{ route('purchase.update', ':id') }}"
                    data-delete-url="{{ route('purchase.delete', ':id') }}"
                    data-products-url="{{ route('purchase.products.search') }}"
                    data-batches-url="{{ route('purchase.products.batches', ':id') }}"
                    data-payment-index-url="{{ route('purchase.payments.index', ':purchase') }}"
                    data-payment-store-url="{{ route('purchase.payments.store', ':purchase') }}"
                    data-payment-show-url="{{ route('purchase.payments.show', [':purchase', ':payment']) }}"
                    data-payment-edit-url="{{ route('purchase.payments.edit', [':purchase', ':payment']) }}"
                    data-payment-update-url="{{ route('purchase.payments.update', [':purchase', ':payment']) }}"
                    data-payment-delete-url="{{ route('purchase.payments.destroy', [':purchase', ':payment']) }}"
                    data-payment-summary-url="{{ route('purchase.payments.summary', ':purchase') }}">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">#</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Purchase No.</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Supplier</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Supplier Invoice</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Branch</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Purchase Date</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Due Date</th>
                            <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">Total</th>
                            <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">Paid</th>
                            <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">Balance</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Status</th>
                            <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 bg-white"></tbody>
                </table>
            </div>
            <div class="border-t border-gray-200 px-5 py-4"></div>
        </div>

        {{-- ADD PURCHASE MODAL --}}
        <div id="purchaseAddModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-gray-900/50 p-4">
            <div class="max-h-[92vh] w-full max-w-7xl overflow-y-auto rounded-xl bg-white shadow-xl">
                <div class="flex items-center justify-between border-b border-gray-200 px-6 py-4">
                    <div>
                        <h2 class="text-lg font-bold text-gray-900">Add Purchase</h2>
                        <p class="mt-1 text-sm text-gray-500">Create a draft purchase with item lines. Totals are calculated by the server.</p>
                    </div>
                    <button type="button" id="closePurchaseAddModal" class="rounded-lg p-2 text-gray-400 hover:bg-gray-100 hover:text-gray-700"><i class="fa-solid fa-xmark text-lg"></i></button>
                </div>
                <form id="purchaseAddForm" action="{{ route('purchase.add') }}" method="POST">
                    @csrf
                    <div class="space-y-6 px-6 py-6">
                        <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">
                            <div>
                                <label for="add_branch_id" class="mb-2 block text-sm font-medium text-gray-700">Branch <span class="text-red-500">*</span></label>
                                <select name="branch_id" id="add_branch_id" class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                                    <option value="">Select branch</option>
                                    @foreach ($branches as $branch)
                                        <option value="{{ $branch->id }}" @selected((string) $defaultBranchId === (string) $branch->id)>{{ $branch->name }}</option>
                                    @endforeach
                                </select>
                                <span class="branch_id_error text-sm text-red-500"></span>
                            </div>
                            <div>
                                <label for="add_supplier_id" class="mb-2 block text-sm font-medium text-gray-700">Supplier <span class="text-red-500">*</span></label>
                                <select name="supplier_id" id="add_supplier_id" class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                                    <option value="">Select supplier</option>
                                    @foreach ($suppliers as $supplier)
                                        <option value="{{ $supplier->id }}">{{ $supplier->name }}</option>
                                    @endforeach
                                </select>
                                <span class="supplier_id_error text-sm text-red-500"></span>
                            </div>
                            <div>
                                <label for="add_supplier_invoice_number" class="mb-2 block text-sm font-medium text-gray-700">Supplier Invoice Number</label>
                                <input type="text" name="supplier_invoice_number" id="add_supplier_invoice_number" maxlength="80" class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                                <span class="supplier_invoice_number_error text-sm text-red-500"></span>
                            </div>
                            <div>
                                <label for="add_purchase_date" class="mb-2 block text-sm font-medium text-gray-700">Purchase Date <span class="text-red-500">*</span></label>
                                <input type="date" name="purchase_date" id="add_purchase_date" value="{{ now()->toDateString() }}" class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                                <span class="purchase_date_error text-sm text-red-500"></span>
                            </div>
                            <div>
                                <label for="add_due_date" class="mb-2 block text-sm font-medium text-gray-700">Due Date</label>
                                <input type="date" name="due_date" id="add_due_date" class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                                <span class="due_date_error text-sm text-red-500"></span>
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Status</label>
                                <input type="text" value="Draft" readonly class="w-full rounded-lg border border-gray-200 bg-gray-50 px-4 py-2.5 text-sm text-gray-700">
                            </div>
                        </div>

                        <div class="rounded-xl border border-gray-200">
                            <div class="flex flex-col gap-3 border-b border-gray-200 bg-gray-50 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
                                <div>
                                    <h3 class="text-sm font-semibold text-gray-900">Purchase Items</h3>
                                    <p class="text-xs text-gray-500">Select product, optional batch, quantity and costs. Received quantity starts at 0.</p>
                                </div>
                                <button type="button" id="addPurchaseItemRow" class="inline-flex items-center justify-center rounded-lg bg-blue-600 px-3 py-2 text-sm font-semibold text-white hover:bg-blue-700">Add Item</button>
                            </div>
                            <div class="overflow-x-auto">
                                <table class="min-w-full divide-y divide-gray-200 text-sm">
                                    <thead class="bg-white">
                                        <tr>
                                            <th class="px-3 py-2 text-left text-xs font-semibold uppercase text-gray-500">#</th>
                                            <th class="px-3 py-2 text-left text-xs font-semibold uppercase text-gray-500">Product</th>
                                            <th class="px-3 py-2 text-left text-xs font-semibold uppercase text-gray-500">Batch</th>
                                            <th class="px-3 py-2 text-left text-xs font-semibold uppercase text-gray-500">Qty</th>
                                            <th class="px-3 py-2 text-left text-xs font-semibold uppercase text-gray-500">Unit Cost</th>
                                            <th class="px-3 py-2 text-left text-xs font-semibold uppercase text-gray-500">Gross</th>
                                            <th class="px-3 py-2 text-left text-xs font-semibold uppercase text-gray-500">Discount</th>
                                            <th class="px-3 py-2 text-left text-xs font-semibold uppercase text-gray-500">Tax</th>
                                            <th class="px-3 py-2 text-left text-xs font-semibold uppercase text-gray-500">Line Total</th>
                                            <th class="px-3 py-2 text-right text-xs font-semibold uppercase text-gray-500">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody id="addPurchaseItemsBody" class="divide-y divide-gray-100 bg-white"></tbody>
                                </table>
                            </div>
                            <div class="border-t border-gray-200 px-4 py-2 text-sm text-red-500"><span class="items_error"></span></div>
                        </div>

                        <div class="grid grid-cols-1 gap-5 lg:grid-cols-3">
                            <div class="lg:col-span-2">
                                <label for="add_notes" class="mb-2 block text-sm font-medium text-gray-700">Notes</label>
                                <textarea name="notes" id="add_notes" rows="4" class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100"></textarea>
                                <span class="notes_error text-sm text-red-500"></span>
                            </div>
                            <div class="rounded-xl border border-gray-200 bg-gray-50 p-4">
                                <h4 class="text-sm font-semibold text-gray-900">Financial Summary</h4>
                                <div class="mt-3 space-y-2 text-sm">
                                    <div class="flex justify-between"><span class="text-gray-600">Subtotal (gross)</span><span id="add_subtotal_preview" class="font-medium text-gray-900">$0.00</span></div>
                                    <div class="flex justify-between"><span class="text-gray-600">Item Discounts</span><span id="add_discount_preview" class="font-medium text-gray-900">$0.00</span></div>
                                    <div class="flex justify-between"><span class="text-gray-600">Item Tax</span><span id="add_tax_preview" class="font-medium text-gray-900">$0.00</span></div>
                                    <div class="flex justify-between border-t border-gray-200 pt-2"><span class="font-semibold text-gray-900">Total</span><span id="add_total_preview" class="font-semibold text-gray-900">$0.00</span></div>
                                    <div class="flex justify-between">
                                        <span class="text-gray-600">Paid (from payment records)</span>
                                        <span id="add_paid_amount_display" class="font-medium text-gray-900">$0.00</span>
                                    </div>
                                    <div class="flex justify-between"><span class="text-gray-600">Balance</span><span id="add_balance_preview" class="font-medium text-gray-900">$0.00</span></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="flex justify-end gap-3 border-t border-gray-200 bg-gray-50 px-6 py-4">
                        <button type="button" id="cancelPurchaseAddModal" class="rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-100">Cancel</button>
                        <button type="submit" id="savePurchaseBtn" class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">Save Purchase</button>
                    </div>
                </form>
            </div>
        </div>
        <div id="purchaseViewModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-gray-900/50 p-4">
            <div class="max-h-[92vh] w-full max-w-7xl overflow-y-auto rounded-xl bg-white shadow-xl">
                <div class="flex items-center justify-between border-b border-gray-200 px-6 py-4">
                    <div>
                        <h2 class="text-lg font-bold text-gray-900">Purchase Details</h2>
                        <p class="mt-1 text-sm text-gray-500">Purchase details, item lines and payment history.</p>
                    </div>
                    <button type="button" id="closePurchaseViewModal" class="rounded-lg p-2 text-gray-400 hover:bg-gray-100 hover:text-gray-700"><i class="fa-solid fa-xmark text-lg"></i></button>
                </div>
                <div class="space-y-6 px-6 py-6">
                    <dl class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-3">
                        <div><dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Purchase Number</dt><dd id="view_purchase_number" class="mt-1 font-medium text-gray-900"></dd></div>
                        <div><dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Supplier Invoice</dt><dd id="view_supplier_invoice_number" class="mt-1 text-gray-800"></dd></div>
                        <div><dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Status</dt><dd id="view_status" class="mt-1"></dd></div>
                        <div><dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Supplier</dt><dd id="view_supplier_name" class="mt-1 text-gray-800"></dd></div>
                        <div><dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Branch</dt><dd id="view_branch_name" class="mt-1 text-gray-800"></dd></div>
                        <div><dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Created By</dt><dd id="view_user_name" class="mt-1 text-gray-800"></dd></div>
                        <div><dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Purchase Date</dt><dd id="view_purchase_date" class="mt-1 text-gray-800"></dd></div>
                        <div><dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Due Date</dt><dd id="view_due_date" class="mt-1 text-gray-800"></dd></div>
                        <div><dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Received At</dt><dd id="view_received_at" class="mt-1 text-gray-800"></dd></div>
                    </dl>

                    <div class="overflow-x-auto rounded-xl border border-gray-200">
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-3 py-2 text-left text-xs font-semibold uppercase text-gray-500">#</th>
                                    <th class="px-3 py-2 text-left text-xs font-semibold uppercase text-gray-500">Product</th>
                                    <th class="px-3 py-2 text-left text-xs font-semibold uppercase text-gray-500">Batch</th>
                                    <th class="px-3 py-2 text-right text-xs font-semibold uppercase text-gray-500">Qty</th>
                                    <th class="px-3 py-2 text-right text-xs font-semibold uppercase text-gray-500">Received</th>
                                    <th class="px-3 py-2 text-right text-xs font-semibold uppercase text-gray-500">Unit Cost</th>
                                    <th class="px-3 py-2 text-right text-xs font-semibold uppercase text-gray-500">Gross</th>
                                    <th class="px-3 py-2 text-right text-xs font-semibold uppercase text-gray-500">Discount</th>
                                    <th class="px-3 py-2 text-right text-xs font-semibold uppercase text-gray-500">Tax</th>
                                    <th class="px-3 py-2 text-right text-xs font-semibold uppercase text-gray-500">Line Total</th>
                                </tr>
                            </thead>
                            <tbody id="viewPurchaseItemsBody" class="divide-y divide-gray-100 bg-white"></tbody>
                        </table>
                    </div>

                    <div class="grid grid-cols-1 gap-5 lg:grid-cols-3">
                        <div class="lg:col-span-2">
                            <dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Notes</dt>
                            <dd id="view_notes" class="mt-1 whitespace-pre-line text-sm text-gray-800"></dd>
                        </div>
                        <div class="rounded-xl border border-gray-200 bg-gray-50 p-4 text-sm">
                            <div class="flex justify-between"><span class="text-gray-600">Subtotal</span><span id="view_subtotal" class="font-medium"></span></div>
                            <div class="mt-2 flex justify-between"><span class="text-gray-600">Discount</span><span id="view_discount_amount" class="font-medium"></span></div>
                            <div class="mt-2 flex justify-between"><span class="text-gray-600">Tax</span><span id="view_tax_amount" class="font-medium"></span></div>
                            <div class="mt-2 flex justify-between border-t border-gray-200 pt-2"><span class="font-semibold text-gray-900">Total</span><span id="view_total_amount" class="font-semibold text-gray-900"></span></div>
                            <div class="mt-2 flex justify-between"><span class="text-gray-600">Paid</span><span id="view_paid_amount" class="font-medium"></span></div>
                            <div class="mt-2 flex justify-between"><span class="text-gray-600">Balance</span><span id="view_balance_amount" class="font-medium"></span></div>
                        </div>
                    </div>

                    <div class="rounded-xl border border-gray-200" id="purchasePaymentSection">
                        <div class="flex flex-col gap-3 border-b border-gray-200 bg-gray-50 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <h3 class="text-sm font-semibold text-gray-900">Payment History</h3>
                                <p class="text-xs text-gray-500">Payments recorded against this purchase. Paid and balance totals are calculated from payment records.</p>
                            </div>
                            <button type="button" id="openPurchasePaymentAddModal" class="hidden inline-flex items-center justify-center rounded-lg bg-blue-600 px-3 py-2 text-sm font-semibold text-white hover:bg-blue-700">Add Payment</button>
                        </div>
                        <div class="grid grid-cols-1 gap-3 border-b border-gray-200 px-4 py-3 sm:grid-cols-3">
                            <div>
                                <label class="mb-1 block text-xs font-semibold uppercase tracking-wider text-gray-500">Payment Method</label>
                                <select id="filterPaymentMethod" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                                    <option value="">All Methods</option>
                                    @foreach (\App\Services\PurchasePaymentService::PAYMENT_METHODS as $value => $label)
                                        <option value="{{ $value }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-semibold uppercase tracking-wider text-gray-500">Date From</label>
                                <input type="date" id="filterPaymentDateFrom" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-semibold uppercase tracking-wider text-gray-500">Date To</label>
                                <input type="date" id="filterPaymentDateTo" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                            </div>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200 text-sm" id="purchasePaymentTable" style="width:100%">
                                <thead class="bg-white">
                                    <tr>
                                        <th class="px-3 py-2 text-left text-xs font-semibold uppercase text-gray-500">#</th>
                                        <th class="px-3 py-2 text-left text-xs font-semibold uppercase text-gray-500">Payment Date</th>
                                        <th class="px-3 py-2 text-left text-xs font-semibold uppercase text-gray-500">Method</th>
                                        <th class="px-3 py-2 text-left text-xs font-semibold uppercase text-gray-500">Reference</th>
                                        <th class="px-3 py-2 text-right text-xs font-semibold uppercase text-gray-500">Amount</th>
                                        <th class="px-3 py-2 text-left text-xs font-semibold uppercase text-gray-500">Recorded By</th>
                                        <th class="px-3 py-2 text-left text-xs font-semibold uppercase text-gray-500">Notes</th>
                                        <th class="px-3 py-2 text-right text-xs font-semibold uppercase text-gray-500">Action</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 bg-white"></tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="flex justify-end border-t border-gray-200 bg-gray-50 px-6 py-4">
                    <button type="button" id="closePurchaseViewFooter" class="rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-100">Close</button>
                </div>
            </div>
        </div>

        {{-- ADD PURCHASE PAYMENT MODAL --}}
        <div id="purchasePaymentAddModal" class="fixed inset-0 z-[60] hidden items-center justify-center bg-gray-900/50 p-4">
            <div class="max-h-[92vh] w-full max-w-xl overflow-y-auto rounded-xl bg-white shadow-xl">
                <div class="flex items-center justify-between border-b border-gray-200 px-6 py-4">
                    <div>
                        <h2 class="text-lg font-bold text-gray-900">Add Payment</h2>
                        <p class="mt-1 text-sm text-gray-500">Record a supplier payment for the selected purchase.</p>
                    </div>
                    <button type="button" id="closePurchasePaymentAddModal" class="rounded-lg p-2 text-gray-400 hover:bg-gray-100 hover:text-gray-700"><i class="fa-solid fa-xmark text-lg"></i></button>
                </div>
                <form id="purchasePaymentAddForm">
                    @csrf
                    <div class="space-y-5 px-6 py-6">
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label class="mb-1 block text-xs font-semibold uppercase tracking-wider text-gray-500">Purchase Number</label>
                                <input type="text" id="payment_add_purchase_number" readonly class="w-full rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-sm text-gray-700">
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-semibold uppercase tracking-wider text-gray-500">Outstanding Balance</label>
                                <input type="text" id="payment_add_outstanding_balance" readonly class="w-full rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-sm font-semibold text-gray-900">
                            </div>
                        </div>
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label for="payment_add_amount" class="mb-2 block text-sm font-medium text-gray-700">Amount <span class="text-red-500">*</span></label>
                                <input type="number" step="0.01" min="0.01" name="amount" id="payment_add_amount" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100" required>
                                <span class="amount_error text-sm text-red-500"></span>
                            </div>
                            <div>
                                <label for="payment_add_payment_method" class="mb-2 block text-sm font-medium text-gray-700">Payment Method <span class="text-red-500">*</span></label>
                                <select name="payment_method" id="payment_add_payment_method" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100" required>
                                    <option value="">Select method</option>
                                    @foreach (\App\Services\PurchasePaymentService::PAYMENT_METHODS as $value => $label)
                                        <option value="{{ $value }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                                <span class="payment_method_error text-sm text-red-500"></span>
                            </div>
                            <div>
                                <label for="payment_add_paid_at" class="mb-2 block text-sm font-medium text-gray-700">Paid At <span class="text-red-500">*</span></label>
                                <input type="datetime-local" name="paid_at" id="payment_add_paid_at" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100" required>
                                <span class="paid_at_error text-sm text-red-500"></span>
                            </div>
                            <div>
                                <label for="payment_add_reference_number" class="mb-2 block text-sm font-medium text-gray-700">Reference Number</label>
                                <input type="text" name="reference_number" id="payment_add_reference_number" maxlength="100" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                                <span class="reference_number_error text-sm text-red-500"></span>
                            </div>
                        </div>
                        <div>
                            <label for="payment_add_notes" class="mb-2 block text-sm font-medium text-gray-700">Notes</label>
                            <textarea name="notes" id="payment_add_notes" rows="3" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100"></textarea>
                            <span class="notes_error text-sm text-red-500"></span>
                        </div>
                    </div>
                    <div class="flex justify-end gap-3 border-t border-gray-200 bg-gray-50 px-6 py-4">
                        <button type="button" id="cancelPurchasePaymentAddModal" class="rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-100">Cancel</button>
                        <button type="submit" id="savePurchasePaymentBtn" class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">Save Payment</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- VIEW PURCHASE PAYMENT MODAL --}}
        <div id="purchasePaymentViewModal" class="fixed inset-0 z-[60] hidden items-center justify-center bg-gray-900/50 p-4">
            <div class="max-h-[92vh] w-full max-w-xl overflow-y-auto rounded-xl bg-white shadow-xl">
                <div class="flex items-center justify-between border-b border-gray-200 px-6 py-4">
                    <div>
                        <h2 class="text-lg font-bold text-gray-900">Payment Details</h2>
                        <p class="mt-1 text-sm text-gray-500">Recorded payment for this purchase.</p>
                    </div>
                    <button type="button" id="closePurchasePaymentViewModal" class="rounded-lg p-2 text-gray-400 hover:bg-gray-100 hover:text-gray-700"><i class="fa-solid fa-xmark text-lg"></i></button>
                </div>
                <dl class="grid grid-cols-1 gap-4 px-6 py-6 text-sm sm:grid-cols-2">
                    <div><dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Purchase Number</dt><dd id="view_payment_purchase_number" class="mt-1 font-medium text-gray-900"></dd></div>
                    <div><dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Supplier</dt><dd id="view_payment_supplier" class="mt-1 text-gray-800"></dd></div>
                    <div><dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Branch</dt><dd id="view_payment_branch" class="mt-1 text-gray-800"></dd></div>
                    <div><dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Amount</dt><dd id="view_payment_amount" class="mt-1 font-semibold text-gray-900"></dd></div>
                    <div><dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Payment Method</dt><dd id="view_payment_method" class="mt-1 text-gray-800"></dd></div>
                    <div><dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Reference Number</dt><dd id="view_payment_reference" class="mt-1 text-gray-800"></dd></div>
                    <div><dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Paid At</dt><dd id="view_payment_paid_at" class="mt-1 text-gray-800"></dd></div>
                    <div><dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Recorded By</dt><dd id="view_payment_recorded_by" class="mt-1 text-gray-800"></dd></div>
                    <div><dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Created At</dt><dd id="view_payment_created_at" class="mt-1 text-gray-800"></dd></div>
                    <div><dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Updated At</dt><dd id="view_payment_updated_at" class="mt-1 text-gray-800"></dd></div>
                    <div class="sm:col-span-2"><dt class="text-xs font-semibold uppercase tracking-wider text-gray-500">Notes</dt><dd id="view_payment_notes" class="mt-1 whitespace-pre-line text-gray-800"></dd></div>
                </dl>
                <div class="flex justify-end border-t border-gray-200 bg-gray-50 px-6 py-4">
                    <button type="button" id="closePurchasePaymentViewFooter" class="rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-100">Close</button>
                </div>
            </div>
        </div>

        {{-- EDIT PURCHASE PAYMENT MODAL --}}
        <div id="purchasePaymentEditModal" class="fixed inset-0 z-[60] hidden items-center justify-center bg-gray-900/50 p-4">
            <div class="max-h-[92vh] w-full max-w-xl overflow-y-auto rounded-xl bg-white shadow-xl">
                <div class="flex items-center justify-between border-b border-gray-200 px-6 py-4">
                    <div>
                        <h2 class="text-lg font-bold text-gray-900">Edit Payment</h2>
                        <p class="mt-1 text-sm text-gray-500">Update a payment for the selected purchase.</p>
                    </div>
                    <button type="button" id="closePurchasePaymentEditModal" class="rounded-lg p-2 text-gray-400 hover:bg-gray-100 hover:text-gray-700"><i class="fa-solid fa-xmark text-lg"></i></button>
                </div>
                <form id="purchasePaymentEditForm">
                    @csrf
                    @method('PUT')
                    <div class="space-y-5 px-6 py-6">
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label class="mb-1 block text-xs font-semibold uppercase tracking-wider text-gray-500">Purchase Number</label>
                                <input type="text" id="payment_edit_purchase_number" readonly class="w-full rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-sm text-gray-700">
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-semibold uppercase tracking-wider text-gray-500">Available Balance (excluding this payment)</label>
                                <input type="text" id="payment_edit_available_balance" readonly class="w-full rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-sm font-semibold text-gray-900">
                            </div>
                        </div>
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label for="payment_edit_amount" class="mb-2 block text-sm font-medium text-gray-700">Amount <span class="text-red-500">*</span></label>
                                <input type="number" step="0.01" min="0.01" name="amount" id="payment_edit_amount" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100" required>
                                <span class="amount_error text-sm text-red-500"></span>
                            </div>
                            <div>
                                <label for="payment_edit_payment_method" class="mb-2 block text-sm font-medium text-gray-700">Payment Method <span class="text-red-500">*</span></label>
                                <select name="payment_method" id="payment_edit_payment_method" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100" required>
                                    <option value="">Select method</option>
                                    @foreach (\App\Services\PurchasePaymentService::PAYMENT_METHODS as $value => $label)
                                        <option value="{{ $value }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                                <span class="payment_method_error text-sm text-red-500"></span>
                            </div>
                            <div>
                                <label for="payment_edit_paid_at" class="mb-2 block text-sm font-medium text-gray-700">Paid At <span class="text-red-500">*</span></label>
                                <input type="datetime-local" name="paid_at" id="payment_edit_paid_at" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100" required>
                                <span class="paid_at_error text-sm text-red-500"></span>
                            </div>
                            <div>
                                <label for="payment_edit_reference_number" class="mb-2 block text-sm font-medium text-gray-700">Reference Number</label>
                                <input type="text" name="reference_number" id="payment_edit_reference_number" maxlength="100" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                                <span class="reference_number_error text-sm text-red-500"></span>
                            </div>
                        </div>
                        <div>
                            <label for="payment_edit_notes" class="mb-2 block text-sm font-medium text-gray-700">Notes</label>
                            <textarea name="notes" id="payment_edit_notes" rows="3" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100"></textarea>
                            <span class="notes_error text-sm text-red-500"></span>
                        </div>
                    </div>
                    <div class="flex justify-end gap-3 border-t border-gray-200 bg-gray-50 px-6 py-4">
                        <button type="button" id="cancelPurchasePaymentEditModal" class="rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-100">Cancel</button>
                        <button type="submit" id="updatePurchasePaymentBtn" class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">Update Payment</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- EDIT PURCHASE MODAL --}}
        <div id="purchaseEditModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-gray-900/50 p-4">
            <div class="max-h-[92vh] w-full max-w-7xl overflow-y-auto rounded-xl bg-white shadow-xl">
                <div class="flex items-center justify-between border-b border-gray-200 px-6 py-4">
                    <div>
                        <h2 class="text-lg font-bold text-gray-900">Edit Purchase</h2>
                        <p class="mt-1 text-sm text-gray-500">Only draft, unreceived purchases can be edited. Received/protected items are locked.</p>
                    </div>
                    <button type="button" id="closePurchaseEditModal" class="rounded-lg p-2 text-gray-400 hover:bg-gray-100 hover:text-gray-700"><i class="fa-solid fa-xmark text-lg"></i></button>
                </div>
                <form id="purchaseEditForm" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="space-y-6 px-6 py-6">
                        <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Purchase Number</label>
                                <input type="text" id="edit_purchase_number" readonly class="w-full rounded-lg border border-gray-200 bg-gray-50 px-4 py-2.5 text-sm text-gray-700">
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Status</label>
                                <input type="text" id="edit_status" readonly class="w-full rounded-lg border border-gray-200 bg-gray-50 px-4 py-2.5 text-sm text-gray-700">
                            </div>
                            <div>
                                <label for="edit_branch_id" class="mb-2 block text-sm font-medium text-gray-700">Branch <span class="text-red-500">*</span></label>
                                <select name="branch_id" id="edit_branch_id" class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                                    <option value="">Select branch</option>
                                    @foreach ($branches as $branch)
                                        <option value="{{ $branch->id }}">{{ $branch->name }}</option>
                                    @endforeach
                                </select>
                                <span class="branch_id_error text-sm text-red-500"></span>
                            </div>
                            <div>
                                <label for="edit_supplier_id" class="mb-2 block text-sm font-medium text-gray-700">Supplier <span class="text-red-500">*</span></label>
                                <select name="supplier_id" id="edit_supplier_id" class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                                    <option value="">Select supplier</option>
                                    @foreach ($suppliers as $supplier)
                                        <option value="{{ $supplier->id }}">{{ $supplier->name }}</option>
                                    @endforeach
                                </select>
                                <span class="supplier_id_error text-sm text-red-500"></span>
                            </div>
                            <div>
                                <label for="edit_supplier_invoice_number" class="mb-2 block text-sm font-medium text-gray-700">Supplier Invoice Number</label>
                                <input type="text" name="supplier_invoice_number" id="edit_supplier_invoice_number" maxlength="80" class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                                <span class="supplier_invoice_number_error text-sm text-red-500"></span>
                            </div>
                            <div>
                                <label for="edit_purchase_date" class="mb-2 block text-sm font-medium text-gray-700">Purchase Date <span class="text-red-500">*</span></label>
                                <input type="date" name="purchase_date" id="edit_purchase_date" class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                                <span class="purchase_date_error text-sm text-red-500"></span>
                            </div>
                            <div>
                                <label for="edit_due_date" class="mb-2 block text-sm font-medium text-gray-700">Due Date</label>
                                <input type="date" name="due_date" id="edit_due_date" class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                                <span class="due_date_error text-sm text-red-500"></span>
                            </div>
                            <div>
                                <label class="mb-2 block text-sm font-medium text-gray-700">Paid (existing)</label>
                                <div id="edit_paid_balance" class="rounded-lg border border-gray-200 bg-gray-50 px-4 py-2.5 text-sm text-gray-700">Paid: $0.00 — Balance: $0.00</div>
                            </div>
                        </div>

                        <div class="rounded-xl border border-gray-200">
                            <div class="flex flex-col gap-3 border-b border-gray-200 bg-gray-50 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
                                <div>
                                    <h3 class="text-sm font-semibold text-gray-900">Purchase Items</h3>
                                    <p class="text-xs text-gray-500">Items with received quantity cannot be removed or reduced below received.</p>
                                </div>
                                <button type="button" id="addEditPurchaseItemRow" class="inline-flex items-center justify-center rounded-lg bg-blue-600 px-3 py-2 text-sm font-semibold text-white hover:bg-blue-700">Add Item</button>
                            </div>
                            <div class="overflow-x-auto">
                                <table class="min-w-full divide-y divide-gray-200 text-sm">
                                    <thead class="bg-white">
                                        <tr>
                                            <th class="px-3 py-2 text-left text-xs font-semibold uppercase text-gray-500">#</th>
                                            <th class="px-3 py-2 text-left text-xs font-semibold uppercase text-gray-500">Product</th>
                                            <th class="px-3 py-2 text-left text-xs font-semibold uppercase text-gray-500">Batch</th>
                                            <th class="px-3 py-2 text-left text-xs font-semibold uppercase text-gray-500">Qty</th>
                                            <th class="px-3 py-2 text-left text-xs font-semibold uppercase text-gray-500">Recv.</th>
                                            <th class="px-3 py-2 text-left text-xs font-semibold uppercase text-gray-500">Unit Cost</th>
                                            <th class="px-3 py-2 text-left text-xs font-semibold uppercase text-gray-500">Gross</th>
                                            <th class="px-3 py-2 text-left text-xs font-semibold uppercase text-gray-500">Discount</th>
                                            <th class="px-3 py-2 text-left text-xs font-semibold uppercase text-gray-500">Tax</th>
                                            <th class="px-3 py-2 text-left text-xs font-semibold uppercase text-gray-500">Line Total</th>
                                            <th class="px-3 py-2 text-right text-xs font-semibold uppercase text-gray-500">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody id="editPurchaseItemsBody" class="divide-y divide-gray-100 bg-white"></tbody>
                                </table>
                            </div>
                            <div class="border-t border-gray-200 px-4 py-2 text-sm text-red-500"><span class="items_error"></span></div>
                        </div>

                        <div class="grid grid-cols-1 gap-5 lg:grid-cols-3">
                            <div class="lg:col-span-2">
                                <label for="edit_notes" class="mb-2 block text-sm font-medium text-gray-700">Notes</label>
                                <textarea name="notes" id="edit_notes" rows="4" class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100"></textarea>
                                <span class="notes_error text-sm text-red-500"></span>
                            </div>
                            <div class="rounded-xl border border-gray-200 bg-gray-50 p-4">
                                <h4 class="text-sm font-semibold text-gray-900">Financial Summary</h4>
                                <div class="mt-3 space-y-2 text-sm">
                                    <div class="flex justify-between"><span class="text-gray-600">Subtotal (gross)</span><span id="edit_subtotal_preview" class="font-medium text-gray-900">$0.00</span></div>
                                    <div class="flex justify-between"><span class="text-gray-600">Item Discounts</span><span id="edit_discount_preview" class="font-medium text-gray-900">$0.00</span></div>
                                    <div class="flex justify-between"><span class="text-gray-600">Item Tax</span><span id="edit_tax_preview" class="font-medium text-gray-900">$0.00</span></div>
                                    <div class="flex justify-between border-t border-gray-200 pt-2"><span class="font-semibold text-gray-900">Total</span><span id="edit_total_preview" class="font-semibold text-gray-900">$0.00</span></div>
                                    <div class="flex justify-between">
                                        <span class="text-gray-600">Paid (from payment records)</span>
                                        <span id="edit_paid_amount_display" class="font-medium text-gray-900">$0.00</span>
                                    </div>
                                    <div class="flex justify-between"><span class="text-gray-600">Balance</span><span id="edit_balance_preview" class="font-medium text-gray-900">$0.00</span></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="flex justify-end gap-3 border-t border-gray-200 bg-gray-50 px-6 py-4">
                        <button type="button" id="cancelPurchaseEditModal" class="rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-100">Cancel</button>
                        <button type="submit" id="updatePurchaseBtn" class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">Update Purchase</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@section('script')
    @if (! empty($initialViewPurchaseId))
        <script>window.__initialPurchaseViewId = {{ (int) $initialViewPurchaseId }};</script>
    @endif
    @vite('resources/js/purchase.js')
@endsection
