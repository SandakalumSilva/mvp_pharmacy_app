<?php

namespace App\Interfaces;

use App\Models\Unit;
use Illuminate\Http\Request;

interface UnitInterface
{
    public function unitAll(Request $request): mixed;

    public function findById(int $id): ?Unit;

    public function findByIdOrFail(int $id): Unit;

    /** @param array<string, mixed> $data */
    public function create(array $data): Unit;

    /** @param array<string, mixed> $data */
    public function update(Unit $unit, array $data): Unit;

    public function delete(Unit $unit): bool;

    public function isUsedByProducts(Unit $unit): bool;
}
