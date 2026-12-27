<?php

namespace App\Interfaces;

use App\Models\Product;
use App\Models\ProductBatch;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;

interface ProductBatchInterface
{
    public function batchAll(Request $request): mixed;

    public function findById(int $id): ?ProductBatch;

    public function findByIdOrFail(int $id): ProductBatch;

    /** @param array<string, mixed> $data */
    public function create(array $data): ProductBatch;

    /** @param array<string, mixed> $data */
    public function update(ProductBatch $batch, array $data): ProductBatch;

    public function delete(ProductBatch $batch): bool;

    public function batchNumberExistsForProduct(int $productId, string $batchNumber, ?int $ignoreId = null): bool;

    public function hasTransactionReferences(ProductBatch $batch): bool;

    /** @return Collection<int, Product> */
    public function getActiveProducts(): Collection;

    /** @return Collection<int, Product> */
    public function getAllProducts(): Collection;
}
