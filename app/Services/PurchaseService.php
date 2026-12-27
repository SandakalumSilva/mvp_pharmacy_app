<?php

namespace App\Services;

use App\Interfaces\PurchaseInterface;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\User;
use App\Traits\RecordsActivity;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class PurchaseService
{
    use RecordsActivity;

    private const PROTECTED_DELETE_MESSAGE = 'This purchase has related inventory or financial records and cannot be deleted.';

    private const FINALIZED_UPDATE_MESSAGE = 'Finalized or received purchases cannot be edited.';

    public function __construct(
        private readonly PurchaseInterface $purchases,
        private readonly PurchaseItemService $purchaseItems,
    ) {}

    /** @param array<string, mixed> $data */
    public function createPurchase(array $data, User $actor): Purchase
    {
        return DB::transaction(function () use ($data, $actor) {
            $this->assertBranchAccess($actor, (int) $data['branch_id']);
            $this->assertActiveSupplier((int) $data['supplier_id']);

            $payload = $this->buildPayload($data, $actor, null);
            $collisionAttempts = 0;

            while (true) {
                $payload['purchase_number'] = $this->generatePurchaseNumber($data['purchase_date'] ?? now()->toDateString());

                try {
                    $purchase = $this->purchases->create($payload);
                    break;
                } catch (QueryException $exception) {
                    if ($this->isPurchaseNumberDuplicateException($exception) && ++$collisionAttempts < 5) {
                        continue;
                    }

                    throw $exception;
                }
            }

            $this->syncItemsIfProvided($purchase, $data, $actor, true);

            $this->logActivity('created', "Created purchase {$purchase->purchase_number}.", [
                'purchase_id' => $purchase->id,
                'purchase_number' => $purchase->purchase_number,
            ], $purchase, $actor);

            return $this->purchases->findByIdOrFail($purchase->id);
        });
    }

    /** @param array<string, mixed> $data */
    public function updatePurchase(int $id, array $data, User $actor): Purchase
    {
        return DB::transaction(function () use ($id, $data, $actor) {
            $purchase = $this->purchases->findByIdForUpdate($id);
            $this->assertBranchAccess($actor, $purchase->branch_id);
            $this->assertBranchAccess($actor, (int) $data['branch_id']);

            if (! $purchase->isEditable()) {
                throw new RuntimeException(self::FINALIZED_UPDATE_MESSAGE);
            }

            $supplierId = (int) $data['supplier_id'];
            if ($supplierId !== (int) $purchase->supplier_id) {
                $this->assertActiveSupplier($supplierId);
            } else {
                $this->assertSupplierExists($supplierId);
            }

            $payload = $this->buildPayload($data, $actor, $purchase);
            $purchase = $this->purchases->update($purchase, $payload);

            $this->syncItemsIfProvided($purchase, $data, $actor, false);

            $this->logActivity('updated', "Updated purchase {$purchase->purchase_number}.", [
                'purchase_id' => $purchase->id,
                'purchase_number' => $purchase->purchase_number,
            ], $purchase, $actor);

            return $this->purchases->findByIdOrFail($purchase->id);
        });
    }

    public function deletePurchase(int $id, User $actor): void
    {
        DB::transaction(function () use ($id, $actor) {
            $purchase = $this->purchases->findByIdForUpdate($id);
            $this->assertBranchAccess($actor, $purchase->branch_id);

            if (! $purchase->isEditable()) {
                throw new RuntimeException('Only draft purchases that have not been received can be deleted.');
            }

            if ($this->purchases->hasProtectedReferences($purchase)) {
                throw new RuntimeException(self::PROTECTED_DELETE_MESSAGE);
            }

            try {
                $this->logActivity('deleted', "Deleted purchase {$purchase->purchase_number}.", [
                    'purchase_id' => $purchase->id,
                    'purchase_number' => $purchase->purchase_number,
                ], $purchase, $actor);

                $this->purchases->delete($purchase);
            } catch (QueryException $exception) {
                throw new RuntimeException(self::PROTECTED_DELETE_MESSAGE, 0, $exception);
            }
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function buildPayload(array $data, User $actor, ?Purchase $existing): array
    {
        $hasItems = array_key_exists('items', $data) && is_array($data['items']);
        $subtotal = $this->decimal($data['subtotal'] ?? 0);
        $discount = $this->decimal($data['discount_amount'] ?? 0);
        $tax = $this->decimal($data['tax_amount'] ?? 0);

        if (! $hasItems) {
            if ($discount > $subtotal) {
                throw ValidationException::withMessages([
                    'discount_amount' => 'Discount amount cannot exceed the subtotal.',
                ]);
            }
        }

        $total = round($subtotal - $discount + $tax, 2);
        if (! $hasItems && $total < 0) {
            throw ValidationException::withMessages([
                'subtotal' => 'Total amount cannot be negative.',
            ]);
        }

        // Payment records are the source of truth for paid amount.
        // Client-supplied paid_amount is ignored to prevent frontend-trusted totals.
        $paid = $this->resolvePaidAmount($existing);

        if (! $hasItems && $paid > $total) {
            throw ValidationException::withMessages([
                'paid_amount' => 'Paid amount cannot exceed the total amount. Adjust payments before lowering the purchase total.',
            ]);
        }

        $balance = round($total - $paid, 2);

        $payload = [
            'branch_id' => (int) $data['branch_id'],
            'supplier_id' => (int) $data['supplier_id'],
            'supplier_invoice_number' => $data['supplier_invoice_number'] ?? null,
            'status' => $existing?->status ?? Purchase::STATUS_DRAFT,
            'purchase_date' => $data['purchase_date'],
            'due_date' => $data['due_date'] ?? null,
            'subtotal' => $hasItems ? ($existing ? $this->decimal($existing->subtotal) : 0) : $subtotal,
            'discount_amount' => $hasItems ? ($existing ? $this->decimal($existing->discount_amount) : 0) : $discount,
            'tax_amount' => $hasItems ? ($existing ? $this->decimal($existing->tax_amount) : 0) : $tax,
            'total_amount' => $hasItems ? ($existing ? $this->decimal($existing->total_amount) : 0) : $total,
            'paid_amount' => $paid,
            'balance_amount' => $hasItems
                ? round(($existing ? $this->decimal($existing->total_amount) : 0) - $paid, 2)
                : $balance,
            'notes' => $data['notes'] ?? null,
        ];

        if ($existing === null) {
            $payload['user_id'] = $actor->id;
            $payload['received_at'] = null;
        }

        return $payload;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function syncItemsIfProvided(Purchase $purchase, array $data, User $actor, bool $isCreate): void
    {
        if (! array_key_exists('items', $data) || ! is_array($data['items'])) {
            return;
        }

        $items = $data['items'];

        if ($items === []) {
            throw ValidationException::withMessages([
                'items' => 'At least one purchase item is required.',
            ]);
        }

        $this->purchaseItems->syncItems($purchase, $items, $actor);
        $this->recalculateTotalsFromItems($purchase, $data);
    }

    /** @param array<string, mixed> $data */
    private function recalculateTotalsFromItems(Purchase $purchase, array $data): void
    {
        $totals = $this->purchaseItems->calculateTotals($purchase->id);
        $paid = $this->resolvePaidAmount($purchase);

        $total = round($totals['subtotal'] - $totals['discount_amount'] + $totals['tax_amount'], 2);
        if ($total < 0) {
            throw ValidationException::withMessages(['items' => 'Purchase total cannot be negative.']);
        }
        if ($paid > $total) {
            throw ValidationException::withMessages(['paid_amount' => 'Paid amount cannot exceed the total amount. Adjust payments before lowering the purchase total.']);
        }

        $purchase->forceFill([
            'subtotal' => $totals['subtotal'],
            'discount_amount' => $totals['discount_amount'],
            'tax_amount' => $totals['tax_amount'],
            'total_amount' => $total,
            'paid_amount' => $paid,
            'balance_amount' => round($total - $paid, 2),
        ])->save();
    }

    private function resolvePaidAmount(?Purchase $purchase): float
    {
        if (! $purchase) {
            return 0.0;
        }

        if (! Schema::hasTable('purchase_pyments')) {
            return $this->decimal($purchase->paid_amount);
        }

        return round((float) DB::table('purchase_pyments')->where('purchase_id', $purchase->id)->sum('amount'), 2);
    }

    private function assertActiveSupplier(int $supplierId): void
    {
        $supplier = Supplier::query()->whereKey($supplierId)->first();
        if (! $supplier || ! $supplier->is_active) {
            throw ValidationException::withMessages([
                'supplier_id' => 'The selected supplier must be active.',
            ]);
        }
    }

    private function assertSupplierExists(int $supplierId): void
    {
        $exists = Supplier::query()->whereKey($supplierId)->exists();
        if (! $exists) {
            throw ValidationException::withMessages([
                'supplier_id' => 'The selected supplier is invalid.',
            ]);
        }
    }

    private function assertBranchAccess(User $user, int $branchId): void
    {
        $hasAccess = $user->branches()->whereKey($branchId)->exists();

        if (! $hasAccess) {
            throw ValidationException::withMessages([
                'branch_id' => 'You do not have access to the selected branch.',
            ]);
        }
    }

    private function decimal(mixed $value): float
    {
        return round((float) $value, 2);
    }

    private function generatePurchaseNumber(string $purchaseDate): string
    {
        $date = date('Ymd', strtotime($purchaseDate));
        $prefix = 'PUR-'.$date.'-';

        for ($attempt = 0; $attempt < 20; $attempt++) {
            $candidate = $prefix.str_pad((string) random_int(1, 9999), 4, '0', STR_PAD_LEFT);
            if (! $this->purchases->purchaseNumberExists($candidate)) {
                return $candidate;
            }
        }

        throw new RuntimeException('Unable to generate a unique purchase number. Please try again.');
    }

    private function isPurchaseNumberDuplicateException(QueryException $exception): bool
    {
        $sqlState = $exception->errorInfo[0] ?? null;
        $driverCode = $exception->errorInfo[1] ?? null;
        $message = strtolower($exception->getMessage());

        $isUniqueViolation = $sqlState === '23000'
            || $sqlState === '23505'
            || $driverCode === 1062
            || str_contains($message, 'unique constraint failed')
            || str_contains($message, 'duplicate entry');

        return $isUniqueViolation && str_contains($message, 'purchase_number');
    }

    /** @param array<string, mixed> $properties */
    private function logActivity(
        string $event,
        string $description,
        array $properties,
        Purchase $subject,
        ?User $actor
    ): void {
        $actor = $actor ?? Auth::user();

        if (! $actor instanceof User) {
            return;
        }

        $this->recordActivity($actor, 'purchases', $event, $description, $properties, $subject);
    }
}
