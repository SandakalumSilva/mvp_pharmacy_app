<?php

namespace App\Interfaces;

use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

interface CustomerInterface
{
    public function customerAll(Request $request): mixed;

    /** @return Collection<int, string> */
    public function getCities(): Collection;

    public function findById(int $id): ?Customer;

    public function findByIdOrFail(int $id): Customer;

    public function findWalkInCustomer(): ?Customer;

    /** @param array<string, mixed> $data */
    public function create(array $data): Customer;

    /** @param array<string, mixed> $data */
    public function update(Customer $customer, array $data): Customer;

    public function delete(Customer $customer): bool;

    public function hasSalesReferences(Customer $customer): bool;

    public function hasTransactionReferences(Customer $customer): bool;
}
