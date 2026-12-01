<?php
namespace App\Repositories;

use App\Interfaces\BranchInterface;
use App\Models\Branch;
use Yajra\DataTables\Facades\DataTables;

class BranchRepository implements BranchInterface{

    public function getAllBranch($request)
{
    if ($request->ajax()) {

        $branches = Branch::select(
            'id',
            'name',
            'city',
            'is_active'
        )->orderBy('id', 'desc');

        return DataTables::of($branches)
            ->addIndexColumn()

            ->addColumn('action', function ($branch) {
                return '
                    <div class="flex justify-end gap-2">
                        <button type="button"
                            class="edit-branch rounded-lg bg-blue-50 px-3 py-1.5 text-sm font-medium text-blue-700 hover:bg-blue-100"
                            data-id="' . $branch->id . '">
                            Edit
                        </button>

                        <button type="button"
                            class="delete-branch rounded-lg bg-red-50 px-3 py-1.5 text-sm font-medium text-red-700 hover:bg-red-100"
                            data-id="' . $branch->id . '">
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

    return view('webapp.branch.app');
}

    public function addBranch($request){
        $branch = Branch::create([
        'name' => $request->name,
        'code' => $request->code,
        'phone' => $request->phone,
        'email' => $request->email,
        'address' => $request->address,
        'city' => $request->city,
        'is_active' => $request->is_active,
    ]);

    return response()->json([
        'status' => true,
        'message' => 'Branch created successfully!',
        'data' => $branch,
    ], 201);
    }

    public function updateBranch($branch,$request){
        $branch->update([
        'name' => $request->name,
        'code' => $request->code,
        'phone' => $request->phone,
        'email' => $request->email,
        'city' => $request->city,
        'is_active' => $request->is_active,
        'address' => $request->address,
    ]);

    return response()->json([
        'status' => true,
        'message' => 'Branch updated successfully!',
    ]);
    }

}
