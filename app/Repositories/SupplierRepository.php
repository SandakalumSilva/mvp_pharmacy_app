<?php

namespace App\Repositories;

use App\Interfaces\SupplierInterface;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Yajra\DataTables\Facades\DataTables;

class SupplierRepository implements SupplierInterface
{
    private const SEARCHABLE_COLUMNS = ['name', 'contact_person', 'phone', 'email', 'city'];

    public function supplierAll(Request $request): mixed
    {
        if ($request->ajax() || $request->expectsJson()) {
            $suppliers = Supplier::query()
                ->select([
                    'id',
                    'name',
                    'contact_person',
                    'phone',
                    'email',
                    'city',
                    'is_active',
                    'created_at',
                    'updated_at',
                ])
                ->orderByDesc('id');

            if ($request->filled('is_active')) {
                $suppliers->where('is_active', $request->boolean('is_active'));
            }

            if ($request->filled('city')) {
                $suppliers->where('city', $request->string('city')->toString());
            }

            return DataTables::of($suppliers)
                ->addIndexColumn()
                ->editColumn('is_active', function (Supplier $supplier) {
                    return $supplier->is_active
                        ? '<span class="rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700">Active</span>'
                        : '<span class="rounded-full bg-red-100 px-3 py-1 text-xs font-semibold text-red-700">Inactive</span>';
                })
                ->addColumn('action', function (Supplier $supplier) {
                    $canUpdate = auth()->user()?->can('suppliers.update');
                    $canDelete = auth()->user()?->can('suppliers.delete');

                    $actions = '<button type="button"
                        class="view-supplier rounded-lg bg-gray-100 px-3 py-1.5 text-sm font-medium text-gray-700 hover:bg-gray-200"
                        data-id="'.$supplier->id.'">View</button>';

                    if ($canUpdate) {
                        $toggleLabel = $supplier->is_active ? 'Deactivate' : 'Activate';
                        $toggleClass = $supplier->is_active
                            ? 'bg-amber-50 text-amber-700 hover:bg-amber-100'
                            : 'bg-green-50 text-green-700 hover:bg-green-100';

                        $actions .= '<button type="button"
                            class="toggle-supplier-status rounded-lg px-3 py-1.5 text-sm font-medium '.$toggleClass.'"
                            data-id="'.$supplier->id.'"
                            data-is-active="'.($supplier->is_active ? '1' : '0').'">'.$toggleLabel.'</button>';

                        $actions .= '<button type="button"
                            class="edit-supplier rounded-lg bg-blue-50 px-3 py-1.5 text-sm font-medium text-blue-700 hover:bg-blue-100"
                            data-id="'.$supplier->id.'">Edit</button>';
                    }

                    if ($canDelete) {
                        $actions .= '<button type="button"
                            class="delete-supplier rounded-lg bg-red-50 px-3 py-1.5 text-sm font-medium text-red-700 hover:bg-red-100"
                            data-id="'.$supplier->id.'">Delete</button>';
                    }

                    return '<div class="flex justify-end gap-2">'.$actions.'</div>';
                })
                ->filter(function ($query, bool $scoutSearched, callable $resolveColumn) use ($request) {
                    if (! $request->filled('search.value')) {
                        return;
                    }

                    $keyword = $request->string('search.value')->toString();
                    $query->where(function ($conditions) use ($keyword) {
                        foreach (self::SEARCHABLE_COLUMNS as $column) {
                            $conditions->orWhere($column, 'like', '%'.$keyword.'%');
                        }
                    });
                })
                ->rawColumns(['is_active', 'action'])
                ->make(true);
        }

        return view('webapp.supplier.app', [
            'cities' => $this->getCities(),
        ]);
    }

    /** @return Collection<int, string> */
    public function getCities(): Collection
    {
        return Supplier::query()
            ->select('city')
            ->whereNotNull('city')
            ->where('city', '!=', '')
            ->distinct()
            ->orderBy('city')
            ->pluck('city');
    }

    public function findById(int $id): ?Supplier
    {
        return Supplier::find($id);
    }

    public function findByIdOrFail(int $id): Supplier
    {
        return Supplier::findOrFail($id);
    }

    /** @param array<string, mixed> $data */
    public function create(array $data): Supplier
    {
        return Supplier::create($data);
    }

    /** @param array<string, mixed> $data */
    public function update(Supplier $supplier, array $data): Supplier
    {
        $supplier->update($data);

        return $supplier->fresh();
    }

    public function delete(Supplier $supplier): bool
    {
        return (bool) $supplier->delete();
    }

    public function hasPurchaseReferences(Supplier $supplier): bool
    {
        if (Schema::hasTable('purchases')) {
            return DB::table('purchases')->where('supplier_id', $supplier->id)->exists();
        }

        return false;
    }
}
