<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePurchasePaymentRequest;
use App\Http\Requests\UpdatePurchasePaymentRequest;
use App\Interfaces\PurchaseInterface;
use App\Interfaces\PurchasePaymentInterface;
use App\Models\Purchase;
use App\Services\PurchasePaymentService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class PurchasePaymentController extends Controller
{
    public function __construct(
        protected PurchasePaymentInterface $paymentRepository,
        protected PurchasePaymentService $paymentService,
        protected PurchaseInterface $purchaseRepository,
    ) {}

    public function index(Request $request, int $purchase): mixed
    {
        $purchaseModel = $this->paymentService->assertPurchaseAccess($purchase, $request->user());

        if ($request->ajax() || $request->expectsJson() || $request->filled('draw')) {
            return $this->paymentRepository->paymentAll($request, $purchaseModel->id);
        }

        // Browser navigation renders the existing Purchase Management view with this
        // purchase's detail modal (including its payment history) opened automatically.
        $view = $this->purchaseRepository->purchaseAll($request);

        return $view instanceof View
            ? $view->with('initialViewPurchaseId', $purchaseModel->id)
            : $view;
    }

    public function store(StorePurchasePaymentRequest $request, int $purchase): JsonResponse
    {
        try {
            $payment = $this->paymentService->createPayment($purchase, $request->validated(), $request->user());

            return response()->json([
                'status' => true,
                'message' => 'Payment recorded successfully.',
                'payment' => $this->transform($payment),
                'summary' => $this->summary($payment->purchase_id),
            ], 201);
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (ModelNotFoundException) {
            return response()->json(['status' => false, 'message' => 'Purchase not found.'], 404);
        } catch (RuntimeException $exception) {
            if ($exception instanceof HttpExceptionInterface) {
                throw $exception;
            }

            return response()->json(['status' => false, 'message' => $exception->getMessage()], 409);
        } catch (\Throwable $exception) {
            Log::error('Purchase payment creation failed', ['error' => $exception->getMessage()]);

            return response()->json(['status' => false, 'message' => 'Something went wrong while recording the payment.'], 500);
        }
    }

    public function show(Request $request, int $purchase, int $payment): JsonResponse
    {
        $this->paymentService->assertPurchaseAccess($purchase, $request->user());

        try {
            $paymentModel = $this->paymentRepository->findByIdForPurchaseOrFail($purchase, $payment);
        } catch (ModelNotFoundException) {
            return response()->json(['status' => false, 'message' => 'Payment not found for this purchase.'], 404);
        }

        return response()->json($this->transform($paymentModel, true));
    }

    public function edit(Request $request, int $purchase, int $payment): JsonResponse
    {
        $this->paymentService->assertPurchaseAccess($purchase, $request->user());

        try {
            $paymentModel = $this->paymentRepository->findByIdForPurchaseOrFail($purchase, $payment);
        } catch (ModelNotFoundException) {
            return response()->json(['status' => false, 'message' => 'Payment not found for this purchase.'], 404);
        }

        $totalPaidExcluding = $this->paymentRepository->sumForPurchase($purchase, $paymentModel->id);
        $available = round((float) $paymentModel->purchase->total_amount - $totalPaidExcluding, 2);

        return response()->json(array_merge($this->transform($paymentModel, false), [
            'available_balance' => number_format(max($available, 0), 2, '.', ''),
        ]));
    }

    public function update(UpdatePurchasePaymentRequest $request, int $purchase, int $payment): JsonResponse
    {
        try {
            $updated = $this->paymentService->updatePayment($purchase, $payment, $request->validated(), $request->user());

            return response()->json([
                'status' => true,
                'message' => 'Payment updated successfully.',
                'payment' => $this->transform($updated),
                'summary' => $this->summary($purchase),
            ]);
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (ModelNotFoundException) {
            return response()->json(['status' => false, 'message' => 'Payment not found for this purchase.'], 404);
        } catch (RuntimeException $exception) {
            if ($exception instanceof HttpExceptionInterface) {
                throw $exception;
            }

            return response()->json(['status' => false, 'message' => $exception->getMessage()], 409);
        } catch (\Throwable $exception) {
            Log::error('Purchase payment update failed', ['error' => $exception->getMessage()]);

            return response()->json(['status' => false, 'message' => 'Something went wrong while updating the payment.'], 500);
        }
    }

    public function destroy(Request $request, int $purchase, int $payment): JsonResponse
    {
        try {
            $this->paymentService->deletePayment($purchase, $payment, $request->user());

            return response()->json([
                'status' => true,
                'message' => 'Payment deleted successfully.',
                'summary' => $this->summary($purchase),
            ]);
        } catch (ModelNotFoundException) {
            return response()->json(['status' => false, 'message' => 'Payment not found for this purchase.'], 404);
        } catch (RuntimeException $exception) {
            if ($exception instanceof HttpExceptionInterface) {
                throw $exception;
            }

            return response()->json(['status' => false, 'message' => $exception->getMessage()], 409);
        } catch (\Throwable $exception) {
            Log::error('Purchase payment deletion failed', ['error' => $exception->getMessage()]);

            return response()->json(['status' => false, 'message' => 'Something went wrong while deleting the payment.'], 500);
        }
    }

    public function summaryData(Request $request, int $purchase): JsonResponse
    {
        $this->paymentService->assertPurchaseAccess($purchase, $request->user());

        return response()->json($this->summary($purchase));
    }

    /**
     * @return array<string, mixed>
     */
    private function transform($payment, bool $detailed = false): array
    {
        $data = [
            'id' => $payment->id,
            'purchase_id' => $payment->purchase_id,
            'purchase_number' => $payment->purchase?->purchase_number,
            'supplier_name' => $payment->purchase?->supplier?->name,
            'branch_name' => $payment->purchase?->branch?->name,
            'payment_method' => $payment->payment_method,
            'payment_method_label' => PurchasePaymentService::PAYMENT_METHODS[$payment->payment_method] ?? $payment->payment_method,
            'amount' => (string) $payment->amount,
            'amount_display' => '$'.number_format((float) $payment->amount, 2),
            'reference_number' => $payment->reference_number,
            'paid_at' => $payment->paid_at?->format('Y-m-d\TH:i'),
            'paid_at_display' => $payment->paid_at?->format('d M Y, h:i A'),
            'notes' => $payment->notes,
            'recorded_by' => $payment->user?->name,
            'created_at' => $payment->created_at?->format('d M Y, h:i A'),
            'updated_at' => $payment->updated_at?->format('d M Y, h:i A'),
        ];

        if ($detailed) {
            $data['purchase_total'] = (string) $payment->purchase?->total_amount;
            $data['purchase_paid'] = (string) $payment->purchase?->paid_amount;
            $data['purchase_balance'] = (string) $payment->purchase?->balance_amount;
        }

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    private function summary(int $purchaseId): array
    {
        $purchase = Purchase::query()
            ->select(['id', 'total_amount', 'paid_amount', 'balance_amount', 'status', 'received_at'])
            ->find($purchaseId);

        $total = (float) ($purchase?->total_amount ?? 0);
        $paid = (float) ($purchase?->paid_amount ?? 0);
        $balance = (float) ($purchase?->balance_amount ?? 0);
        $isDraft = $purchase
            && $purchase->status === Purchase::STATUS_DRAFT
            && $purchase->received_at === null;

        return [
            'total_amount' => number_format($total, 2, '.', ''),
            'paid_amount' => number_format($paid, 2, '.', ''),
            'balance_amount' => number_format($balance, 2, '.', ''),
            'total_amount_display' => '$'.number_format($total, 2),
            'paid_amount_display' => '$'.number_format($paid, 2),
            'balance_amount_display' => '$'.number_format($balance, 2),
            'can_add_payment' => $isDraft && $balance > 0,
        ];
    }
}
