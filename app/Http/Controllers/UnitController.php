<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUnitRequest;
use App\Http\Requests\UpdateUnitRequest;
use App\Interfaces\UnitInterface;
use App\Services\UnitService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class UnitController extends Controller
{
    protected $unitRepository;

    public function __construct(
        UnitInterface $unitRepository,
        protected UnitService $unitService,
    ) {
        $this->unitRepository = $unitRepository;
    }

    public function getAllUnits(Request $request): mixed
    {
        return $this->unitRepository->unitAll($request);
    }

    public function addUnit(StoreUnitRequest $request): JsonResponse
    {
        try {
            $unit = $this->unitService->createUnit($request->validated(), $request->user());

            return response()->json([
                'status' => true,
                'message' => 'Unit created successfully.',
                'unit' => $unit,
            ], 201);
        } catch (\Throwable $exception) {
            Log::error('Unit creation failed', ['error' => $exception->getMessage()]);

            return response()->json([
                'status' => false,
                'message' => 'Something went wrong while creating the unit.',
            ], 500);
        }
    }

    public function viewUnit(int $id): JsonResponse
    {
        $unit = $this->unitRepository->findByIdOrFail($id);

        return response()->json([
            'id' => $unit->id,
            'name' => $unit->name,
            'short_name' => $unit->short_name,
            'is_active' => $unit->is_active,
            'created_at' => $unit->created_at?->format('d M Y, h:i A'),
            'updated_at' => $unit->updated_at?->format('d M Y, h:i A'),
        ]);
    }

    public function editUnit(int $id): JsonResponse
    {
        $unit = $this->unitRepository->findByIdOrFail($id);

        return response()->json([
            'id' => $unit->id,
            'name' => $unit->name,
            'short_name' => $unit->short_name,
            'is_active' => $unit->is_active,
        ]);
    }

    public function updateUnit(UpdateUnitRequest $request, int $id): JsonResponse
    {
        try {
            $unit = $this->unitService->updateUnit($id, $request->validated(), $request->user());

            return response()->json([
                'status' => true,
                'message' => 'Unit updated successfully.',
                'unit' => $unit,
            ]);
        } catch (\Throwable $exception) {
            Log::error('Unit update failed', ['error' => $exception->getMessage()]);

            return response()->json([
                'status' => false,
                'message' => 'Something went wrong while updating the unit.',
            ], 500);
        }
    }

    public function updateUnitStatus(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $unit = $this->unitService->changeStatus($id, (bool) $validated['is_active'], $request->user());

        return response()->json([
            'status' => true,
            'message' => $unit->is_active ? 'Unit activated successfully.' : 'Unit deactivated successfully.',
            'is_active' => $unit->is_active,
        ]);
    }

    public function deleteUnit(int $id): JsonResponse
    {
        try {
            $this->unitService->deleteUnit($id, request()->user());

            return response()->json([
                'status' => true,
                'message' => 'Unit deleted successfully.',
            ]);
        } catch (RuntimeException $exception) {
            return response()->json([
                'status' => false,
                'message' => $exception->getMessage(),
            ], 409);
        } catch (\Throwable $exception) {
            Log::error('Unit deletion failed', ['error' => $exception->getMessage()]);

            return response()->json([
                'status' => false,
                'message' => 'Something went wrong while deleting the unit.',
            ], 500);
        }
    }
}
