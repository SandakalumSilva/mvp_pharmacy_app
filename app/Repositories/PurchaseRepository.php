<?php

namespace App\Repositories;

use App\Interfaces\PurchaseInterface;
use App\Models\Branch;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Yajra\DataTables\Facades\DataTables;

class PurchaseRepository implements PurchaseInterface
{
    public function purchaseAll(Request $request): mixed
    {
        $accessibleBranchIds = $this->resolveAccessibleBranchIds($request->user());

        if ($request->ajax() || $request->expectsJson()) {
            $purchases = Purchase::query()
                ->with([
                    'branch:id,name',
                    'supplier:id,name',
                    'user:id,name',
                ])
                ->select([
                    'id',
                    'branch_id',
                    'supplier_id',
                    'user_id',
                    'purchase_number',
                    'supplier_invoice_number',
                    'status',
                    'purchase_date',
                    'due_date',
                    'total_amount',
                    'paid_amount',
                    'balance_amount',
                    'received_at',
                    'created_at',
                ])
                ->whereIn('branch_id', $accessibleBranchIds)
                ->orderByDesc('purchase_date')
                ->orderByDesc('id');

            if ($request->filled('supplier_id')) {
                $purchases->where('supplier_id', $request->integer('supplier_id'));
            }

            if ($request->filled('branch_id')) {
                $branchId = $request->integer('branch_id');
                if (in_array($branchId, $accessibleBranchIds, true)) {
                    $purchases->where('branch_id', $branchId);
                } else {
                    $purchases->whereRaw('1 = 0');
                }
            }

            if ($request->filled('status')) {
                $purchases->where('status', $request->string('status')->toString());
            }

            if ($request->filled('date_from')) {
                $purchases->whereDate('purchase_date', '>=', $request->string('date_from')->toString());
            }

            if ($request->filled('date_to')) {
                $purchases->whereDate('purchase_date', '<=', $request->string('date_to')->toString());
            }

            return DataTables::of($purchases)
                ->addIndexColumn()
                ->editColumn('purchase_date', fn (Purchase $purchase) => $purchase->purchase_date?->format('d M Y') ?? '—')
                ->editColumn('due_date', fn (Purchase $purchase) => $purchase->due_date?->format('d M Y') ?? '—')
                ->editColumn('total_amount', fn (Purchase $purchase) => '$'.number_format((float) $purchase->total_amount, 2))
                ->editColumn('paid_amount', fn (Purchase $purchase) => '$'.number_format((float) $purchase->paid_amount, 2))
                ->editColumn('balance_amount', fn (Purchase $purchase) => '$'.number_format((float) $purchase->balance_amount, 2))
                ->editColumn('status', function (Purchase $purchase) {
                    $status = $purchase->status ?: Purchase::STATUS_DRAFT;
                    $classes = match ($status) {
                        'received' => 'bg-green-100 text-green-700',
                        'finalized' => 'bg-blue-100 text-blue-700',
                        'cancelled' => 'bg-red-100 text-red-700',
                        default => 'bg-amber-100 text-amber-700',
                    };

                    return '<span class="rounded-full px-3 py-1 text-xs font-semibold '.$classes.'">'.e(ucfirst($status)).'</span>';
                })
                ->addColumn('supplier', fn (Purchase $purchase) => e($purchase->supplier?->name ?? '—'))
                ->addColumn('branch', fn (Purchase $purchase) => e($purchase->branch?->name ?? '—'))
                ->addColumn('action', function (Purchase $purchase) {
                    $actions = '<button type="button" class="view-purchase rounded-lg bg-gray-100 px-3 py-1.5 text-sm font-medium text-gray-700 hover:bg-gray-200" data-id="'.$purchase->id.'">View</button>';

                    if ($purchase->isEditable()) {
                        $actions .= '<button type="button" class="edit-purchase rounded-lg bg-blue-50 px-3 py-1.5 text-sm font-medium text-blue-700 hover:bg-blue-100" data-id="'.$purchase->id.'">Edit</button>';
                        $actions .= '<button type="button" class="delete-purchase rounded-lg bg-red-50 px-3 py-1.5 text-sm font-medium text-red-700 hover:bg-red-100" data-id="'.$purchase->id.'">Delete</button>';
                    }

                    return '<div class="flex justify-end gap-2">'.$actions.'</div>';
                })
                ->filter(function ($query) use ($request) {
                    $search = $request->input('search.value');
                    $keyword = is_scalar($search) ? trim((string) $search) : '';

                    if ($keyword === '') {
                        return;
                    }

                    $query->where(function ($conditions) use ($keyword) {
                        $conditions->where('purchase_number', 'like', '%'.$keyword.'%')
                            ->orWhere('supplier_invoice_number', 'like', '%'.$keyword.'%')
                            ->orWhereHas('supplier', function ($supplier) use ($keyword) {
                                $supplier->where('name', 'like', '%'.$keyword.'%');
                            })
                            ->orWhereHas('branch', function ($branch) use ($keyword) {
                                $branch->where('name', 'like', '%'.$keyword.'%');
                            });
                    });
                })
                ->rawColumns(['status', 'action'])
                ->make(true);
        }

        return view('webapp.purchase.app', [
            'branches' => $this->getAccessibleBranches($request->user()),
            'suppliers' => $this->getActiveSuppliers(),
            'defaultBranchId' => $this->defaultBranchId($request->user(), $accessibleBranchIds),
        ]);
    }

    /** @return Collection<int, Branch> */
    public function getAccessibleBranches($user): Collection
    {
        $ids = $this->resolveAccessibleBranchIds($user);

        return Branch::query()
            ->select(['id', 'name'])
            ->whereIn('id', $ids)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    }

    /** @return Collection<int, Supplier> */
    public function getActiveSuppliers(): Collection
    {
        return Supplier::query()
            ->select(['id', 'name'])
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    }

    public function findById(int $id): ?Purchase
    {
        return Purchase::with($this->detailRelations())->find($id);
    }

    public function findByIdOrFail(int $id): Purchase
    {
        return Purchase::with($this->detailRelations())->findOrFail($id);
    }

    public function findByIdForUpdate(int $id): Purchase
    {
        return Purchase::query()->lockForUpdate()->with($this->detailRelations())->findOrFail($id);
    }

    /** @param array<string, mixed> $data */
    public function create(array $data): Purchase
    {
        return Purchase::create($data);
    }

    /** @param array<string, mixed> $data */
    public function update(Purchase $purchase, array $data): Purchase
    {
        $purchase->update($data);

        return $purchase->fresh($this->detailRelations());
    }

    /** @return list<string> */
    private function detailRelations(): array
    {
        return [
            'branch:id,name',
            'supplier:id,name',
            'user:id,name',
            'items.product:id,name,sku,unit_id',
            'items.product.unit:id,name,short_name',
            'items.batch:id,product_id,batch_number,expiry_date,purchase_price,selling_price,is_active',
            'payments:id,purchase_id,user_id,payment_method,amount,reference_number,paid_at,notes',
            'payments.user:id,name',
        ];
    }

    public function delete(Purchase $purchase): bool
    {
        return (bool) $purchase->delete();
    }

    public function hasProtectedReferences(Purchase $purchase): bool
    {
        // Payment/return records protect the purchase.
        foreach (['purchase_pyments', 'all_returns'] as $table) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'purchase_id')) {
                continue;
            }

            if (DB::table($table)->where('purchase_id', $purchase->id)->exists()) {
                return true;
            }
        }

        // Stock movements linked directly to purchase.
        if (Schema::hasTable('stock_movements')
            && Schema::hasColumn('stock_movements', 'reference_type')
            && Schema::hasColumn('stock_movements', 'reference_id')
            && DB::table('stock_movements')
                ->where('reference_type', Purchase::class)
                ->where('reference_id', $purchase->id)
                ->exists()) {
            return true;
        }

        if (Schema::hasTable('stock_movements')
            && Schema::hasColumn('stock_movements', 'purchase_id')
            && DB::table('stock_movements')->where('purchase_id', $purchase->id)->exists()) {
            return true;
        }

        // Purchase items: allow cascade delete only when no received qty and no item-level transaction refs.
        if (Schema::hasTable('purchase_items') && Schema::hasColumn('purchase_items', 'purchase_id')) {
            $items = PurchaseItem::query()->where('purchase_id', $purchase->id)->get(['id', 'received_quantity']);
            foreach ($items as $item) {
                if ((float) $item->received_quantity > 0) {
                    return true;
                }
                if ($this->itemHasTransactionReferences($item->id)) {
                    return true;
                }
            }
        }

        return false;
    }

    private function itemHasTransactionReferences(int $itemId): bool
    {
        foreach ([
            ['table' => 'stock_movements', 'column' => 'purchase_item_id'],
            ['table' => 'stock_movements', 'column' => 'reference_type', 'id_column' => 'reference_id', 'type' => PurchaseItem::class],
            ['table' => 'all_return_items', 'column' => 'purchase_item_id'],
            ['table' => 'goods_receiving_items', 'column' => 'purchase_item_id'],
        ] as $check) {
            $table = $check['table'];
            if (! Schema::hasTable($table)) {
                continue;
            }
            if (isset($check['type'])) {
                if (Schema::hasColumn($table, 'reference_type') && Schema::hasColumn($table, 'reference_id')) {
                    if (DB::table($table)->where('reference_type', $check['type'])->where('reference_id', $itemId)->exists()) {
                        return true;
                    }
                }

                continue;
            }
            $column = $check['column'];
            if (Schema::hasColumn($table, $column) && DB::table($table)->where($column, $itemId)->exists()) {
                return true;
            }
        }

        return false;
    }

    public function purchaseNumberExists(string $purchaseNumber, ?int $ignoreId = null): bool
    {
        return Purchase::query()
            ->where('purchase_number', $purchaseNumber)
            ->when($ignoreId !== null, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->exists();
    }

    /** @return array<int, int> */
    private function resolveAccessibleBranchIds($user): array
    {
        if (! $user) {
            return [];
        }

        $ids = $user->branches()->pluck('branches.id')->map(fn ($id) => (int) $id)->all();

        return array_values(array_unique($ids));
    }

    /** @param array<int, int> $accessibleBranchIds */
    private function defaultBranchId($user, array $accessibleBranchIds): ?int
    {
        if (! $user || $accessibleBranchIds === []) {
            return null;
        }

        $default = $user->branches()->wherePivot('is_default', true)->value('branches.id');
        if ($default && in_array((int) $default, $accessibleBranchIds, true)) {
            return (int) $default;
        }

        return count($accessibleBranchIds) === 1 ? $accessibleBranchIds[0] : null;
    }
}
