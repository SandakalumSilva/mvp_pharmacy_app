<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\Seeder;

class PurchaseSeeder extends Seeder
{
    public function run(): void
    {
        $supplier = Supplier::query()->first() ?? Supplier::factory()->create();
        $branch = Branch::query()->first() ?? Branch::factory()->create();
        $user = User::query()->first() ?? User::factory()->create();

        if ($user->branches()->whereKey($branch->id)->doesntExist()) {
            $user->branches()->attach($branch->id, ['is_default' => true]);
        }

        Purchase::query()->firstOrCreate(
            ['purchase_number' => 'PUR-SEED-0001'],
            [
                'branch_id' => $branch->id,
                'supplier_id' => $supplier->id,
                'user_id' => $user->id,
                'supplier_invoice_number' => 'INV-SEED-0001',
                'status' => 'draft',
                'purchase_date' => now()->toDateString(),
                'due_date' => now()->addDays(7)->toDateString(),
                'subtotal' => 1000,
                'discount_amount' => 50,
                'tax_amount' => 25,
                'total_amount' => 975,
                'paid_amount' => 0,
                'balance_amount' => 975,
                'notes' => 'Seeded draft purchase.',
                'received_at' => null,
            ]
        );
    }
}
