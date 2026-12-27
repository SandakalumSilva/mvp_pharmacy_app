<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePurchaseItemRequest;
use App\Http\Requests\UpdatePurchaseItemRequest;
use App\Interfaces\PurchaseInterface;
use App\Interfaces\PurchaseItemInterface;
use App\Services\PurchaseItemService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PurchaseItemController extends Controller
{
    public function __construct(
        protected PurchaseInterface $purchaseRepository,
        protected PurchaseItemInterface $purchaseItemRepository,
        protected PurchaseItemService $purchaseItemService,
    ) {}

    public function index(Request $request, int $purchase): JsonResponse
    {
        $purchaseModel = $this->purchaseRepository->findByIdOrFail($purchase);
        $this->assertBranchAccess($request, $purchaseModel->branch_id);

        $items = $this->purchaseItemRepository->getByPurchase($purchaseModel->id)->map(fn ($item) => $this->transform($item));

        return response()->json(['data' => $items]);
    }

    public function products(Request $request): JsonResponse
    {
        $keyword = trim((string) $request->query('q', ''));
        $products = $this->purchaseItemRepository->searchProducts($keyword, 25)->map(function ($product) {
            return [
                'id' => $product->id,
                'name' => $product->name,
                'sku' => $product->sku,
                'barcode' => $product->barcode,
                'unit' => $product->unit ? [
                    'id' => $product->unit->id,
                    'name' => $product->unit->name,
                    'short_name' => $product->unit->short_name,
                ] : null,
                'label' => $product->name.($product->sku ? ' ('.$product->sku.')' : ''),
            ];
        });

        return response()->json(['data' => $products]);
    }

    public function batches(Request $request, int $product): JsonResponse
    {
        $onlySelectable = ! $request->boolean('include_all');
        $batches = $this->purchaseItemRepository->getBatchesForProduct($product, $onlySelectable)->map(function ($batch) {
            return [
                'id' => $batch->id,
                'product_id' => $batch->product_id,
                'batch_number' => $batch->batch_number,
                'expiry_date' => $batch->expiry_date?->format('Y-m-d'),
                'expiry_date_display' => $batch->expiry_date?->format('d M Y'),
                'purchase_price' => (string) $batch->purchase_price,
                'selling_price' => (string) $batch->selling_price,
                'is_active' => (bool) $batch->is_active,
            ];
        });

        return response()->json(['data' => $batches]);
    }

    // Store/update/destroy endpoints are available for granular operations if needed,
    // but primary workflow is integrated into Purchase create/update.
    public function store(StorePurchaseItemRequest $request, int $purchase): JsonResponse
    {
        $purchaseModel = $this->purchaseRepository->findByIdOrFail($purchase);
        $this->assertBranchAccess($request, $purchaseModel->branch_id);
        abort(501, 'Use purchase update/create workflow for item management.');
    }

    public function update(UpdatePurchaseItemRequest $request, int $purchase, int $item): JsonResponse
    {
        $purchaseModel = $this->purchaseRepository->findByIdOrFail($purchase);
        $this->assertBranchAccess($request, $purchaseModel->branch_id);
        abort(501, 'Use purchase update workflow for item management.');
    }

    public function destroy(Request $request, int $purchase, int $item): JsonResponse
    {
        $purchaseModel = $this->purchaseRepository->findByIdOrFail($purchase);
        $this->assertBranchAccess($request, $purchaseModel->branch_id);
        abort(501, 'Use purchase update workflow for item management.');
    }

    /** @return array<string, mixed> */
    private function transform($item): array
    {
        $gross = round(((float) $item->quantity) * ((float) $item->unit_cost), 2);

        return [
            'id' => $item->id,
            'purchase_id' => $item->purchase_id,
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
