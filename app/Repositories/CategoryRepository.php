<?php
namespace App\Repositories;
use App\Interfaces\CategoryInterface;
use App\Models\Category;
use Yajra\DataTables\Facades\DataTables;


class CategoryRepository implements CategoryInterface{
        public function categoryAll($request){

        if ($request->ajax()) {

        $categories = Category::select(
            'id',
            'name',
            'is_active'
        )->orderBy('id', 'desc');

        return DataTables::of($categories)
            ->addIndexColumn()

            ->addColumn('action', function ($category) {
                return '
                    <div class="flex justify-end gap-2">
                        <button type="button"
                            class="edit-category rounded-lg bg-blue-50 px-3 py-1.5 text-sm font-medium text-blue-700 hover:bg-blue-100"
                            data-id="' . $category->id . '">
                            Edit
                        </button>

                        <button type="button"
                            class="delete-category rounded-lg bg-red-50 px-3 py-1.5 text-sm font-medium text-red-700 hover:bg-red-100"
                            data-id="' . $category->id . '">
                            Delete
                        </button>
                    </div>
                ';
            })

            ->editColumn('is_active', function ($branch) {
                return $branch->is_active
                    ? '<span class="rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700">Active</span>'
                    : '<span class="rounded-full bg-red-100 px-3 py-1 text-xs font-semibold text-red-700">Inactive</span>';
            })

            ->rawColumns(['action', 'is_active'])
            ->make(true);
    }
            return view('webapp.category.app');
        }

        public function categoryAdd($request){
            $category = Category::create([
                'name' => $request->name,
                'description' => $request->description,
                'is_active' => $request->is_active
            ]);
            return response()->json([
                'category' => $category,
                'message' => "category created successfully."
            ],200);
        }

        public function categoryUpdate($request,$category){
                $category->update([
                    'name' => $request->name,
                    'description' => $request->description,
                    'is_active' => $request->is_active
                ]);

                return response()->json([
                'category' => $category->fresh(),
                'message' => "category updated successfully."
            ],200);
        }
}
