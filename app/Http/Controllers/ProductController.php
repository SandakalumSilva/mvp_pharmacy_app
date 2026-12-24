<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Interfaces\ProductInterface;
use App\Services\ProductService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class ProductController extends Controller
{
    protected $productRepository;

    public function __construct(
        ProductInterface $productRepository,
        protected ProductService $productService,
    ) {
        $this->productRepository = $productRepository;
    }

    public function getAllProducts(Request $request): mixed
    {
        return $this->productRepository->productAll($request);
    }

    public function addProduct(StoreProductRequest $request): JsonResponse
    {
        try {
            $product = $this->productService->createProduct($request->validated(), $request->user());

            return response()->json([
                'status' => true,
                'message' => 'Product created successfully.',
                'product' => $product,
            ], 201);
        } catch (\Throwable $exception) {
            Log::error('Product creation failed', ['error' => $exception->getMessage()]);

            return response()->json([
                'status' => false,
                'message' => 'Something went wrong while creating the product.',
            ], 500);
        }
    }

    public function viewProduct(int $id): JsonResponse
    {
        $product = $this->productRepository->findByIdOrFail($id);

        return response()->json([
            'id' => $product->id,
            'name' => $product->name,
            'generic_name' => $product->generic_name,
            'brand_name' => $product->brand_name,
            'sku' => $product->sku,
            'barcode' => $product->barcode,
            'barcode_image' => $this->productService->barcodeImage($product->barcode),
            'category_name' => $product->category?->name,
            'unit_name' => $product->unit?->name,
            'prescription_required' => $product->prescription_required,
            'reorder_level' => $product->reorder_level,
            'is_active' => $product->is_active,
            'created_at' => $product->created_at?->format('d M Y, h:i A'),
            'updated_at' => $product->updated_at?->format('d M Y, h:i A'),
        ]);
    }

    public function editProduct(int $id): JsonResponse
    {
        $product = $this->productRepository->findByIdOrFail($id);

        return response()->json([
            'id' => $product->id,
            'name' => $product->name,
            'generic_name' => $product->generic_name,
            'brand_name' => $product->brand_name,
            'category_id' => $product->category_id,
            'unit_id' => $product->unit_id,
            'sku' => $product->sku,
            'barcode' => $product->barcode,
            'prescription_required' => $product->prescription_required,
            'reorder_level' => $product->reorder_level,
            'is_active' => $product->is_active,
        ]);
    }

    public function updateProduct(UpdateProductRequest $request, int $id): JsonResponse
    {
        try {
            $product = $this->productService->updateProduct($id, $request->validated(), $request->user());

            return response()->json([
                'status' => true,
                'message' => 'Product updated successfully.',
                'product' => $product,
            ]);
        } catch (\Throwable $exception) {
            Log::error('Product update failed', ['error' => $exception->getMessage()]);

            return response()->json([
                'status' => false,
                'message' => 'Something went wrong while updating the product.',
            ], 500);
        }
    }

    public function updateStatus(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $product = $this->productService->changeStatus($id, (bool) $validated['is_active'], $request->user());

        return response()->json([
            'status' => true,
            'message' => $product->is_active ? 'Product activated successfully.' : 'Product deactivated successfully.',
            'is_active' => $product->is_active,
        ]);
    }

    public function deleteProduct(int $id): JsonResponse
    {
        try {
            $this->productService->deleteProduct($id, request()->user());

            return response()->json([
                'status' => true,
                'message' => 'Product deleted successfully.',
            ]);
        } catch (RuntimeException $exception) {
            return response()->json([
                'status' => false,
                'message' => $exception->getMessage(),
            ], 409);
        } catch (\Throwable $exception) {
            Log::error('Product deletion failed', ['error' => $exception->getMessage()]);

            return response()->json([
                'status' => false,
                'message' => 'Something went wrong while deleting the product.',
            ], 500);
        }
    }
}
