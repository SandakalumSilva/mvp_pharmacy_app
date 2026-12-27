<?php

namespace Database\Factories;

use App\Models\Branch;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Purchase>
 */
class PurchaseFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $subtotal = fake()->randomFloat(2, 100, 5000);
        $discount = fake()->randomFloat(2, 0, min(100, $subtotal));
        $tax = fake()->randomFloat(2, 0, 200);
        $total = round($subtotal - $discount + $tax, 2);

        return [
            'branch_id' => Branch::factory(),
            'supplier_id' => Supplier::factory(),
            'user_id' => User::factory(),
            'purchase_number' => 'PUR-'.fake()->unique()->numerify('########-####'),
            'supplier_invoice_number' => fake()->optional()->bothify('INV-####'),
            'status' => 'draft',
            'purchase_date' => fake()->date(),
            'due_date' => fake()->optional()->date(),
            'subtotal' => $subtotal,
            'discount_amount' => $discount,
            'tax_amount' => $tax,
            'total_amount' => $total,
            'paid_amount' => 0,
            'balance_amount' => $total,
            'notes' => fake()->optional()->sentence(),
            'received_at' => null,
        ];
    }

    public function received(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'received',
            'received_at' => now(),
        ]);
    }
}
