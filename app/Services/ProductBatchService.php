<?php

namespace App\Services;

use App\Interfaces\ProductBatchInterface;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\User;
use App\Traits\RecordsActivity;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class ProductBatchService
{
    use RecordsActivity;

    public function __construct(private readonly ProductBatchInterface $batches) {}

    /** @param array<string, mixed> $data */
    public function createBatch(array $data, ?User $actor = null): ProductBatch
    {
        return DB::transaction(function () use ($data, $actor) {
            $this->assertProductExists((int) $data['product_id'], true);
            $this->assertUniqueBatchNumber((int) $data['product_id'], (string) $data['batch_number']);

            $batch = $this->batches->create($this->payload($data));

            $this->logActivity('created', "Created product batch {$batch->batch_number}.", [
                'product_batch_id' => $batch->id,
                'product_id' => $batch->product_id,
                'batch_number' => $batch->batch_number,
            ], $batch, $actor);

            return $batch->load(['product:id,name,sku,is_active']);
        });
    }

    /** @param array<string, mixed> $data */
    public function updateBatch(int $id, array $data, ?User $actor = null): ProductBatch
    {
        return DB::transaction(function () use ($id, $data, $actor) {
            $batch = $this->batches->findByIdOrFail($id);
            $productId = (int) $data['product_id'];
            $batchNumber = trim((string) $data['batch_number']);

            $this->assertProductExists($productId, $productId !== (int) $batch->product_id);
            $this->assertUniqueBatchNumber($productId, $batchNumber, $batch->id);

            if ($this->batches->hasTransactionReferences($batch)) {
                $this->assertHistoricalFieldsUnchanged($batch, $data, $productId, $batchNumber);
            }

            $batch = $this->batches->update($batch, $this->payload($data));

            $this->logActivity('updated', "Updated product batch {$batch->batch_number}.", [
                'product_batch_id' => $batch->id,
                'product_id' => $batch->product_id,
                'batch_number' => $batch->batch_number,
            ], $batch, $actor);

            return $batch;
        });
    }

    public function changeStatus(int $id, bool $isActive, ?User $actor = null): ProductBatch
    {
        return DB::transaction(function () use ($id, $isActive, $actor) {
            $batch = $this->batches->findByIdOrFail($id);

            if ((bool) $batch->is_active === $isActive) {
                return $batch;
            }

            $batch = $this->batches->update($batch, ['is_active' => $isActive]);

            $this->logActivity(
                $isActive ? 'activated' : 'deactivated',
                ($isActive ? 'Activated' : 'Deactivated')." product batch {$batch->batch_number}.",
                ['product_batch_id' => $batch->id, 'is_active' => $isActive],
                $batch,
                $actor
            );

            return $batch;
        });
    }

    public function deleteBatch(int $id, ?User $actor = null): void
    {
        DB::transaction(function () use ($id, $actor) {
            $batch = $this->batches->findByIdOrFail($id);

            if ($this->batches->hasTransactionReferences($batch)) {
                throw new RuntimeException('This batch is associated with existing inventory or transaction records. Deactivate the batch instead of deleting it.');
            }

            try {
                $this->logActivity('deleted', "Deleted product batch {$batch->batch_number}.", [
                    'product_batch_id' => $batch->id,
                    'product_id' => $batch->product_id,
                    'batch_number' => $batch->batch_number,
                ], $batch, $actor);

                $this->batches->delete($batch);
            } catch (QueryException $exception) {
                throw new RuntimeException('This batch is associated with existing inventory or transaction records. Deactivate the batch instead of deleting it.', 0, $exception);
            }
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function payload(array $data): array
    {
        $manufacturing = $data['manufacturing_date'] ?? null;
        $expiry = $data['expiry_date'] ?? null;

        if ($manufacturing && $expiry && $manufacturing > $expiry) {
            throw ValidationException::withMessages([
                'manufacturing_date' => 'Manufacturing date must not be later than expiry date.',
            ]);
        }

        return [
            'product_id' => (int) $data['product_id'],
            'batch_number' => trim((string) $data['batch_number']),
            'manufacturing_date' => $manufacturing ?: null,
            'expiry_date' => $expiry ?: null,
            'purchase_price' => round((float) $data['purchase_price'], 2),
            'selling_price' => round((float) $data['selling_price'], 2),
            'is_active' => array_key_exists('is_active', $data) ? (bool) $data['is_active'] : true,
        ];
    }

    private function assertUniqueBatchNumber(int $productId, string $batchNumber, ?int $ignoreId = null): void
    {
        if ($this->batches->batchNumberExistsForProduct($productId, trim($batchNumber), $ignoreId)) {
            throw ValidationException::withMessages([
                'batch_number' => 'This batch number already exists for the selected product.',
            ]);
        }
    }

    private function assertProductExists(int $productId, bool $requireActive): void
    {
        $product = Product::query()->find($productId);
        if (! $product) {
            throw ValidationException::withMessages([
                'product_id' => 'The selected product is invalid.',
            ]);
        }

        if ($requireActive && ! $product->is_active) {
            throw ValidationException::withMessages([
                'product_id' => 'The selected product must be active.',
            ]);
        }
    }

    /**
     * Prevent edits that would corrupt historical stock/purchase/sales records.
     *
     * @param  array<string, mixed>  $data
     */
    private function assertHistoricalFieldsUnchanged(ProductBatch $batch, array $data, int $productId, string $batchNumber): void
    {
        $errors = [];

        if ($productId !== (int) $batch->product_id) {
            $errors['product_id'] = 'Product cannot be changed because this batch is referenced by inventory or transaction records.';
        }

        if ($batchNumber !== (string) $batch->batch_number) {
            $errors['batch_number'] = 'Batch number cannot be changed because this batch is referenced by inventory or transaction records.';
        }

        if (round((float) $data['purchase_price'], 2) !== round((float) $batch->purchase_price, 2)) {
            $errors['purchase_price'] = 'Purchase price cannot be changed because this batch is referenced by inventory or transaction records.';
        }

        if (round((float) $data['selling_price'], 2) !== round((float) $batch->selling_price, 2)) {
            $errors['selling_price'] = 'Selling price cannot be changed because this batch is referenced by inventory or transaction records.';
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    /** @param array<string, mixed> $properties */
    private function logActivity(
        string $event,
        string $description,
        array $properties,
        ProductBatch $subject,
        ?User $actor
    ): void {
        $actor = $actor ?? Auth::user();

        if (! $actor instanceof User) {
            return;
        }

        $this->recordActivity($actor, 'product_batches', $event, $description, $properties, $subject);
    }
}
