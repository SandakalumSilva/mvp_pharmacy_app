<?php

namespace App\Repositories;

use App\Interfaces\ProductBatchInterface;
use App\Models\Product;
use App\Models\ProductBatch;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Yajra\DataTables\Facades\DataTables;

class ProductBatchRepository implements ProductBatchInterface
{
    public function batchAll(Request $request): mixed
    {
        if ($request->ajax() || $request->expectsJson()) {
            $batches = ProductBatch::query()
                ->with(['product:id,name,sku,is_active'])
                ->select([
                    'id',
                    'product_id',
                    'batch_number',
                    'manufacturing_date',
                    'expiry_date',
                    'purchase_price',
                    'selling_price',
                    'is_active',
                    'created_at',
                ])
                ->orderByDesc('id');

            if ($request->filled('product_id')) {
                $batches->where('product_id', $request->integer('product_id'));
            }

            if ($request->filled('is_active') && $request->input('is_active') !== '') {
                $batches->where('is_active', $request->boolean('is_active'));
            }

            $this->applyExpiryFilter($batches, $request->string('expiry_status')->toString());

            return DataTables::of($batches)
                ->addIndexColumn()
                ->addColumn('product_name', function (ProductBatch $batch) {
                    $name = $batch->product?->name ?? '—';
                    $sku = $batch->product?->sku;
                    $skuHtml = $sku ? '<div class="text-xs text-gray-500">SKU: '.e($sku).'</div>' : '';

                    return '<div class="font-medium text-gray-900">'.e($name).'</div>'.$skuHtml;
                })
                ->editColumn('manufacturing_date', fn (ProductBatch $batch) => $batch->manufacturing_date?->format('d M Y') ?? '—')
                ->editColumn('expiry_date', fn (ProductBatch $batch) => $batch->expiry_date?->format('d M Y') ?? '—')
                ->editColumn('purchase_price', fn (ProductBatch $batch) => '$'.number_format((float) $batch->purchase_price, 2))
                ->editColumn('selling_price', fn (ProductBatch $batch) => '$'.number_format((float) $batch->selling_price, 2))
                ->addColumn('expiry_status', function (ProductBatch $batch) {
                    [$label, $classes] = $this->expiryStatus($batch);

                    return '<span class="rounded-full px-3 py-1 text-xs font-semibold '.$classes.'">'.e($label).'</span>';
                })
                ->editColumn('is_active', function (ProductBatch $batch) {
                    return $batch->is_active
                        ? '<span class="rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700">Active</span>'
                        : '<span class="rounded-full bg-red-100 px-3 py-1 text-xs font-semibold text-red-700">Inactive</span>';
                })
                ->addColumn('action', function (ProductBatch $batch) {
                    $toggleLabel = $batch->is_active ? 'Deactivate' : 'Activate';
                    $toggleClass = $batch->is_active
                        ? 'bg-amber-50 text-amber-700 hover:bg-amber-100'
                        : 'bg-green-50 text-green-700 hover:bg-green-100';

                    return '<div class="flex justify-end gap-2">'
                        .'<button type="button" class="view-product-batch rounded-lg bg-gray-100 px-3 py-1.5 text-sm font-medium text-gray-700 hover:bg-gray-200" data-id="'.$batch->id.'">View</button>'
                        .'<button type="button" class="edit-product-batch rounded-lg bg-blue-50 px-3 py-1.5 text-sm font-medium text-blue-700 hover:bg-blue-100" data-id="'.$batch->id.'">Edit</button>'
                        .'<button type="button" class="toggle-product-batch-status rounded-lg px-3 py-1.5 text-sm font-medium '.$toggleClass.'" data-id="'.$batch->id.'" data-is-active="'.($batch->is_active ? '1' : '0').'">'.$toggleLabel.'</button>'
                        .'<button type="button" class="delete-product-batch rounded-lg bg-red-50 px-3 py-1.5 text-sm font-medium text-red-700 hover:bg-red-100" data-id="'.$batch->id.'">Delete</button>'
                        .'</div>';
                })
                ->filter(function ($query) use ($request) {
                    $search = $request->input('search.value');
                    $keyword = is_scalar($search) ? trim((string) $search) : '';

                    if ($keyword === '') {
                        return;
                    }

                    $query->where(function ($q) use ($keyword) {
                        $q->where('batch_number', 'like', '%'.$keyword.'%')
                            ->orWhereHas('product', function ($product) use ($keyword) {
                                $product->where('name', 'like', '%'.$keyword.'%')
                                    ->orWhere('sku', 'like', '%'.$keyword.'%');
                            });
                    });
                })
                ->rawColumns(['product_name', 'expiry_status', 'is_active', 'action'])
                ->make(true);
        }

        return view('webapp.product_batch.app', [
            'products' => $this->getAllProducts(),
        ]);
    }

    public function findById(int $id): ?ProductBatch
    {
        return ProductBatch::with(['product:id,name,sku,is_active'])->find($id);
    }

    public function findByIdOrFail(int $id): ProductBatch
    {
        return ProductBatch::with(['product:id,name,sku,is_active'])->findOrFail($id);
    }

    /** @param array<string, mixed> $data */
    public function create(array $data): ProductBatch
    {
        return ProductBatch::create($data);
    }

    /** @param array<string, mixed> $data */
    public function update(ProductBatch $batch, array $data): ProductBatch
    {
        $batch->update($data);

        return $batch->fresh(['product:id,name,sku,is_active']);
    }

    public function delete(ProductBatch $batch): bool
    {
        return (bool) $batch->delete();
    }

    public function batchNumberExistsForProduct(int $productId, string $batchNumber, ?int $ignoreId = null): bool
    {
        return ProductBatch::query()
            ->where('product_id', $productId)
            ->where('batch_number', $batchNumber)
            ->when($ignoreId !== null, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->exists();
    }

    public function hasTransactionReferences(ProductBatch $batch): bool
    {
        // Check known tables/columns that may reference a batch. Only query what exists.
        $checks = [
            ['table' => 'purchase_items', 'column' => 'produt_batch_id'],
            ['table' => 'purchase_items', 'column' => 'product_batch_id'],
            ['table' => 'stock_movements', 'column' => 'produt_batch_id'],
            ['table' => 'stock_movements', 'column' => 'product_batch_id'],
            ['table' => 'stock_adjustment_items', 'column' => 'produt_batch_id'],
            ['table' => 'stock_adjustment_items', 'column' => 'product_batch_id'],
            ['table' => 'stock_transfer_items', 'column' => 'produt_batch_id'],
            ['table' => 'stock_transfer_items', 'column' => 'product_batch_id'],
            ['table' => 'all_return_items', 'column' => 'produt_batch_id'],
            ['table' => 'all_return_items', 'column' => 'product_batch_id'],
            ['table' => 'sale_items', 'column' => 'produt_batch_id'],
            ['table' => 'sale_items', 'column' => 'product_batch_id'],
            ['table' => 'branch_stocks', 'column' => 'produt_batch_id'],
            ['table' => 'branch_stocks', 'column' => 'product_batch_id'],
        ];

        foreach ($checks as $check) {
            if (! Schema::hasTable($check['table']) || ! Schema::hasColumn($check['table'], $check['column'])) {
                continue;
            }

            if (DB::table($check['table'])->where($check['column'], $batch->id)->exists()) {
                return true;
            }
        }

        return false;
    }

    /** @return Collection<int, Product> */
    public function getActiveProducts(): Collection
    {
        return Product::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'sku']);
    }

    /** @return Collection<int, Product> */
    public function getAllProducts(): Collection
    {
        return Product::query()
            ->orderBy('name')
            ->get(['id', 'name', 'sku', 'is_active']);
    }

    /**
     * @param  Builder<ProductBatch>  $query
     */
    private function applyExpiryFilter($query, string $status): void
    {
        $today = Carbon::today()->toDateString();
        $soonUntil = Carbon::today()->addDays(90)->toDateString();

        switch ($status) {
            case 'expired':
                $query->whereNotNull('expiry_date')->whereDate('expiry_date', '<', $today);
                break;
            case 'expiring_soon':
                $query->whereNotNull('expiry_date')
                    ->whereDate('expiry_date', '>=', $today)
                    ->whereDate('expiry_date', '<=', $soonUntil);
                break;
            case 'valid':
                $query->whereNotNull('expiry_date')->whereDate('expiry_date', '>', $soonUntil);
                break;
            case 'no_expiry':
                $query->whereNull('expiry_date');
                break;
            default:
                break;
        }
    }

    /** @return array{0:string,1:string} */
    private function expiryStatus(ProductBatch $batch): array
    {
        if ($batch->expiry_date === null) {
            return ['No Expiry Date', 'bg-gray-100 text-gray-700'];
        }

        $today = Carbon::today();
        $expiry = $batch->expiry_date->copy()->startOfDay();

        if ($expiry->lt($today)) {
            return ['Expired', 'bg-red-100 text-red-700'];
        }

        if ($expiry->lte($today->copy()->addDays(90))) {
            return ['Expiring Soon', 'bg-amber-100 text-amber-700'];
        }

        return ['Valid', 'bg-green-100 text-green-700'];
    }
}
