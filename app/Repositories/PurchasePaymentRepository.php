<?php

namespace App\Repositories;

use App\Interfaces\PurchasePaymentInterface;
use App\Models\PurchasePayment;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Yajra\DataTables\Facades\DataTables;

class PurchasePaymentRepository implements PurchasePaymentInterface
{
    public function paymentAll(Request $request, int $purchaseId): mixed
    {
        $query = PurchasePayment::query()
            ->with([
                'purchase:id,purchase_number,branch_id,supplier_id,total_amount,paid_amount,balance_amount',
                'purchase.supplier:id,name',
                'purchase.branch:id,name',
                'user:id,name',
            ])
            ->select([
                'id',
                'purchase_id',
                'user_id',
                'payment_method',
                'amount',
                'reference_number',
                'paid_at',
                'notes',
                'created_at',
                'updated_at',
            ])
            ->where('purchase_id', $purchaseId)
            ->orderByDesc('paid_at')
            ->orderByDesc('id');

        if ($request->filled('payment_method')) {
            $query->where('payment_method', $request->string('payment_method')->toString());
        }

        if ($request->filled('date_from')) {
            $query->whereDate('paid_at', '>=', $request->string('date_from')->toString());
        }

        if ($request->filled('date_to')) {
            $query->whereDate('paid_at', '<=', $request->string('date_to')->toString());
        }

        return DataTables::of($query)
            ->addIndexColumn()
            ->editColumn('paid_at', fn (PurchasePayment $payment) => $payment->paid_at?->format('d M Y, h:i A') ?? '—')
            ->editColumn('amount', fn (PurchasePayment $payment) => '$'.number_format((float) $payment->amount, 2))
            ->addColumn('recorded_by', fn (PurchasePayment $payment) => e($payment->user?->name ?? '—'))
            ->addColumn('reference_number_display', fn (PurchasePayment $payment) => e($payment->reference_number ?: '—'))
            ->addColumn('action', function (PurchasePayment $payment) use ($purchaseId) {
                return '<div class="flex justify-end gap-2">'
                    .'<button type="button" class="view-purchase-payment rounded-lg bg-gray-100 px-3 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-200" data-id="'.$payment->id.'" data-purchase-id="'.$purchaseId.'">View</button>'
                    .'<button type="button" class="edit-purchase-payment rounded-lg bg-blue-50 px-3 py-1.5 text-xs font-medium text-blue-700 hover:bg-blue-100" data-id="'.$payment->id.'" data-purchase-id="'.$purchaseId.'">Edit</button>'
                    .'<button type="button" class="delete-purchase-payment rounded-lg bg-red-50 px-3 py-1.5 text-xs font-medium text-red-700 hover:bg-red-100" data-id="'.$payment->id.'" data-purchase-id="'.$purchaseId.'">Delete</button>'
                    .'</div>';
            })
            ->filter(function ($builder) use ($request) {
                $search = $request->input('search.value');
                $keyword = is_scalar($search) ? trim((string) $search) : '';

                if ($keyword === '') {
                    return;
                }

                $builder->where(function ($q) use ($keyword) {
                    $q->where('payment_method', 'like', '%'.$keyword.'%')
                        ->orWhere('reference_number', 'like', '%'.$keyword.'%')
                        ->orWhereHas('purchase', function ($purchase) use ($keyword) {
                            $purchase->where('purchase_number', 'like', '%'.$keyword.'%')
                                ->orWhereHas('supplier', function ($supplier) use ($keyword) {
                                    $supplier->where('name', 'like', '%'.$keyword.'%');
                                });
                        });
                });
            })
            ->rawColumns(['action'])
            ->make(true);
    }

    public function findById(int $id): ?PurchasePayment
    {
        return PurchasePayment::with([
            'purchase:id,purchase_number,branch_id,supplier_id,total_amount,paid_amount,balance_amount,status',
            'purchase.supplier:id,name',
            'purchase.branch:id,name',
            'user:id,name',
        ])->find($id);
    }

    public function findByIdOrFail(int $id): PurchasePayment
    {
        return PurchasePayment::with([
            'purchase:id,purchase_number,branch_id,supplier_id,total_amount,paid_amount,balance_amount,status',
            'purchase.supplier:id,name',
            'purchase.branch:id,name',
            'user:id,name',
        ])->findOrFail($id);
    }

    public function findByIdForPurchaseOrFail(int $purchaseId, int $paymentId): PurchasePayment
    {
        return PurchasePayment::with([
            'purchase:id,purchase_number,branch_id,supplier_id,total_amount,paid_amount,balance_amount,status',
            'purchase.supplier:id,name',
            'purchase.branch:id,name',
            'user:id,name',
        ])->where('purchase_id', $purchaseId)->findOrFail($paymentId);
    }

    /** @param array<string, mixed> $data */
    public function create(array $data): PurchasePayment
    {
        return PurchasePayment::create($data);
    }

    /** @param array<string, mixed> $data */
    public function update(PurchasePayment $payment, array $data): PurchasePayment
    {
        $payment->update($data);

        return $this->findByIdOrFail($payment->id);
    }

    public function delete(PurchasePayment $payment): bool
    {
        return (bool) $payment->delete();
    }

    /** @return Collection<int, PurchasePayment> */
    public function getByPurchase(int $purchaseId): Collection
    {
        return PurchasePayment::query()
            ->with(['user:id,name'])
            ->where('purchase_id', $purchaseId)
            ->orderByDesc('paid_at')
            ->orderByDesc('id')
            ->get();
    }

    public function sumForPurchase(int $purchaseId, ?int $excludePaymentId = null): float
    {
        $query = PurchasePayment::query()->where('purchase_id', $purchaseId);

        if ($excludePaymentId !== null) {
            $query->where('id', '!=', $excludePaymentId);
        }

        return round((float) $query->sum('amount'), 2);
    }

    public function hasProtectedReferences(PurchasePayment $payment): bool
    {
        // The existing schema has no status/void/reconciliation columns and no known dependent tables.
        // Only block deletion when a known external reference exists.
        $checks = [
            ['table' => 'bank_reconciliations', 'column' => 'purchase_payment_id'],
            ['table' => 'payment_reversals', 'column' => 'purchase_payment_id'],
            ['table' => 'accounting_transactions', 'column' => 'purchase_payment_id'],
            ['table' => 'supplier_ledger_entries', 'column' => 'purchase_payment_id'],
        ];

        foreach ($checks as $check) {
            if (! Schema::hasTable($check['table']) || ! Schema::hasColumn($check['table'], $check['column'])) {
                continue;
            }

            if (DB::table($check['table'])->where($check['column'], $payment->id)->exists()) {
                return true;
            }
        }

        return false;
    }
}
