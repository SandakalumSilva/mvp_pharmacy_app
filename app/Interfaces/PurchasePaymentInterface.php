<?php

namespace App\Interfaces;

use App\Models\PurchasePayment;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;

interface PurchasePaymentInterface
{
    public function paymentAll(Request $request, int $purchaseId): mixed;

    public function findById(int $id): ?PurchasePayment;

    public function findByIdOrFail(int $id): PurchasePayment;

    public function findByIdForPurchaseOrFail(int $purchaseId, int $paymentId): PurchasePayment;

    /** @param array<string, mixed> $data */
    public function create(array $data): PurchasePayment;

    /** @param array<string, mixed> $data */
    public function update(PurchasePayment $payment, array $data): PurchasePayment;

    public function delete(PurchasePayment $payment): bool;

    /** @return Collection<int, PurchasePayment> */
    public function getByPurchase(int $purchaseId): Collection;

    public function sumForPurchase(int $purchaseId, ?int $excludePaymentId = null): float;

    public function hasProtectedReferences(PurchasePayment $payment): bool;
}
