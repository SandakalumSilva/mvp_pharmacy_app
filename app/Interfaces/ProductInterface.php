<?php

namespace App\Interfaces;

use App\Models\Category;
use App\Models\Product;
use App\Models\Unit;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;

interface ProductInterface
{
    public function productAll(Request $request): mixed;

    public function findById(int $id): ?Product;

    public function findByIdOrFail(int $id): Product;

    /** @param array<string, mixed> $data */
    public function create(array $data): Product;

    /** @param array<string, mixed> $data */
    public function update(Product $product, array $data): Product;

    public function delete(Product $product): bool;

    public function skuExists(string $sku, ?int $ignoreId = null): bool;

    public function barcodeExists(string $barcode, ?int $ignoreId = null): bool;

    public function hasBusinessReferences(Product $product): bool;

    /** @return Collection<int, Category> */
    public function getActiveCategories(): Collection;

    /** @return Collection<int, Unit> */
    public function getActiveUnits(): Collection;
}
