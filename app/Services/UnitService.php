<?php

namespace App\Services;

use App\Interfaces\UnitInterface;
use App\Models\Unit;
use App\Models\User;
use App\Traits\RecordsActivity;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class UnitService
{
    use RecordsActivity;

    public function __construct(private readonly UnitInterface $units) {}

    /** @param array<string, mixed> $data */
    public function createUnit(array $data, ?User $actor = null): Unit
    {
        return DB::transaction(function () use ($data, $actor) {
            $unit = $this->units->create([
                'name' => $data['name'],
                'short_name' => $data['short_name'],
                'is_active' => array_key_exists('is_active', $data) ? (bool) $data['is_active'] : true,
            ]);

            $this->logActivity('created', "Created unit {$unit->name}.", [
                'unit_id' => $unit->id,
                'name' => $unit->name,
            ], $unit, $actor);

            return $unit;
        });
    }

    /** @param array<string, mixed> $data */
    public function updateUnit(int $id, array $data, ?User $actor = null): Unit
    {
        return DB::transaction(function () use ($id, $data, $actor) {
            $unit = $this->units->findByIdOrFail($id);
            $originalActive = $unit->is_active;

            $payload = [];
            foreach (['name', 'short_name'] as $field) {
                if (array_key_exists($field, $data)) {
                    $payload[$field] = $data[$field];
                }
            }

            if (array_key_exists('is_active', $data)) {
                $payload['is_active'] = (bool) $data['is_active'];
            }

            $unit = $this->units->update($unit, $payload);

            if ($originalActive !== $unit->is_active) {
                $this->logActivity(
                    $unit->is_active ? 'activated' : 'deactivated',
                    ($unit->is_active ? 'Activated' : 'Deactivated')." unit {$unit->name}.",
                    ['unit_id' => $unit->id, 'is_active' => $unit->is_active],
                    $unit,
                    $actor
                );
            } else {
                $this->logActivity('updated', "Updated unit {$unit->name}.", [
                    'unit_id' => $unit->id,
                    'name' => $unit->name,
                ], $unit, $actor);
            }

            return $unit;
        });
    }

    public function changeStatus(int $id, bool $isActive, ?User $actor = null): Unit
    {
        return DB::transaction(function () use ($id, $isActive, $actor) {
            $unit = $this->units->findByIdOrFail($id);

            if ($unit->is_active === $isActive) {
                return $unit;
            }

            $unit = $this->units->update($unit, ['is_active' => $isActive]);

            $this->logActivity(
                $isActive ? 'activated' : 'deactivated',
                ($isActive ? 'Activated' : 'Deactivated')." unit {$unit->name}.",
                ['unit_id' => $unit->id, 'is_active' => $isActive],
                $unit,
                $actor
            );

            return $unit;
        });
    }

    public function deleteUnit(int $id, ?User $actor = null): void
    {
        DB::transaction(function () use ($id, $actor) {
            $unit = $this->units->findByIdOrFail($id);

            if ($this->units->isUsedByProducts($unit)) {
                throw new RuntimeException(
                    'This unit is currently assigned to one or more products. Deactivate the unit instead of deleting it.'
                );
            }

            try {
                $this->logActivity('deleted', "Deleted unit {$unit->name}.", [
                    'unit_id' => $unit->id,
                    'name' => $unit->name,
                ], $unit, $actor);

                $this->units->delete($unit);
            } catch (QueryException $exception) {
                throw new RuntimeException(
                    'This unit is currently assigned to one or more products. Deactivate the unit instead of deleting it.',
                    0,
                    $exception
                );
            }
        });
    }

    /** @param array<string, mixed> $properties */
    private function logActivity(
        string $event,
        string $description,
        array $properties,
        Unit $subject,
        ?User $actor
    ): void {
        $actor = $actor ?? Auth::user();

        if (! $actor instanceof User) {
            return;
        }

        $this->recordActivity($actor, 'units', $event, $description, $properties, $subject);
    }
}
