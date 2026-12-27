<?php

namespace App\Interfaces;

use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\PurchaseItem;
use Illuminate\Database\Eloquent\Collection;

interface PurchaseItemInterface
{
    /** @return Collection<int, PurchaseItem> */
    public function getByPurchase(int $purchaseId): Collection;

    public function findById(int $id): ?PurchaseItem;

    public function findByIdForPurchaseOrFail(int $purchaseId, int $itemId): PurchaseItem;

    /** @param array<string, mixed> $data */
    public function create(array $data): PurchaseItem;

    /** @param array<string, mixed> $data */
    public function update(PurchaseItem $item, array $data): PurchaseItem;

    public function delete(PurchaseItem $item): bool;

    /** @return Collection<int, Product> */
    public function searchProducts(string $keyword = '', int $limit = 20): Collection;

    /** @return Collection<int, ProductBatch> */
    public function getBatchesForProduct(int $productId, bool $onlySelectable = true): Collection;

    public function hasTransactionReferences(PurchaseItem $item): bool;
}
