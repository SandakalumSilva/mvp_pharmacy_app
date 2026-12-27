<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductBatch;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductBatch>
 */
class ProductBatchFactory extends Factory
{
    protected $model = ProductBatch::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        $manufacturing = $this->faker->optional(0.8)->dateTimeBetween('-18 months', '-1 month');
        $expiry = $manufacturing
            ? $this->faker->dateTimeBetween('+10 days', '+24 months')
            : $this->faker->optional(0.8)->dateTimeBetween('-2 months', '+24 months');

        $purchase = $this->faker->randomFloat(2, 1, 200);

        return [
            'product_id' => Product::factory(),
            'batch_number' => strtoupper($this->faker->bothify('BATCH-###??')),
            'manufacturing_date' => $manufacturing?->format('Y-m-d'),
            'expiry_date' => $expiry?->format('Y-m-d'),
            'purchase_price' => $purchase,
            'selling_price' => $purchase + $this->faker->randomFloat(2, 0.5, 50),
            'is_active' => true,
        ];
    }

    public function forProduct(Product $product): static
    {
        return $this->state(fn (array $attributes): array => [
            'product_id' => $product->id,
        ]);
    }

    public function expired(): static
    {
        return $this->state(fn (array $attributes): array => [
            'manufacturing_date' => now()->subMonths(8)->toDateString(),
            'expiry_date' => now()->subDays(5)->toDateString(),
        ]);
    }

    public function expiringSoon(): static
    {
        return $this->state(fn (array $attributes): array => [
            'manufacturing_date' => now()->subMonths(2)->toDateString(),
            'expiry_date' => now()->addDays(20)->toDateString(),
        ]);
    }

    public function noExpiry(): static
    {
        return $this->state(fn (array $attributes): array => [
            'expiry_date' => null,
        ]);
    }
}
