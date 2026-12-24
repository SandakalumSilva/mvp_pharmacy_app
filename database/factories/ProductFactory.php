<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Product;
use App\Models\Unit;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        $products = [
            ['Paracetamol 500mg', 'Paracetamol', 'Panadol'],
            ['Amoxicillin 500mg', 'Amoxicillin', 'Amoxil'],
            ['Cetirizine 10mg', 'Cetirizine', 'Zyrtec'],
            ['Omeprazole 20mg', 'Omeprazole', 'Prilosec'],
            ['Vitamin C 500mg', 'Ascorbic Acid', 'Redoxon'],
            ['Ibuprofen 400mg', 'Ibuprofen', 'Brufen'],
            ['Metformin 500mg', 'Metformin', 'Glucophage'],
        ];

        [$name, $genericName, $brandName] = $this->faker->randomElement($products);

        return [
            'category_id' => Category::query()->inRandomOrder()->value('id'),
            'unit_id' => Unit::query()->inRandomOrder()->value('id'),
            'name' => $name,
            'generic_name' => $genericName,
            'brand_name' => $brandName,
            'sku' => strtoupper(Str::random(3)).'-'.$this->faker->unique()->numberBetween(10000, 99999),
            'barcode' => '99'.str_pad((string) $this->faker->unique()->numberBetween(0, 9999999999), 10, '0', STR_PAD_LEFT),
            'prescription_required' => $this->faker->boolean(25),
            'reorder_level' => $this->faker->randomFloat(3, 0, 100),
            'is_active' => true,
        ];
    }

    public function forCategory(Category $category): static
    {
        return $this->state(fn (array $attributes): array => [
            'category_id' => $category->id,
        ]);
    }

    public function forUnit(Unit $unit): static
    {
        return $this->state(fn (array $attributes): array => [
            'unit_id' => $unit->id,
        ]);
    }
}
