<?php

namespace Database\Factories;

use App\Models\Purchase;
use App\Models\PurchasePayment;
use App\Models\User;
use App\Services\PurchasePaymentService;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PurchasePayment>
 */
class PurchasePaymentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'purchase_id' => Purchase::factory(),
            'user_id' => User::factory(),
            'payment_method' => fake()->randomElement(array_keys(PurchasePaymentService::PAYMENT_METHODS)),
            'amount' => fake()->randomFloat(2, 1, 100),
            'reference_number' => fake()->optional()->bothify('REF-####-??'),
            'paid_at' => fake()->dateTimeBetween('-30 days', 'now'),
            'notes' => fake()->optional()->sentence(),
        ];
    }
}
