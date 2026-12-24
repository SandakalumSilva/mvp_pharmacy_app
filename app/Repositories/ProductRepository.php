<?php

namespace App\Repositories;

use App\Interfaces\ProductInterface;
use App\Models\Category;
use App\Models\Product;
use App\Models\Unit;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Yajra\DataTables\Facades\DataTables;

class ProductRepository implements ProductInterface
{
    public function productAll(Request $request): mixed
    {
        if ($request->ajax() || $request->expectsJson()) {
            $products = Product::query()
                ->with(['category:id,name', 'unit:id,name'])
                ->select([
                    'id',
                    'category_id',
                    'unit_id',
                    'name',
                    'generic_name',
                    'brand_name',
                    'sku',
                    'barcode',
                    'prescription_required',
                    'reorder_level',
                    'is_active',
                    'created_at',
                    'updated_at',
                ])
                ->orderByDesc('id');

            if ($request->filled('category_id')) {
                $products->where('category_id', $request->integer('category_id'));
            }

            if ($request->filled('unit_id')) {
                $products->where('unit_id', $request->integer('unit_id'));
            }

            if ($request->filled('barcode')) {
                $products->where('barcode', 'like', '%'.$request->string('barcode')->toString().'%');
            }

            return DataTables::of($products)
                ->addIndexColumn()
                ->editColumn('barcode', function (Product $product) {
                    return $product->barcode
                        ? '<span class="font-mono text-xs text-gray-700">'.e($product->barcode).'</span>'
                        : '<span class="text-xs text-gray-400">Auto</span>';
                })
                ->editColumn('reorder_level', function (Product $product) {
                    return number_format((float) $product->reorder_level, 3);
                })
                ->editColumn('is_active', function (Product $product) {
                    return $product->is_active
                        ? '<span class="rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700">Active</span>'
                        : '<span class="rounded-full bg-red-100 px-3 py-1 text-xs font-semibold text-red-700">Inactive</span>';
                })
                ->addColumn('category', function (Product $product) {
                    return $product->category?->name
                        ? e($product->category->name)
                        : '<span class="text-gray-400">—</span>';
                })
                ->addColumn('unit', function (Product $product) {
                    return $product->unit?->name
                        ? e($product->unit->name)
                        : '<span class="text-gray-400">—</span>';
                })
                ->addColumn('action', function (Product $product) {
                    $canUpdate = auth()->user()?->can('products.update');
                    $canDelete = auth()->user()?->can('products.delete');

                    $actions = '<button type="button"
                        class="view-product rounded-lg bg-gray-100 px-3 py-1.5 text-sm font-medium text-gray-700 hover:bg-gray-200"
                        data-id="'.$product->id.'">View</button>';

                    if ($canUpdate) {
                        $toggleLabel = $product->is_active ? 'Deactivate' : 'Activate';
                        $toggleClass = $product->is_active
                            ? 'bg-amber-50 text-amber-700 hover:bg-amber-100'
                            : 'bg-green-50 text-green-700 hover:bg-green-100';

                        $actions .= '<button type="button"
                            class="toggle-product-status rounded-lg px-3 py-1.5 text-sm font-medium '.$toggleClass.'"
                            data-id="'.$product->id.'"
                            data-is-active="'.($product->is_active ? '1' : '0').'">'.$toggleLabel.'</button>';

                        $actions .= '<button type="button"
                            class="edit-product rounded-lg bg-blue-50 px-3 py-1.5 text-sm font-medium text-blue-700 hover:bg-blue-100"
                            data-id="'.$product->id.'">Edit</button>';
                    }

                    if ($canDelete) {
                        $actions .= '<button type="button"
                            class="delete-product rounded-lg bg-red-50 px-3 py-1.5 text-sm font-medium text-red-700 hover:bg-red-100"
                            data-id="'.$product->id.'">Delete</button>';
                    }

                    return '<div class="flex justify-end gap-2">'.$actions.'</div>';
                })
                ->filterColumn('category', function ($query, $keyword) {
                    $query->whereHas('category', function ($category) use ($keyword) {
                        $category->where('name', 'like', '%'.$keyword.'%');
                    });
                })
                ->filterColumn('unit', function ($query, $keyword) {
                    $query->whereHas('unit', function ($unit) use ($keyword) {
                        $unit->where('name', 'like', '%'.$keyword.'%');
                    });
                })
                ->rawColumns(['barcode', 'category', 'unit', 'is_active', 'action'])
                ->make(true);
        }

        return view('webapp.product.app', [
            'categories' => $this->getActiveCategories(),
            'units' => $this->getActiveUnits(),
        ]);
    }

    public function findById(int $id): ?Product
    {
        return Product::with(['category:id,name', 'unit:id,name'])->find($id);
    }

    public function findByIdOrFail(int $id): Product
    {
        return Product::with(['category:id,name', 'unit:id,name'])->findOrFail($id);
    }

    /** @param array<string, mixed> $data */
    public function create(array $data): Product
    {
        return Product::create($data);
    }

    /** @param array<string, mixed> $data */
    public function update(Product $product, array $data): Product
    {
        $product->update($data);

        return $product->fresh()->load(['category:id,name', 'unit:id,name']);
    }

    public function delete(Product $product): bool
    {
        return (bool) $product->delete();
    }

    public function skuExists(string $sku, ?int $ignoreId = null): bool
    {
        return Product::query()
            ->where('sku', $sku)
            ->when($ignoreId !== null, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->exists();
    }

    public function barcodeExists(string $barcode, ?int $ignoreId = null): bool
    {
        return Product::query()
            ->where('barcode', $barcode)
            ->when($ignoreId !== null, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->exists();
    }

    public function hasBusinessReferences(Product $product): bool
    {
        // All tables below exist in the current schema. Future inventory modules
        // can be added here without changing this contract.
        $referenceTables = [
            'purchase_items',
            'sale_items',
            'produt_batches',
            'stock_movements',
            'stock_adjustment_items',
            'stock_transfer_items',
            'all_return_items',
        ];

        foreach ($referenceTables as $table) {
            if (Schema::hasTable($table) && DB::table($table)->where('product_id', $product->id)->exists()) {
                return true;
            }
        }

        // branch_stocks references products indirectly through product batches.
        if (Schema::hasTable('branch_stocks') && Schema::hasTable('produt_batches')) {
            return DB::table('branch_stocks')
                ->join('produt_batches', 'branch_stocks.produt_batch_id', '=', 'produt_batches.id')
                ->where('produt_batches.product_id', $product->id)
                ->exists();
        }

        return false;
    }

    /** @return Collection<int, Category> */
    public function getActiveCategories(): Collection
    {
        return Category::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    /** @return Collection<int, Unit> */
    public function getActiveUnits(): Collection
    {
        return Unit::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);
    }
}
