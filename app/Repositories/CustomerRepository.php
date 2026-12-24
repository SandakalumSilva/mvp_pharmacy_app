<?php

namespace App\Repositories;

use App\Interfaces\CustomerInterface;
use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Yajra\DataTables\Facades\DataTables;

class CustomerRepository implements CustomerInterface
{
    /** @var array<int, string> */
    private const SEARCHABLE_COLUMNS = ['name', 'phone', 'email', 'city'];

    public function customerAll(Request $request): mixed
    {
        if ($request->ajax() || $request->expectsJson()) {
            $customers = Customer::query()
                ->select([
                    'id',
                    'name',
                    'phone',
                    'email',
                    'city',
                    'date_of_birth',
                    'is_active',
                    'created_at',
                    'updated_at',
                ])
                ->orderByDesc('id');

            if ($request->filled('is_active')) {
                $customers->where('is_active', $request->boolean('is_active'));
            }

            if ($request->filled('city')) {
                $customers->where('city', $request->string('city')->toString());
            }

            return DataTables::of($customers)
                ->addIndexColumn()
                ->editColumn('date_of_birth', function (Customer $customer) {
                    return $customer->date_of_birth?->format('d M Y') ?? '—';
                })
                ->editColumn('is_active', function (Customer $customer) {
                    return $customer->is_active
                        ? '<span class="rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700">Active</span>'
                        : '<span class="rounded-full bg-red-100 px-3 py-1 text-xs font-semibold text-red-700">Inactive</span>';
                })
                ->addColumn('action', function (Customer $customer) {
                    $canUpdate = auth()->user()?->can('customers.update');
                    $canDelete = auth()->user()?->can('customers.delete');

                    $actions = '<button type="button"
                        class="view-customer rounded-lg bg-gray-100 px-3 py-1.5 text-sm font-medium text-gray-700 hover:bg-gray-200"
                        data-id="'.$customer->id.'">View</button>';

                    if ($canUpdate) {
                        $toggleLabel = $customer->is_active ? 'Deactivate' : 'Activate';
                        $toggleClass = $customer->is_active
                            ? 'bg-amber-50 text-amber-700 hover:bg-amber-100'
                            : 'bg-green-50 text-green-700 hover:bg-green-100';

                        $actions .= '<button type="button"
                            class="toggle-customer-status rounded-lg px-3 py-1.5 text-sm font-medium '.$toggleClass.'"
                            data-id="'.$customer->id.'"
                            data-is-active="'.($customer->is_active ? '1' : '0').'">'.$toggleLabel.'</button>';

                        $actions .= '<button type="button"
                            class="edit-customer rounded-lg bg-blue-50 px-3 py-1.5 text-sm font-medium text-blue-700 hover:bg-blue-100"
                            data-id="'.$customer->id.'">Edit</button>';
                    }

                    if ($canDelete) {
                        $actions .= '<button type="button"
                            class="delete-customer rounded-lg bg-red-50 px-3 py-1.5 text-sm font-medium text-red-700 hover:bg-red-100"
                            data-id="'.$customer->id.'">Delete</button>';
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
                        foreach (self::SEARCHABLE_COLUMNS as $column) {
                            $conditions->orWhere($column, 'like', '%'.$keyword.'%');
                        }
                    });
                })
                ->rawColumns(['is_active', 'action'])
                ->make(true);
        }

        return view('webapp.customer.app', [
            'cities' => $this->getCities(),
        ]);
    }

    /** @return Collection<int, string> */
    public function getCities(): Collection
    {
        return Customer::query()
            ->select('city')
            ->whereNotNull('city')
            ->where('city', '!=', '')
            ->distinct()
            ->orderBy('city')
            ->pluck('city');
    }

    public function findById(int $id): ?Customer
    {
        return Customer::find($id);
    }

    public function findByIdOrFail(int $id): Customer
    {
        return Customer::findOrFail($id);
    }

    public function findWalkInCustomer(): ?Customer
    {
        return Customer::query()
            ->where('name', Customer::WALK_IN_NAME)
            ->whereNull('phone')
            ->whereNull('email')
            ->first();
    }

    /** @param array<string, mixed> $data */
    public function create(array $data): Customer
    {
        return Customer::create($data);
    }

    /** @param array<string, mixed> $data */
    public function update(Customer $customer, array $data): Customer
    {
        $customer->update($data);

        return $customer->fresh();
    }

    public function delete(Customer $customer): bool
    {
        return (bool) $customer->delete();
    }

    public function hasSalesReferences(Customer $customer): bool
    {
        if (Schema::hasTable('sales')) {
            return DB::table('sales')->where('customer_id', $customer->id)->exists();
        }

        return false;
    }

    public function hasTransactionReferences(Customer $customer): bool
    {
        return $this->hasSalesReferences($customer);
    }
}
