<?php

namespace App\Services;

use App\Interfaces\PurchaseItemInterface;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\User;
use App\Traits\RecordsActivity;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class PurchaseItemService
{
    use RecordsActivity;

    public function __construct(private readonly PurchaseItemInterface $items) {}

    /**
     * Sync purchase items for a purchase (create/update/delete eligible items) and return totals.
     *
     * @param  array<int, array<string, mixed>>  $itemsInput
     * @return array{subtotal:float,discount_amount:float,tax_amount:float,total_amount:float}
     */
    public function syncItems(Purchase $purchase, array $itemsInput, User $actor): array
    {
        $existing = $purchase->items()->get()->keyBy('id');
        $seenIds = [];

        foreach ($itemsInput as $index => $row) {
            $payload = $this->normalizeRow($row, $index);
            $itemId = isset($row['id']) && is_numeric($row['id']) ? (int) $row['id'] : null;
            $this->assertProductAndBatch($payload['product_id'], $payload['produt_batch_id'], $index);

            if ($itemId !== null && $existing->has($itemId)) {
                /** @var PurchaseItem $item */
                $item = $existing->get($itemId);
                $seenIds[] = $itemId;

                $this->assertEditableItem($purchase, $item, $payload, $index);

                $updated = $this->items->update($item, $payload + ['purchase_id' => $purchase->id]);
                $this->log('updated', "Updated purchase item #{$updated->id} for purchase {$purchase->purchase_number}.", [
                    'purchase_id' => $purchase->id,
                    'purchase_item_id' => $updated->id,
                ], $updated, $actor);
            } else {
                // New items always start with received_quantity = 0 (no receiving workflow in this module).
                $payload['received_quantity'] = 0.000;
                $created = $this->items->create($payload + ['purchase_id' => $purchase->id]);
                $seenIds[] = $created->id;
                $this->log('created', "Added purchase item #{$created->id} to purchase {$purchase->purchase_number}.", [
                    'purchase_id' => $purchase->id,
                    'purchase_item_id' => $created->id,
                ], $created, $actor);
            }
        }

        // Delete removed items only when eligible.
        foreach ($existing as $itemId => $item) {
            if (in_array((int) $itemId, $seenIds, true)) {
                continue;
            }

            if ($this->items->hasTransactionReferences($item) || (float) $item->received_quantity > 0) {
                throw ValidationException::withMessages([
                    'items' => 'One or more removed items have received/transaction history and cannot be deleted.',
                ]);
            }

            try {
                $this->log('deleted', "Removed purchase item #{$item->id} from purchase {$purchase->purchase_number}.", [
                    'purchase_id' => $purchase->id,
                    'purchase_item_id' => $item->id,
                ], $item, $actor);
                $this->items->delete($item);
            } catch (QueryException $exception) {
                throw new RuntimeException('This purchase item has transaction references and cannot be deleted.', 0, $exception);
            }
        }

        return $this->calculateTotals($purchase->id);
    }

    /** @return array{subtotal:float,discount_amount:float,tax_amount:float,total_amount:float} */
    public function calculateTotals(int $purchaseId): array
    {
        $items = PurchaseItem::query()->where('purchase_id', $purchaseId)->get(['quantity', 'unit_cost', 'discount_amount', 'tax_amount']);

        $subtotal = 0.0;
        $discount = 0.0;
        $tax = 0.0;

        foreach ($items as $item) {
            $gross = round(((float) $item->quantity) * ((float) $item->unit_cost), 2);
            $subtotal = round($subtotal + $gross, 2);
            $discount = round($discount + (float) $item->discount_amount, 2);
            $tax = round($tax + (float) $item->tax_amount, 2);
        }

        $total = round($subtotal - $discount + $tax, 2);

        return [
            'subtotal' => $subtotal,
            'discount_amount' => $discount,
            'tax_amount' => $tax,
            'total_amount' => $total,
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    public function normalizeRow(array $row, int $index): array
    {
        $quantity = $this->dec($row['quantity'] ?? null, 3);
        $unitCost = $this->dec($row['unit_cost'] ?? null, 2);
        $discount = $this->dec($row['discount_amount'] ?? 0, 2);
        $tax = $this->dec($row['tax_amount'] ?? 0, 2);

        if ($quantity === null || $quantity <= 0) {
            throw ValidationException::withMessages(["items.$index.quantity" => 'Quantity must be greater than zero.']);
        }
        if ($unitCost === null || $unitCost < 0) {
            throw ValidationException::withMessages(["items.$index.unit_cost" => 'Unit cost must be zero or greater.']);
        }
        if ($discount < 0) {
            throw ValidationException::withMessages(["items.$index.discount_amount" => 'Discount amount cannot be negative.']);
        }
        if ($tax < 0) {
            throw ValidationException::withMessages(["items.$index.tax_amount" => 'Tax amount cannot be negative.']);
        }

        $gross = round($quantity * $unitCost, 2);
        if ($discount > $gross) {
            throw ValidationException::withMessages(["items.$index.discount_amount" => 'Discount cannot exceed the gross amount.']);
        }

        $lineTotal = round($gross - $discount + $tax, 2);
        if ($lineTotal < 0) {
            throw ValidationException::withMessages(["items.$index.line_total" => 'Line total cannot be negative.']);
        }

        $batchId = isset($row['produt_batch_id']) && $row['produt_batch_id'] !== '' ? (int) $row['produt_batch_id'] : null;
        if ($batchId === null && isset($row['batch_id']) && $row['batch_id'] !== '') {
            $batchId = (int) $row['batch_id'];
        }

        return [
            'product_id' => (int) ($row['product_id'] ?? 0),
            'produt_batch_id' => $batchId,
            'quantity' => $quantity,
            'unit_cost' => $unitCost,
            'discount_amount' => $discount,
            'tax_amount' => $tax,
            'line_total' => $lineTotal,
        ];
    }

    private function assertProductAndBatch(int $productId, ?int $batchId, int $index): void
    {
        $product = Product::query()->find($productId);
        if (! $product) {
            throw ValidationException::withMessages(["items.$index.product_id" => 'The selected product is invalid.']);
        }

        if ($batchId === null) {
            return;
        }

        $batch = ProductBatch::query()->find($batchId);
        if (! $batch) {
            throw ValidationException::withMessages(["items.$index.produt_batch_id" => 'The selected batch is invalid.']);
        }

        if ((int) $batch->product_id !== $productId) {
            throw ValidationException::withMessages(["items.$index.produt_batch_id" => 'The selected batch does not belong to the selected product.']);
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function assertEditableItem(Purchase $purchase, PurchaseItem $item, array $payload, int $index): void
    {
        if ((int) $item->purchase_id !== (int) $purchase->id) {
            throw ValidationException::withMessages(["items.$index.id" => 'Invalid purchase item.']);
        }

        $received = (float) $item->received_quantity;
        if ($received > 0 && (
            (int) $item->product_id !== (int) $payload['product_id']
            || (int) ($item->produt_batch_id ?? 0) !== (int) ($payload['produt_batch_id'] ?? 0)
        )) {
            throw ValidationException::withMessages([
                "items.$index.product_id" => 'Product/batch cannot be changed for an item that has received quantity.',
            ]);
        }

        if ((float) $payload['quantity'] < $received) {
            throw ValidationException::withMessages([
                "items.$index.quantity" => 'Ordered quantity cannot be less than the quantity already received.',
            ]);
        }

        // Preserve historical received quantity; no receiving workflow here.
        // no-op
    }

    private function dec(mixed $value, int $scale): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (! is_numeric($value)) {
            return null;
        }

        return round((float) $value, $scale);
    }

    /** @param array<string, mixed> $properties */
    private function log(string $event, string $description, array $properties, PurchaseItem $subject, ?User $actor): void
    {
        $actor = $actor ?? Auth::user();
        if (! $actor instanceof User) {
            return;
        }

        $this->recordActivity($actor, 'purchase_items', $event, $description, $properties, $subject);
    }
}
