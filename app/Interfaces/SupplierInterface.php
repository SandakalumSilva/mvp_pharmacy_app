<?php

namespace App\Interfaces;

use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

interface SupplierInterface
{
    public function supplierAll(Request $request): mixed;

    /** @return Collection<int, string> */
    public function getCities(): Collection;

    public function findById(int $id): ?Supplier;

    public function findByIdOrFail(int $id): Supplier;

    /** @param array<string, mixed> $data */
    public function create(array $data): Supplier;

    /** @param array<string, mixed> $data */
    public function update(Supplier $supplier, array $data): Supplier;

    public function delete(Supplier $supplier): bool;

    public function hasPurchaseReferences(Supplier $supplier): bool;
}
