<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCustomerRequest;
use App\Http\Requests\UpdateCustomerRequest;
use App\Interfaces\CustomerInterface;
use App\Services\CustomerService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class CustomerController extends Controller
{
    public function __construct(
        protected CustomerInterface $customerRepository,
        protected CustomerService $customerService,
    ) {}

    public function getAllCustomers(Request $request): mixed
    {
        return $this->customerRepository->customerAll($request);
    }

    public function addCustomer(StoreCustomerRequest $request): JsonResponse
    {
        try {
            $customer = $this->customerService->createCustomer($request->validated(), $request->user());

            return response()->json([
                'status' => true,
                'message' => 'Customer created successfully.',
                'customer' => $customer,
            ], 201);
        } catch (\Throwable $exception) {
            Log::error('Customer creation failed', ['error' => $exception->getMessage()]);

            return response()->json([
                'status' => false,
                'message' => 'Something went wrong while creating the customer.',
            ], 500);
        }
    }

    public function viewCustomer(int $id): JsonResponse
    {
        $customer = $this->customerRepository->findByIdOrFail($id);

        return response()->json([
            'id' => $customer->id,
            'name' => $customer->name,
            'phone' => $customer->phone,
            'email' => $customer->email,
            'date_of_birth' => $customer->date_of_birth?->format('Y-m-d'),
            'date_of_birth_display' => $customer->date_of_birth?->format('d M Y'),
            'address' => $customer->address,
            'city' => $customer->city,
            'notes' => $customer->notes,
            'is_active' => $customer->is_active,
            'is_walk_in' => $customer->isWalkIn(),
            'created_at' => $customer->created_at?->format('d M Y, h:i A'),
            'updated_at' => $customer->updated_at?->format('d M Y, h:i A'),
        ]);
    }

    public function editCustomer(int $id): JsonResponse
    {
        $customer = $this->customerRepository->findByIdOrFail($id);

        return response()->json([
            'id' => $customer->id,
            'name' => $customer->name,
            'phone' => $customer->phone,
            'email' => $customer->email,
            'date_of_birth' => $customer->date_of_birth?->format('Y-m-d'),
            'address' => $customer->address,
            'city' => $customer->city,
            'notes' => $customer->notes,
            'is_active' => $customer->is_active,
            'is_walk_in' => $customer->isWalkIn(),
        ]);
    }

    public function updateCustomer(UpdateCustomerRequest $request, int $id): JsonResponse
    {
        try {
            $customer = $this->customerService->updateCustomer($id, $request->validated(), $request->user());

            return response()->json([
                'status' => true,
                'message' => 'Customer updated successfully.',
                'customer' => $customer,
            ]);
        } catch (ModelNotFoundException) {
            return response()->json([
                'status' => false,
                'message' => 'Customer not found.',
            ], 404);
        } catch (\Throwable $exception) {
            Log::error('Customer update failed', ['error' => $exception->getMessage()]);

            return response()->json([
                'status' => false,
                'message' => 'Something went wrong while updating the customer.',
            ], 500);
        }
    }

    public function updateCustomerStatus(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        try {
            $customer = $this->customerService->changeStatus($id, (bool) $validated['is_active'], $request->user());

            return response()->json([
                'status' => true,
                'message' => $customer->is_active ? 'Customer activated successfully.' : 'Customer deactivated successfully.',
                'is_active' => $customer->is_active,
            ]);
        } catch (ModelNotFoundException) {
            return response()->json([
                'status' => false,
                'message' => 'Customer not found.',
            ], 404);
        } catch (RuntimeException $exception) {
            return response()->json([
                'status' => false,
                'message' => $exception->getMessage(),
            ], 409);
        } catch (\Throwable $exception) {
            Log::error('Customer status update failed', ['error' => $exception->getMessage()]);

            return response()->json([
                'status' => false,
                'message' => 'Something went wrong while updating the customer status.',
            ], 500);
        }
    }

    public function deleteCustomer(int $id): JsonResponse
    {
        try {
            $this->customerService->deleteCustomer($id, request()->user());

            return response()->json([
                'status' => true,
                'message' => 'Customer deleted successfully.',
            ]);
        } catch (ModelNotFoundException) {
            return response()->json([
                'status' => false,
                'message' => 'Customer not found.',
            ], 404);
        } catch (RuntimeException $exception) {
            return response()->json([
                'status' => false,
                'message' => $exception->getMessage(),
            ], 409);
        } catch (\Throwable $exception) {
            Log::error('Customer deletion failed', ['error' => $exception->getMessage()]);

            return response()->json([
                'status' => false,
                'message' => 'Something went wrong while deleting the customer.',
            ], 500);
        }
    }
}
