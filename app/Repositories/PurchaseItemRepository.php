<?php

namespace App\Repositories;

use App\Interfaces\PurchaseItemInterface;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\PurchaseItem;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PurchaseItemRepository implements PurchaseItemInterface
{
    /** @return Collection<int, PurchaseItem> */
    public function getByPurchase(int $purchaseId): Collection
    {
        return PurchaseItem::query()
            ->with([
                'product:id,name,sku,unit_id',
                'product.unit:id,name,short_name',
                'batch:id,product_id,batch_number,expiry_date,purchase_price,selling_price,is_active',
            ])
            ->where('purchase_id', $purchaseId)
            ->orderBy('id')
            ->get();
    }

    public function findById(int $id): ?PurchaseItem
    {
        return PurchaseItem::with([
            'product:id,name,sku,unit_id',
            'product.unit:id,name,short_name',
            'batch:id,product_id,batch_number,expiry_date,purchase_price,selling_price,is_active',
        ])->find($id);
    }

    public function findByIdForPurchaseOrFail(int $purchaseId, int $itemId): PurchaseItem
    {
        return PurchaseItem::query()
            ->with([
                'product:id,name,sku,unit_id',
                'product.unit:id,name,short_name',
                'batch:id,product_id,batch_number,expiry_date,purchase_price,selling_price,is_active',
            ])
            ->where('purchase_id', $purchaseId)
            ->whereKey($itemId)
            ->firstOrFail();
    }

    /** @param array<string, mixed> $data */
    public function create(array $data): PurchaseItem
    {
        return PurchaseItem::create($data);
    }

    /** @param array<string, mixed> $data */
    public function update(PurchaseItem $item, array $data): PurchaseItem
    {
        $item->update($data);

        return $item->fresh([
            'product:id,name,sku,unit_id',
            'product.unit:id,name,short_name',
            'batch:id,product_id,batch_number,expiry_date,purchase_price,selling_price,is_active',
        ]);
    }

    public function delete(PurchaseItem $item): bool
    {
        return (bool) $item->delete();
    }

    /** @return Collection<int, Product> */
    public function searchProducts(string $keyword = '', int $limit = 20): Collection
    {
        return Product::query()
            ->with(['unit:id,name,short_name'])
            ->select(['id', 'name', 'sku', 'barcode', 'unit_id', 'is_active'])
            ->where('is_active', true)
            ->when($keyword !== '', function ($query) use ($keyword) {
                $query->where(function ($q) use ($keyword) {
                    $q->where('name', 'like', '%'.$keyword.'%')
                        ->orWhere('sku', 'like', '%'.$keyword.'%')
                        ->orWhere('barcode', 'like', '%'.$keyword.'%');
                });
            })
            ->orderBy('name')
            ->limit($limit)
            ->get();
    }

    /** @return Collection<int, ProductBatch> */
    public function getBatchesForProduct(int $productId, bool $onlySelectable = true): Collection
    {
        return ProductBatch::query()
            ->select(['id', 'product_id', 'batch_number', 'expiry_date', 'purchase_price', 'selling_price', 'is_active'])
            ->where('product_id', $productId)
            ->when($onlySelectable, function ($query) {
                $query->where('is_active', true)
                    ->where(function ($q) {
                        $q->whereNull('expiry_date')->orWhereDate('expiry_date', '>=', now()->toDateString());
                    });
            })
            ->orderByRaw('expiry_date is null asc')
            ->orderBy('expiry_date')
            ->orderByDesc('id')
            ->get();
    }

    public function hasTransactionReferences(PurchaseItem $item): bool
    {
        // Receiving/stock posting modules are not fully implemented; only check actual existing references.
        if ((float) $item->received_quantity > 0) {
            return true;
        }

        if (Schema::hasTable('stock_movements')
            && Schema::hasColumn('stock_movements', 'reference_type')
            && Schema::hasColumn('stock_movements', 'reference_id')
            && DB::table('stock_movements')
                ->where('reference_type', PurchaseItem::class)
                ->where('reference_id', $item->id)
                ->exists()) {
            return true;
        }

        foreach ([
            ['table' => 'stock_movements', 'column' => 'purchase_item_id'],
            ['table' => 'all_return_items', 'column' => 'purchase_item_id'],
            ['table' => 'goods_receiving_items', 'column' => 'purchase_item_id'],
        ] as $check) {
            if (! Schema::hasTable($check['table']) || ! Schema::hasColumn($check['table'], $check['column'])) {
                continue;
            }

            if (DB::table($check['table'])->where($check['column'], $item->id)->exists()) {
                return true;
            }
        }

        return false;
    }
}
