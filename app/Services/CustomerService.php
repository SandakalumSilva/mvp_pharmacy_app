<?php

namespace App\Services;

use App\Interfaces\CustomerInterface;
use App\Models\Customer;
use App\Models\User;
use App\Traits\RecordsActivity;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CustomerService
{
    use RecordsActivity;

    private const WALK_IN_DELETE_MESSAGE = 'The Walk-in Customer is a default POS customer and cannot be deleted.';

    private const WALK_IN_STATUS_MESSAGE = 'The Walk-in Customer must remain active for POS sales.';

    private const SALES_REFERENCE_MESSAGE = 'This customer is associated with existing sales records. Deactivate the customer instead of deleting it.';

    public function __construct(private readonly CustomerInterface $customers) {}

    /** @param array<string, mixed> $data */
    public function createCustomer(array $data, ?User $actor = null): Customer
    {
        return DB::transaction(function () use ($data, $actor) {
            $customer = $this->customers->create($this->buildPayload($data, true));

            $this->logActivity('created', "Created customer {$customer->name}.", [
                'customer_id' => $customer->id,
                'name' => $customer->name,
            ], $customer, $actor);

            return $customer;
        });
    }

    /** @param array<string, mixed> $data */
    public function updateCustomer(int $id, array $data, ?User $actor = null): Customer
    {
        return DB::transaction(function () use ($id, $data, $actor) {
            $customer = $this->customers->findByIdOrFail($id);
            $originalActive = $customer->is_active;

            $payload = $this->buildPayload($data, false);

            if ($this->isWalkInCustomer($customer)) {
                $payload['name'] = Customer::WALK_IN_NAME;
                $payload['is_active'] = true;
            }

            $customer = $this->customers->update($customer, $payload);

            if ($originalActive !== $customer->is_active) {
                $this->logActivity(
                    $customer->is_active ? 'activated' : 'deactivated',
                    ($customer->is_active ? 'Activated' : 'Deactivated')." customer {$customer->name}.",
                    ['customer_id' => $customer->id, 'is_active' => $customer->is_active],
                    $customer,
                    $actor
                );
            } else {
                $this->logActivity('updated', "Updated customer {$customer->name}.", [
                    'customer_id' => $customer->id,
                    'name' => $customer->name,
                ], $customer, $actor);
            }

            return $customer;
        });
    }

    public function changeStatus(int $id, bool $isActive, ?User $actor = null): Customer
    {
        return DB::transaction(function () use ($id, $isActive, $actor) {
            $customer = $this->customers->findByIdOrFail($id);

            if ($this->isWalkInCustomer($customer) && ! $isActive) {
                throw new RuntimeException(self::WALK_IN_STATUS_MESSAGE);
            }

            if ($customer->is_active === $isActive) {
                return $customer;
            }

            $customer = $this->customers->update($customer, ['is_active' => $isActive]);

            $this->logActivity(
                $isActive ? 'activated' : 'deactivated',
                ($isActive ? 'Activated' : 'Deactivated')." customer {$customer->name}.",
                ['customer_id' => $customer->id, 'is_active' => $isActive],
                $customer,
                $actor
            );

            return $customer;
        });
    }

    public function deleteCustomer(int $id, ?User $actor = null): void
    {
        DB::transaction(function () use ($id, $actor) {
            $customer = $this->customers->findByIdOrFail($id);

            if ($this->isWalkInCustomer($customer)) {
                throw new RuntimeException(self::WALK_IN_DELETE_MESSAGE);
            }

            if ($this->customers->hasTransactionReferences($customer)) {
                throw new RuntimeException(self::SALES_REFERENCE_MESSAGE);
            }

            try {
                $this->logActivity('deleted', "Deleted customer {$customer->name}.", [
                    'customer_id' => $customer->id,
                    'name' => $customer->name,
                ], $customer, $actor);

                $this->customers->delete($customer);
            } catch (QueryException $exception) {
                throw new RuntimeException(self::SALES_REFERENCE_MESSAGE, 0, $exception);
            }
        });
    }

    public function getWalkInCustomer(): ?Customer
    {
        return $this->customers->findWalkInCustomer();
    }

    public function isWalkInCustomer(Customer $customer): bool
    {
        return $customer->isWalkIn();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function buildPayload(array $data, bool $isCreate): array
    {
        $fields = [
            'name',
            'phone',
            'email',
            'date_of_birth',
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
        Customer $subject,
        ?User $actor
    ): void {
        $actor = $actor ?? Auth::user();

        if (! $actor instanceof User) {
            return;
        }

        $this->recordActivity($actor, 'customers', $event, $description, $properties, $subject);
    }
}
