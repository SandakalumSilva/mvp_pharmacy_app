<?php

namespace App\Interfaces;

use App\Models\Branch;
use App\Models\Purchase;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

interface PurchaseInterface
{
    public function purchaseAll(Request $request): mixed;

    /** @return Collection<int, Branch> */
    public function getAccessibleBranches($user): Collection;

    /** @return Collection<int, Supplier> */
    public function getActiveSuppliers(): Collection;

    public function findById(int $id): ?Purchase;

    public function findByIdOrFail(int $id): Purchase;

    public function findByIdForUpdate(int $id): Purchase;

    /** @param array<string, mixed> $data */
    public function create(array $data): Purchase;

    /** @param array<string, mixed> $data */
    public function update(Purchase $purchase, array $data): Purchase;

    public function delete(Purchase $purchase): bool;

    public function hasProtectedReferences(Purchase $purchase): bool;

    public function purchaseNumberExists(string $purchaseNumber, ?int $ignoreId = null): bool;
}
