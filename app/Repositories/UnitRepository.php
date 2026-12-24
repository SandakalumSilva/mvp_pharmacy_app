<?php

namespace App\Repositories;

use App\Interfaces\UnitInterface;
use App\Models\Unit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Yajra\DataTables\Facades\DataTables;

class UnitRepository implements UnitInterface
{
    public function unitAll(Request $request): mixed
    {
        if ($request->ajax() || $request->expectsJson()) {
            $units = Unit::query()
                ->select(['id', 'name', 'short_name', 'is_active', 'created_at', 'updated_at'])
                ->orderByDesc('id');

            if ($request->filled('is_active')) {
                $units->where('is_active', $request->boolean('is_active'));
            }

            return DataTables::of($units)
                ->addIndexColumn()
                ->editColumn('is_active', function (Unit $unit) {
                    return $unit->is_active
                        ? '<span class="rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700">Active</span>'
                        : '<span class="rounded-full bg-red-100 px-3 py-1 text-xs font-semibold text-red-700">Inactive</span>';
                })
                ->editColumn('created_at', function (Unit $unit) {
                    return $unit->created_at?->format('d M Y');
                })
                ->addColumn('action', function (Unit $unit) {
                    $canUpdate = auth()->user()?->can('units.update');
                    $canDelete = auth()->user()?->can('units.delete');

                    $actions = '<button type="button"
                        class="view-unit rounded-lg bg-gray-100 px-3 py-1.5 text-sm font-medium text-gray-700 hover:bg-gray-200"
                        data-id="'.$unit->id.'">View</button>';

                    if ($canUpdate) {
                        $toggleLabel = $unit->is_active ? 'Deactivate' : 'Activate';
                        $toggleClass = $unit->is_active
                            ? 'bg-amber-50 text-amber-700 hover:bg-amber-100'
                            : 'bg-green-50 text-green-700 hover:bg-green-100';

                        $actions .= '<button type="button"
                            class="toggle-unit-status rounded-lg px-3 py-1.5 text-sm font-medium '.$toggleClass.'"
                            data-id="'.$unit->id.'"
                            data-is-active="'.($unit->is_active ? '1' : '0').'">'.$toggleLabel.'</button>';

                        $actions .= '<button type="button"
                            class="edit-unit rounded-lg bg-blue-50 px-3 py-1.5 text-sm font-medium text-blue-700 hover:bg-blue-100"
                            data-id="'.$unit->id.'">Edit</button>';
                    }

                    if ($canDelete) {
                        $actions .= '<button type="button"
                            class="delete-unit rounded-lg bg-red-50 px-3 py-1.5 text-sm font-medium text-red-700 hover:bg-red-100"
                            data-id="'.$unit->id.'">Delete</button>';
                    }

                    return '<div class="flex justify-end gap-2">'.$actions.'</div>';
                })
                ->rawColumns(['is_active', 'action'])
                ->make(true);
        }

        return view('webapp.unit.app');
    }

    public function findById(int $id): ?Unit
    {
        return Unit::find($id);
    }

    public function findByIdOrFail(int $id): Unit
    {
        return Unit::findOrFail($id);
    }

    /** @param array<string, mixed> $data */
    public function create(array $data): Unit
    {
        return Unit::create($data);
    }

    /** @param array<string, mixed> $data */
    public function update(Unit $unit, array $data): Unit
    {
        $unit->update($data);

        return $unit->fresh();
    }

    public function delete(Unit $unit): bool
    {
        return (bool) $unit->delete();
    }

    public function isUsedByProducts(Unit $unit): bool
    {
        if (Schema::hasTable('products')) {
            return DB::table('products')->where('unit_id', $unit->id)->exists();
        }

        return false;
    }
}
