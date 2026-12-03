@extends('layouts.app')

@section('content')
    <div class="space-y-6">

        {{-- Page Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Category</h1>
                <p class="mt-1 text-sm text-gray-500">
                    Manage your pharmacy Product category.
                </p>
            </div>

            <button type="button" id="openCategoryModal"
                class="inline-flex items-center justify-center gap-2 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-blue-700 transition">
                Add Category </button>
        </div>

        {{-- Category Table --}}
        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">

            {{-- Table Header --}}
            <div
                class="flex flex-col gap-3 border-b border-gray-200 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-base font-semibold text-gray-900">
                        All Medicine & Products Category
                    </h2>
                    <p class="mt-1 text-sm text-gray-500">
                        Overview of all registered pharmacy products & medicine category.
                    </p>
                </div>


            </div>

            {{-- Responsive Table --}}
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200" id="categoryTable" data-url="{{ route('category.all') }}">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                #
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                Category Name
                            </th>
                            <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">
                                Status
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


<div id="categoryModal"
    class="fixed inset-0 z-50 hidden items-center justify-center bg-gray-900/50 p-4">

    <div class="w-full max-w-lg overflow-hidden rounded-xl bg-white shadow-xl">

        {{-- Modal Header --}}
        <div class="flex items-center justify-between border-b border-gray-200 px-6 py-4">
            <div>
                <h2 class="text-lg font-bold text-gray-900">Add New Category</h2>
                <p class="mt-1 text-sm text-gray-500">
                    Enter the category information below.
                </p>
            </div>

            <button type="button" id="closeCategoryModal"
                class="rounded-lg p-2 text-gray-400 hover:bg-gray-100 hover:text-gray-700">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>

        {{-- Modal Form --}}
        <form action="{{ route('category.add') }}"
            data-add-url="#"
            method="POST"
            id="categoryForm">

            @csrf

            <div class="space-y-5 px-6 py-6">

                {{-- Category Name --}}
                <div>
                    <label for="category_name"
                        class="mb-2 block text-sm font-medium text-gray-700">
                        Category Name <span class="text-red-500">*</span>
                    </label>

                    <input type="text"
                        name="name"
                        id="category_name"
                        placeholder="Example: Pain Relief & Analgesics"
                        maxlength="150"
                        class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">

                    <span class="name_error text-sm text-red-500"></span>
                </div>

                {{-- Description --}}
                <div>
                    <label for="category_description"
                        class="mb-2 block text-sm font-medium text-gray-700">
                        Description
                    </label>

                    <textarea name="description"
                        id="category_description"
                        rows="3"
                        placeholder="Enter category description"
                        class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100"></textarea>

                    <span class="description_error text-sm text-red-500"></span>
                </div>

                {{-- Status --}}
                <div>
                    <label class="mb-2 block text-sm font-medium text-gray-700">
                        Category Status
                    </label>

                    <label class="flex cursor-pointer items-center gap-3">
                        <input type="hidden" name="is_active" value="0">

                        <input type="checkbox"
                            name="is_active"
                            value="1"
                            checked
                            class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500">

                        <span class="text-sm text-gray-700">Active Category</span>
                    </label>

                    <span class="is_active_error text-sm text-red-500"></span>
                </div>

            </div>

            {{-- Modal Footer --}}
            <div class="flex justify-end gap-3 border-t border-gray-200 bg-gray-50 px-6 py-4">

                <button type="button" id="cancelCategoryModal"
                    class="rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-100">
                    Cancel
                </button>

                <button type="submit" id="saveCategoryBtn"
                    class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">
                    Save Category
                </button>

            </div>

        </form>
    </div>
</div>


    </div>
@endsection

@section('script')
    @vite('resources/js/category.js')
@endsection
