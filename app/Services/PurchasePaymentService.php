<?php

namespace App\Services;

use App\Interfaces\PurchaseInterface;
use App\Interfaces\PurchasePaymentInterface;
use App\Models\Purchase;
use App\Models\PurchasePayment;
use App\Models\User;
use App\Traits\RecordsActivity;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class PurchasePaymentService
{
    use RecordsActivity;

    /** @var array<int, string> */
    public const PAYMENT_METHODS = [
        'cash' => 'Cash',
        'bank_transfer' => 'Bank Transfer',
        'card' => 'Card',
        'cheque' => 'Cheque',
        'other' => 'Other',
    ];

    private const PROTECTED_DELETE_MESSAGE = 'This payment is associated with a protected financial record and cannot be deleted.';

    public function __construct(
        private readonly PurchasePaymentInterface $payments,
        private readonly PurchaseInterface $purchases,
    ) {}

    /** @return array<string, string> */
    public function paymentMethods(): array
    {
        return self::PAYMENT_METHODS;
    }

    /** @param array<string, mixed> $data */
    public function createPayment(int $purchaseId, array $data, User $actor): PurchasePayment
    {
        return DB::transaction(function () use ($purchaseId, $data, $actor) {
            $purchase = $this->lockPurchase($purchaseId);
            $this->assertBranchAccess($actor, $purchase->branch_id);
            $this->assertPurchaseAcceptsPayments($purchase);

            $amount = $this->decimal($data['amount'] ?? 0);
            $this->assertPositiveAmount($amount);

            $totalPaidExcludingCurrent = $this->payments->sumForPurchase($purchase->id);
            $availableBalance = round($this->decimal($purchase->total_amount) - $totalPaidExcludingCurrent, 2);

            if ($amount > $availableBalance) {
                throw ValidationException::withMessages([
                    'amount' => 'Payment amount cannot exceed the outstanding balance ($'.number_format(max($availableBalance, 0), 2).').',
                ]);
            }

            $payload = $this->buildPayload($data, $purchase->id, $actor->id);
            $payment = $this->payments->create($payload);

            $this->recalculatePurchaseTotals($purchase);

            $this->logActivity('created', "Recorded payment {$this->money($payment->amount)} for purchase {$purchase->purchase_number}.", [
                'purchase_id' => $purchase->id,
                'purchase_number' => $purchase->purchase_number,
                'purchase_payment_id' => $payment->id,
                'amount' => (string) $payment->amount,
                'payment_method' => $payment->payment_method,
            ], $payment, $actor);

            return $this->payments->findByIdOrFail($payment->id);
        });
    }

    /** @param array<string, mixed> $data */
    public function updatePayment(int $purchaseId, int $paymentId, array $data, User $actor): PurchasePayment
    {
        return DB::transaction(function () use ($purchaseId, $paymentId, $data, $actor) {
            $purchase = $this->lockPurchase($purchaseId);
            $payment = $this->payments->findByIdForPurchaseOrFail($purchase->id, $paymentId);

            $this->assertBranchAccess($actor, $purchase->branch_id);
            $this->assertPurchaseAcceptsPayments($purchase, true);

            $amount = $this->decimal($data['amount'] ?? 0);
            $this->assertPositiveAmount($amount);

            $totalPaidExcludingCurrent = $this->payments->sumForPurchase($purchase->id, $payment->id);
            $availableBalance = round($this->decimal($purchase->total_amount) - $totalPaidExcludingCurrent, 2);

            if ($amount > $availableBalance) {
                throw ValidationException::withMessages([
                    'amount' => 'Payment amount cannot exceed the outstanding balance ($'.number_format(max($availableBalance, 0), 2).').',
                ]);
            }

            $payload = $this->buildPayload($data, $purchase->id, $payment->user_id);
            $payment = $this->payments->update($payment, $payload);

            $this->recalculatePurchaseTotals($purchase);

            $this->logActivity('updated', "Updated payment {$this->money($payment->amount)} for purchase {$purchase->purchase_number}.", [
                'purchase_id' => $purchase->id,
                'purchase_number' => $purchase->purchase_number,
                'purchase_payment_id' => $payment->id,
                'amount' => (string) $payment->amount,
                'payment_method' => $payment->payment_method,
            ], $payment, $actor);

            return $payment;
        });
    }

    public function deletePayment(int $purchaseId, int $paymentId, User $actor): void
    {
        DB::transaction(function () use ($purchaseId, $paymentId, $actor) {
            $purchase = $this->lockPurchase($purchaseId);
            $payment = $this->payments->findByIdForPurchaseOrFail($purchase->id, $paymentId);

            $this->assertBranchAccess($actor, $purchase->branch_id);

            if ($this->payments->hasProtectedReferences($payment)) {
                throw new RuntimeException(self::PROTECTED_DELETE_MESSAGE);
            }

            try {
                $this->logActivity('deleted', "Deleted payment {$this->money($payment->amount)} for purchase {$purchase->purchase_number}.", [
                    'purchase_id' => $purchase->id,
                    'purchase_number' => $purchase->purchase_number,
                    'purchase_payment_id' => $payment->id,
                    'amount' => (string) $payment->amount,
                    'payment_method' => $payment->payment_method,
                ], $payment, $actor);

                $this->payments->delete($payment);
                $this->recalculatePurchaseTotals($purchase);
            } catch (QueryException $exception) {
                throw new RuntimeException(self::PROTECTED_DELETE_MESSAGE, 0, $exception);
            }
        });
    }

    public function assertPurchaseAccess(int $purchaseId, User $actor): Purchase
    {
        $purchase = $this->purchases->findByIdOrFail($purchaseId);
        $this->assertBranchAccess($actor, $purchase->branch_id);

        return $purchase;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function buildPayload(array $data, int $purchaseId, int $userId): array
    {
        $method = $this->normalizePaymentMethod((string) ($data['payment_method'] ?? ''));

        return [
            'purchase_id' => $purchaseId,
            'user_id' => $userId,
            'payment_method' => $method,
            'amount' => $this->decimal($data['amount'] ?? 0),
            'reference_number' => isset($data['reference_number']) && trim((string) $data['reference_number']) !== ''
                ? trim((string) $data['reference_number'])
                : null,
            'paid_at' => $data['paid_at'],
            'notes' => isset($data['notes']) && trim((string) $data['notes']) !== ''
                ? trim((string) $data['notes'])
                : null,
        ];
    }

    private function normalizePaymentMethod(string $method): string
    {
        $method = trim($method);
        $allowed = array_keys(self::PAYMENT_METHODS);

        if (! in_array($method, $allowed, true)) {
            throw ValidationException::withMessages([
                'payment_method' => 'The selected payment method is invalid.',
            ]);
        }

        return $method;
    }

    private function assertPurchaseAcceptsPayments(Purchase $purchase, bool $isUpdate = false): void
    {
        // Current app defines no post-draft workflow; draft is the only editable/active purchase state.
        // Received/finalized/cancelled workflows are not implemented, so payments are limited to draft purchases.
        if ($purchase->status !== Purchase::STATUS_DRAFT || $purchase->received_at !== null) {
            $action = $isUpdate ? 'edited' : 'recorded';
            throw new RuntimeException("Payments can only be {$action} for draft, unreceived purchases in the current workflow.");
        }

        // Allow update even when fully paid (amount validation will handle bounds). Creation blocked when no balance.
    }

    private function assertPositiveAmount(float $amount): void
    {
        if ($amount <= 0) {
            throw ValidationException::withMessages([
                'amount' => 'Payment amount must be greater than zero.',
            ]);
        }
    }

    private function lockPurchase(int $purchaseId): Purchase
    {
        $purchase = Purchase::query()->lockForUpdate()->find($purchaseId);

        if (! $purchase) {
            throw new ModelNotFoundException;
        }

        return $purchase;
    }

    private function recalculatePurchaseTotals(Purchase $purchase): void
    {
        $paid = $this->payments->sumForPurchase($purchase->id);
        $total = $this->decimal($purchase->total_amount);
        $balance = round($total - $paid, 2);

        if ($balance < 0) {
            throw new RuntimeException('Payment total exceeds purchase total. The operation was rolled back.');
        }

        $purchase->forceFill([
            'paid_amount' => $paid,
            'balance_amount' => $balance,
        ])->save();
    }

    private function assertBranchAccess(User $user, int $branchId): void
    {
        $hasAccess = $user->branches()->whereKey($branchId)->exists();

        if (! $hasAccess) {
            abort(403, 'You do not have access to this purchase branch.');
        }
    }

    private function decimal(mixed $value): float
    {
        return round((float) $value, 2);
    }

    private function money(mixed $amount): string
    {
        return '$'.number_format((float) $amount, 2);
    }

    /** @param array<string, mixed> $properties */
    private function logActivity(
        string $event,
        string $description,
        array $properties,
        PurchasePayment $subject,
        ?User $actor
    ): void {
        $actor = $actor ?? Auth::user();

        if (! $actor instanceof User) {
            return;
        }

        $this->recordActivity($actor, 'purchase_payments', $event, $description, $properties, $subject);
    }
}
