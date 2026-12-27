<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePurchaseRequest;
use App\Http\Requests\UpdatePurchaseRequest;
use App\Interfaces\PurchaseInterface;
use App\Services\PurchasePaymentService;
use App\Services\PurchaseService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class PurchaseController extends Controller
{
    public function __construct(
        protected PurchaseInterface $purchaseRepository,
        protected PurchaseService $purchaseService,
        protected PurchasePaymentService $purchasePaymentService,
    ) {}

    public function getAllPurchases(Request $request): mixed
    {
        return $this->purchaseRepository->purchaseAll($request);
    }

    public function addPurchase(StorePurchaseRequest $request): JsonResponse
    {
        try {
            $purchase = $this->purchaseService->createPurchase($request->validated(), $request->user());

            return response()->json([
                'status' => true,
                'message' => 'Purchase created successfully.',
                'purchase' => $purchase,
            ], 201);
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            Log::error('Purchase creation failed', ['error' => $exception->getMessage()]);

            return response()->json([
                'status' => false,
                'message' => 'Something went wrong while creating the purchase.',
            ], 500);
        }
    }

    public function viewPurchase(Request $request, int $id): JsonResponse
    {
        $purchase = $this->purchaseRepository->findByIdOrFail($id);
        $this->assertBranchAccess($request, $purchase->branch_id);

        $canAddPayment = $purchase->isEditable()
            && (float) $purchase->balance_amount > 0;

        return response()->json([
            'id' => $purchase->id,
            'purchase_number' => $purchase->purchase_number,
            'supplier_invoice_number' => $purchase->supplier_invoice_number,
            'supplier_id' => $purchase->supplier_id,
            'supplier_name' => $purchase->supplier?->name,
            'branch_id' => $purchase->branch_id,
            'branch_name' => $purchase->branch?->name,
            'user_name' => $purchase->user?->name,
            'status' => $purchase->status,
            'purchase_date' => $purchase->purchase_date?->format('Y-m-d'),
            'purchase_date_display' => $purchase->purchase_date?->format('d M Y'),
            'due_date' => $purchase->due_date?->format('Y-m-d'),
            'due_date_display' => $purchase->due_date?->format('d M Y'),
            'subtotal' => (string) $purchase->subtotal,
            'discount_amount' => (string) $purchase->discount_amount,
            'tax_amount' => (string) $purchase->tax_amount,
            'total_amount' => (string) $purchase->total_amount,
            'paid_amount' => (string) $purchase->paid_amount,
            'balance_amount' => (string) $purchase->balance_amount,
            'notes' => $purchase->notes,
            'received_at' => $purchase->received_at?->format('d M Y, h:i A'),
            'created_at' => $purchase->created_at?->format('d M Y, h:i A'),
            'updated_at' => $purchase->updated_at?->format('d M Y, h:i A'),
            'is_editable' => $purchase->isEditable(),
            'can_add_payment' => $canAddPayment,
            'payment_methods' => $this->purchasePaymentService->paymentMethods(),
            'items' => $purchase->items->map(fn ($item) => $this->transformItem($item))->values(),
        ]);
    }

    public function editPurchase(Request $request, int $id): JsonResponse
    {
        $purchase = $this->purchaseRepository->findByIdOrFail($id);
        $this->assertBranchAccess($request, $purchase->branch_id);

        return response()->json([
            'id' => $purchase->id,
            'purchase_number' => $purchase->purchase_number,
            'supplier_invoice_number' => $purchase->supplier_invoice_number,
            'supplier_id' => $purchase->supplier_id,
            'branch_id' => $purchase->branch_id,
            'status' => $purchase->status,
            'purchase_date' => $purchase->purchase_date?->format('Y-m-d'),
            'due_date' => $purchase->due_date?->format('Y-m-d'),
            'subtotal' => (string) $purchase->subtotal,
            'discount_amount' => (string) $purchase->discount_amount,
            'tax_amount' => (string) $purchase->tax_amount,
            'total_amount' => (string) $purchase->total_amount,
            'paid_amount' => (string) $purchase->paid_amount,
            'balance_amount' => (string) $purchase->balance_amount,
            'notes' => $purchase->notes,
            'is_editable' => $purchase->isEditable(),
            'items' => $purchase->items->map(fn ($item) => $this->transformItem($item))->values(),
        ]);
    }

    public function updatePurchase(UpdatePurchaseRequest $request, int $id): JsonResponse
    {
        try {
            $purchase = $this->purchaseService->updatePurchase($id, $request->validated(), $request->user());

            return response()->json([
                'status' => true,
                'message' => 'Purchase updated successfully.',
                'purchase' => $purchase,
            ]);
        } catch (ModelNotFoundException) {
            return response()->json([
                'status' => false,
                'message' => 'Purchase not found.',
            ], 404);
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (RuntimeException $exception) {
            if ($exception instanceof HttpExceptionInterface) {
                throw $exception;
            }

            return response()->json([
                'status' => false,
                'message' => $exception->getMessage(),
            ], 409);
        } catch (\Throwable $exception) {
            Log::error('Purchase update failed', ['error' => $exception->getMessage()]);

            return response()->json([
                'status' => false,
                'message' => 'Something went wrong while updating the purchase.',
            ], 500);
        }
    }

    public function deletePurchase(Request $request, int $id): JsonResponse
    {
        $purchase = $this->purchaseRepository->findByIdOrFail($id);
        $this->assertBranchAccess($request, $purchase->branch_id);

        try {
            $this->purchaseService->deletePurchase($id, $request->user());

            return response()->json([
                'status' => true,
                'message' => 'Purchase deleted successfully.',
            ]);
        } catch (ModelNotFoundException) {
            return response()->json([
                'status' => false,
                'message' => 'Purchase not found.',
            ], 404);
        } catch (RuntimeException $exception) {
            if ($exception instanceof HttpExceptionInterface) {
                throw $exception;
            }

            return response()->json([
                'status' => false,
                'message' => $exception->getMessage(),
            ], 409);
        } catch (\Throwable $exception) {
            Log::error('Purchase deletion failed', ['error' => $exception->getMessage()]);

            return response()->json([
                'status' => false,
                'message' => 'Something went wrong while deleting the purchase.',
            ], 500);
        }
    }

    /** @return array<string, mixed> */
    private function transformItem($item): array
    {
        $gross = round(((float) $item->quantity) * ((float) $item->unit_cost), 2);

        return [
            'id' => $item->id,
            'product_id' => $item->product_id,
            'product_name' => $item->product?->name,
            'product_sku' => $item->product?->sku,
            'product_unit' => $item->product?->unit?->short_name ?? $item->product?->unit?->name,
            'produt_batch_id' => $item->produt_batch_id,
            'batch_id' => $item->produt_batch_id,
            'batch_number' => $item->batch?->batch_number,
            'batch_expiry_date' => $item->batch?->expiry_date?->format('Y-m-d'),
            'quantity' => (string) $item->quantity,
            'received_quantity' => (string) $item->received_quantity,
            'unit_cost' => (string) $item->unit_cost,
            'discount_amount' => (string) $item->discount_amount,
            'tax_amount' => (string) $item->tax_amount,
            'gross_amount' => number_format($gross, 2, '.', ''),
            'line_total' => (string) $item->line_total,
        ];
    }

    private function assertBranchAccess(Request $request, int $branchId): void
    {
        $user = $request->user();
        if (! $user) {
            abort(403);
        }

        $hasAccess = $user->branches()->whereKey($branchId)->exists();
        if (! $hasAccess) {
            abort(403, 'You do not have access to this purchase.');
        }
    }
}
