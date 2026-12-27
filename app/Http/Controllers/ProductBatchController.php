<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProductBatchRequest;
use App\Http\Requests\UpdateProductBatchRequest;
use App\Interfaces\ProductBatchInterface;
use App\Services\ProductBatchService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class ProductBatchController extends Controller
{
    public function __construct(
        protected ProductBatchInterface $batchRepository,
        protected ProductBatchService $batchService,
    ) {}

    public function getAllBatches(Request $request): mixed
    {
        return $this->batchRepository->batchAll($request);
    }

    public function getAvailableProducts(): JsonResponse
    {
        return response()->json($this->batchRepository->getActiveProducts());
    }

    public function addBatch(StoreProductBatchRequest $request): JsonResponse
    {
        try {
            $batch = $this->batchService->createBatch($request->validated(), $request->user());

            return response()->json([
                'status' => true,
                'message' => 'Product batch created successfully.',
                'batch' => $batch,
            ], 201);
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            Log::error('Product batch creation failed', ['error' => $exception->getMessage()]);

            return response()->json([
                'status' => false,
                'message' => 'Something went wrong while creating the product batch.',
            ], 500);
        }
    }

    public function viewBatch(int $id): JsonResponse
    {
        $batch = $this->batchRepository->findByIdOrFail($id);
        [$expiryLabel] = $this->expiryStatus($batch->expiry_date);

        return response()->json([
            'id' => $batch->id,
            'product_id' => $batch->product_id,
            'product_name' => $batch->product?->name,
            'product_sku' => $batch->product?->sku,
            'batch_number' => $batch->batch_number,
            'manufacturing_date' => $batch->manufacturing_date?->format('Y-m-d'),
            'manufacturing_date_display' => $batch->manufacturing_date?->format('d M Y'),
            'expiry_date' => $batch->expiry_date?->format('Y-m-d'),
            'expiry_date_display' => $batch->expiry_date?->format('d M Y'),
            'purchase_price' => (string) $batch->purchase_price,
            'selling_price' => (string) $batch->selling_price,
            'is_active' => (bool) $batch->is_active,
            'expiry_status' => $expiryLabel,
            'created_at' => $batch->created_at?->format('d M Y, h:i A'),
            'updated_at' => $batch->updated_at?->format('d M Y, h:i A'),
        ]);
    }

    public function editBatch(int $id): JsonResponse
    {
        $batch = $this->batchRepository->findByIdOrFail($id);

        return response()->json([
            'id' => $batch->id,
            'product_id' => $batch->product_id,
            'batch_number' => $batch->batch_number,
            'manufacturing_date' => $batch->manufacturing_date?->format('Y-m-d'),
            'expiry_date' => $batch->expiry_date?->format('Y-m-d'),
            'purchase_price' => (string) $batch->purchase_price,
            'selling_price' => (string) $batch->selling_price,
            'is_active' => (bool) $batch->is_active,
        ]);
    }

    public function updateBatch(UpdateProductBatchRequest $request, int $id): JsonResponse
    {
        try {
            $batch = $this->batchService->updateBatch($id, $request->validated(), $request->user());

            return response()->json([
                'status' => true,
                'message' => 'Product batch updated successfully.',
                'batch' => $batch,
            ]);
        } catch (ModelNotFoundException) {
            return response()->json([
                'status' => false,
                'message' => 'Product batch not found.',
            ], 404);
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            Log::error('Product batch update failed', ['error' => $exception->getMessage()]);

            return response()->json([
                'status' => false,
                'message' => 'Something went wrong while updating the product batch.',
            ], 500);
        }
    }

    public function updateBatchStatus(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        try {
            $batch = $this->batchService->changeStatus($id, (bool) $validated['is_active'], $request->user());

            return response()->json([
                'status' => true,
                'message' => $batch->is_active ? 'Product batch activated successfully.' : 'Product batch deactivated successfully.',
                'is_active' => $batch->is_active,
            ]);
        } catch (ModelNotFoundException) {
            return response()->json([
                'status' => false,
                'message' => 'Product batch not found.',
            ], 404);
        }
    }

    public function deleteBatch(Request $request, int $id): JsonResponse
    {
        try {
            $this->batchService->deleteBatch($id, $request->user());

            return response()->json([
                'status' => true,
                'message' => 'Product batch deleted successfully.',
            ]);
        } catch (ModelNotFoundException) {
            return response()->json([
                'status' => false,
                'message' => 'Product batch not found.',
            ], 404);
        } catch (RuntimeException $exception) {
            return response()->json([
                'status' => false,
                'message' => $exception->getMessage(),
            ], 409);
        } catch (\Throwable $exception) {
            Log::error('Product batch deletion failed', ['error' => $exception->getMessage()]);

            return response()->json([
                'status' => false,
                'message' => 'Something went wrong while deleting the product batch.',
            ], 500);
        }
    }

    /** @return array{0:string} */
    private function expiryStatus($expiryDate): array
    {
        if ($expiryDate === null) {
            return ['No Expiry Date'];
        }

        $today = now()->startOfDay();
        $expiry = $expiryDate->copy()->startOfDay();

        if ($expiry->lt($today)) {
            return ['Expired'];
        }

        if ($expiry->lte($today->copy()->addDays(90))) {
            return ['Expiring Soon'];
        }

        return ['Valid'];
    }
}
