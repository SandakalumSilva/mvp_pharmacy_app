<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSupplierRequest;
use App\Http\Requests\UpdateSupplierRequest;
use App\Interfaces\SupplierInterface;
use App\Services\SupplierService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class SupplierController extends Controller
{
    public function __construct(
        protected SupplierInterface $supplierRepository,
        protected SupplierService $supplierService,
    ) {}

    public function getAllSuppliers(Request $request): mixed
    {
        return $this->supplierRepository->supplierAll($request);
    }

    public function addSupplier(StoreSupplierRequest $request): JsonResponse
    {
        try {
            $supplier = $this->supplierService->createSupplier($request->validated(), $request->user());

            return response()->json([
                'status' => true,
                'message' => 'Supplier created successfully.',
                'supplier' => $supplier,
            ], 201);
        } catch (\Throwable $exception) {
            Log::error('Supplier creation failed', ['error' => $exception->getMessage()]);

            return response()->json([
                'status' => false,
                'message' => 'Something went wrong while creating the supplier.',
            ], 500);
        }
    }

    public function viewSupplier(int $id): JsonResponse
    {
        $supplier = $this->supplierRepository->findByIdOrFail($id);

        return response()->json([
            'id' => $supplier->id,
            'name' => $supplier->name,
            'contact_person' => $supplier->contact_person,
            'phone' => $supplier->phone,
            'email' => $supplier->email,
            'address' => $supplier->address,
            'city' => $supplier->city,
            'notes' => $supplier->notes,
            'is_active' => $supplier->is_active,
            'created_at' => $supplier->created_at?->format('d M Y, h:i A'),
            'updated_at' => $supplier->updated_at?->format('d M Y, h:i A'),
        ]);
    }

    public function editSupplier(int $id): JsonResponse
    {
        $supplier = $this->supplierRepository->findByIdOrFail($id);

        return response()->json([
            'id' => $supplier->id,
            'name' => $supplier->name,
            'contact_person' => $supplier->contact_person,
            'phone' => $supplier->phone,
            'email' => $supplier->email,
            'address' => $supplier->address,
            'city' => $supplier->city,
            'notes' => $supplier->notes,
            'is_active' => $supplier->is_active,
        ]);
    }

    public function updateSupplier(UpdateSupplierRequest $request, int $id): JsonResponse
    {
        try {
            $supplier = $this->supplierService->updateSupplier($id, $request->validated(), $request->user());

            return response()->json([
                'status' => true,
                'message' => 'Supplier updated successfully.',
                'supplier' => $supplier,
            ]);
        } catch (ModelNotFoundException) {
            return response()->json([
                'status' => false,
                'message' => 'Supplier not found.',
            ], 404);
        } catch (\Throwable $exception) {
            Log::error('Supplier update failed', ['error' => $exception->getMessage()]);

            return response()->json([
                'status' => false,
                'message' => 'Something went wrong while updating the supplier.',
            ], 500);
        }
    }

    public function updateSupplierStatus(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $supplier = $this->supplierService->changeStatus($id, (bool) $validated['is_active'], $request->user());

        return response()->json([
            'status' => true,
            'message' => $supplier->is_active ? 'Supplier activated successfully.' : 'Supplier deactivated successfully.',
            'is_active' => $supplier->is_active,
        ]);
    }

    public function deleteSupplier(int $id): JsonResponse
    {
        try {
            $this->supplierService->deleteSupplier($id, request()->user());

            return response()->json([
                'status' => true,
                'message' => 'Supplier deleted successfully.',
            ]);
        } catch (ModelNotFoundException) {
            return response()->json([
                'status' => false,
                'message' => 'Supplier not found.',
            ], 404);
        } catch (RuntimeException $exception) {
            return response()->json([
                'status' => false,
                'message' => $exception->getMessage(),
            ], 409);
        } catch (\Throwable $exception) {
            Log::error('Supplier deletion failed', ['error' => $exception->getMessage()]);

            return response()->json([
                'status' => false,
                'message' => 'Something went wrong while deleting the supplier.',
            ], 500);
        }
    }
}
