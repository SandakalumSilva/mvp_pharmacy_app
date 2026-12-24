<?php

namespace App\Services;

use App\Interfaces\SupplierInterface;
use App\Models\Supplier;
use App\Models\User;
use App\Traits\RecordsActivity;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class SupplierService
{
    use RecordsActivity;

    private const PURCHASE_REFERENCE_MESSAGE = 'This supplier is associated with existing purchase records. Deactivate the supplier instead of deleting it.';

    public function __construct(private readonly SupplierInterface $suppliers) {}

    /** @param array<string, mixed> $data */
    public function createSupplier(array $data, ?User $actor = null): Supplier
    {
        return DB::transaction(function () use ($data, $actor) {
            $supplier = $this->suppliers->create($this->buildPayload($data, true));

            $this->logActivity('created', "Created supplier {$supplier->name}.", [
                'supplier_id' => $supplier->id,
                'name' => $supplier->name,
            ], $supplier, $actor);

            return $supplier;
        });
    }

    /** @param array<string, mixed> $data */
    public function updateSupplier(int $id, array $data, ?User $actor = null): Supplier
    {
        return DB::transaction(function () use ($id, $data, $actor) {
            $supplier = $this->suppliers->findByIdOrFail($id);
            $originalActive = $supplier->is_active;

            $supplier = $this->suppliers->update($supplier, $this->buildPayload($data, false));

            if ($originalActive !== $supplier->is_active) {
                $this->logActivity(
                    $supplier->is_active ? 'activated' : 'deactivated',
                    ($supplier->is_active ? 'Activated' : 'Deactivated')." supplier {$supplier->name}.",
                    ['supplier_id' => $supplier->id, 'is_active' => $supplier->is_active],
                    $supplier,
                    $actor
                );
            } else {
                $this->logActivity('updated', "Updated supplier {$supplier->name}.", [
                    'supplier_id' => $supplier->id,
                    'name' => $supplier->name,
                ], $supplier, $actor);
            }

            return $supplier;
        });
    }

    public function changeStatus(int $id, bool $isActive, ?User $actor = null): Supplier
    {
        return DB::transaction(function () use ($id, $isActive, $actor) {
            $supplier = $this->suppliers->findByIdOrFail($id);

            if ($supplier->is_active === $isActive) {
                return $supplier;
            }

            $supplier = $this->suppliers->update($supplier, ['is_active' => $isActive]);

            $this->logActivity(
                $isActive ? 'activated' : 'deactivated',
                ($isActive ? 'Activated' : 'Deactivated')." supplier {$supplier->name}.",
                ['supplier_id' => $supplier->id, 'is_active' => $isActive],
                $supplier,
                $actor
            );

            return $supplier;
        });
    }

    public function deleteSupplier(int $id, ?User $actor = null): void
    {
        DB::transaction(function () use ($id, $actor) {
            $supplier = $this->suppliers->findByIdOrFail($id);

            if ($this->suppliers->hasPurchaseReferences($supplier)) {
                throw new RuntimeException(self::PURCHASE_REFERENCE_MESSAGE);
            }

            try {
                $this->logActivity('deleted', "Deleted supplier {$supplier->name}.", [
                    'supplier_id' => $supplier->id,
                    'name' => $supplier->name,
                ], $supplier, $actor);

                $this->suppliers->delete($supplier);
            } catch (QueryException $exception) {
                throw new RuntimeException(self::PURCHASE_REFERENCE_MESSAGE, 0, $exception);
            }
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function buildPayload(array $data, bool $isCreate): array
    {
        $fields = [
            'name',
            'contact_person',
            'phone',
            'email',
            'address',
            'city',
            'notes',
        ];

        $payload = [];
        foreach ($fields as $field) {
            if ($isCreate || array_key_exists($field, $data)) {
                $payload[$field] = $data[$field] ?? null;
            }
        }

        if ($isCreate) {
            $payload['is_active'] = array_key_exists('is_active', $data) ? (bool) $data['is_active'] : true;
        } elseif (array_key_exists('is_active', $data)) {
            $payload['is_active'] = (bool) $data['is_active'];
        }

        return $payload;
    }

    /** @param array<string, mixed> $properties */
    private function logActivity(
        string $event,
        string $description,
        array $properties,
        Supplier $subject,
        ?User $actor
    ): void {
        $actor = $actor ?? Auth::user();

        if (! $actor instanceof User) {
            return;
        }

        $this->recordActivity($actor, 'suppliers', $event, $description, $properties, $subject);
    }
}
