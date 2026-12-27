<?php

namespace Database\Seeders;

use App\Models\Purchase;
use App\Models\PurchasePayment;
use App\Models\User;
use App\Services\PurchasePaymentService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class PurchasePaymentSeeder extends Seeder
{
    public function run(): void
    {
        if (! Schema::hasTable('purchase_pyments')) {
            return;
        }

        $purchases = Purchase::query()
            ->where('status', Purchase::STATUS_DRAFT)
            ->whereNull('received_at')
            ->where('total_amount', '>', 0)
            ->orderBy('id')
            ->get();

        if ($purchases->isEmpty()) {
            return;
        }

        $user = User::query()->first();
        if (! $user) {
            return;
        }

        $methods = array_keys(PurchasePaymentService::PAYMENT_METHODS);

        foreach ($purchases->take(10) as $index => $purchase) {
            $existingPaid = round((float) PurchasePayment::query()->where('purchase_id', $purchase->id)->sum('amount'), 2);
            $outstanding = round((float) $purchase->total_amount - $existingPaid, 2);

            if ($outstanding <= 0) {
                continue;
            }

            // Create at most one deterministic partial payment per purchase if none exists.
            if ($existingPaid > 0) {
                $purchase->forceFill([
                    'paid_amount' => $existingPaid,
                    'balance_amount' => round((float) $purchase->total_amount - $existingPaid, 2),
                ])->save();

                continue;
            }

            $amount = round(min($outstanding, max(1, $outstanding * 0.25)), 2);
            if ($amount <= 0) {
                continue;
            }

            PurchasePayment::query()->create([
                'purchase_id' => $purchase->id,
                'user_id' => $user->id,
                'payment_method' => $methods[$index % count($methods)],
                'amount' => $amount,
                'reference_number' => 'SEED-PAY-'.$purchase->id,
                'paid_at' => now()->subDays($index + 1),
                'notes' => 'Seeded sample payment.',
            ]);

            $paid = round((float) PurchasePayment::query()->where('purchase_id', $purchase->id)->sum('amount'), 2);
            $purchase->forceFill([
                'paid_amount' => $paid,
                'balance_amount' => round((float) $purchase->total_amount - $paid, 2),
            ])->save();
        }
    }
}
