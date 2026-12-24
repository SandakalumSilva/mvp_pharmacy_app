<?php

namespace App\Services;

use App\Interfaces\ProductInterface;
use App\Models\Product;
use App\Models\User;
use App\Traits\RecordsActivity;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ProductService
{
    use RecordsActivity;

    public function __construct(private readonly ProductInterface $products) {}

    /** @param array<string, mixed> $data */
    public function createProduct(array $data, ?User $actor = null): Product
    {
        return DB::transaction(function () use ($data, $actor) {
            $payload = [
                'category_id' => $data['category_id'] ?? null,
                'unit_id' => $data['unit_id'] ?? null,
                'name' => $data['name'],
                'generic_name' => $data['generic_name'] ?? null,
                'brand_name' => $data['brand_name'] ?? null,
                'sku' => $data['sku'],
                'barcode' => ! empty($data['barcode']) ? $data['barcode'] : null,
                'prescription_required' => (bool) ($data['prescription_required'] ?? false),
                'reorder_level' => $data['reorder_level'] ?? 0,
                'is_active' => array_key_exists('is_active', $data) ? (bool) $data['is_active'] : true,
            ];

            $autoGenerateBarcode = empty($payload['barcode']);
            $collisionAttempts = 0;

            while (true) {
                if ($autoGenerateBarcode) {
                    $payload['barcode'] = $this->generateUniqueBarcode();
                }

                try {
                    $product = $this->products->create($payload);
                    break;
                } catch (QueryException $exception) {
                    if ($autoGenerateBarcode
                        && $this->isBarcodeDuplicateException($exception)
                        && ++$collisionAttempts < 5) {
                        continue;
                    }

                    throw $exception;
                }
            }

            $this->logActivity('created', "Created product {$product->name}.", [
                'product_id' => $product->id,
                'sku' => $product->sku,
            ], $product, $actor);

            return $product->load(['category:id,name', 'unit:id,name']);
        });
    }

    /** @param array<string, mixed> $data */
    public function updateProduct(int $id, array $data, ?User $actor = null): Product
    {
        return DB::transaction(function () use ($id, $data, $actor) {
            $product = $this->products->findByIdOrFail($id);
            $originalActive = $product->is_active;

            $payload = [];
            foreach (['category_id', 'unit_id', 'name', 'generic_name', 'brand_name', 'sku', 'reorder_level'] as $field) {
                if (array_key_exists($field, $data)) {
                    $payload[$field] = $data[$field];
                }
            }

            // Never overwrite an existing SKU or manufacturer barcode with an empty value.
            if (isset($payload['sku']) && $payload['sku'] === '') {
                unset($payload['sku']);
            }

            if (array_key_exists('prescription_required', $data)) {
                $payload['prescription_required'] = (bool) $data['prescription_required'];
            }

            if (array_key_exists('is_active', $data)) {
                $payload['is_active'] = (bool) $data['is_active'];
            }

            if (! empty($data['barcode'])) {
                $payload['barcode'] = $data['barcode'];
            }

            $autoGenerateBarcode = $product->barcode === null && empty($data['barcode']);
            $collisionAttempts = 0;

            while (true) {
                if ($autoGenerateBarcode) {
                    $payload['barcode'] = $this->generateUniqueBarcode();
                }

                try {
                    $product = $this->products->update($product, $payload);
                    break;
                } catch (QueryException $exception) {
                    if ($autoGenerateBarcode
                        && $this->isBarcodeDuplicateException($exception)
                        && ++$collisionAttempts < 5) {
                        continue;
                    }

                    throw $exception;
                }
            }

            if ($originalActive !== $product->is_active) {
                $this->logActivity(
                    $product->is_active ? 'activated' : 'deactivated',
                    ($product->is_active ? 'Activated' : 'Deactivated')." product {$product->name}.",
                    ['product_id' => $product->id, 'is_active' => $product->is_active],
                    $product,
                    $actor
                );
            } else {
                $this->logActivity('updated', "Updated product {$product->name}.", [
                    'product_id' => $product->id,
                    'sku' => $product->sku,
                ], $product, $actor);
            }

            return $product;
        });
    }

    public function changeStatus(int $id, bool $isActive, ?User $actor = null): Product
    {
        return DB::transaction(function () use ($id, $isActive, $actor) {
            $product = $this->products->findByIdOrFail($id);

            if ($product->is_active === $isActive) {
                return $product;
            }

            $product = $this->products->update($product, ['is_active' => $isActive]);

            $this->logActivity(
                $isActive ? 'activated' : 'deactivated',
                ($isActive ? 'Activated' : 'Deactivated')." product {$product->name}.",
                ['product_id' => $product->id, 'is_active' => $isActive],
                $product,
                $actor
            );

            return $product;
        });
    }

    public function deleteProduct(int $id, ?User $actor = null): void
    {
        DB::transaction(function () use ($id, $actor) {
            $product = $this->products->findByIdOrFail($id);

            if ($this->products->hasBusinessReferences($product)) {
                throw new RuntimeException(
                    'This product is already used in purchase, sale, batch, or inventory records and cannot be deleted. Please deactivate it instead.'
                );
            }

            try {
                $this->logActivity('deleted', "Deleted product {$product->name}.", [
                    'product_id' => $product->id,
                    'sku' => $product->sku,
                ], $product, $actor);

                $this->products->delete($product);
            } catch (QueryException $exception) {
                throw new RuntimeException(
                    'This product is referenced by existing records and cannot be deleted. Please deactivate it instead.',
                    0,
                    $exception
                );
            }
        });
    }

    /**
     * Render a Code 128 PNG data URI for the read-only view modal.
     * Returns null when a manually entered barcode is not Code 128 compatible.
     */
    public function barcodeImage(?string $barcode): ?string
    {
        if (empty($barcode)) {
            return null;
        }

        try {
            $png = app('DNS1D')->getBarcodePNG(
                $barcode,
                'C128',
                2,
                60,
                [0, 0, 0],
                true,
                [255, 255, 255]
            );

            return 'data:image/png;base64,'.$png;
        } catch (\Throwable) {
            return null;
        }
    }

    private function generateUniqueBarcode(): string
    {
        for ($attempt = 0; $attempt < 20; $attempt++) {
            // 12-digit numeric Code 128 value reserved for internally generated barcodes.
            $barcode = '99'.str_pad((string) random_int(0, 9999999999), 10, '0', STR_PAD_LEFT);

            if (! $this->products->barcodeExists($barcode)) {
                return $barcode;
            }
        }

        throw new RuntimeException('Unable to generate a unique barcode. Please try again.');
    }

    private function isBarcodeDuplicateException(QueryException $exception): bool
    {
        $sqlState = $exception->errorInfo[0] ?? null;
        $driverCode = $exception->errorInfo[1] ?? null;
        $message = strtolower($exception->getMessage());

        $isUniqueViolation = $sqlState === '23000'
            || $sqlState === '23505'
            || $driverCode === 1062
            || str_contains($message, 'unique constraint failed')
            || str_contains($message, 'duplicate entry');

        return $isUniqueViolation && str_contains($message, 'barcode');
    }

    /** @param array<string, mixed> $properties */
    private function logActivity(
        string $event,
        string $description,
        array $properties,
        Product $subject,
        ?User $actor
    ): void {
        $actor = $actor ?? Auth::user();

        if (! $actor instanceof User) {
            return;
        }

        $this->recordActivity($actor, 'products', $event, $description, $properties, $subject);
    }
}
