<?php

namespace Database\Factories;

use App\Models\Unit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Unit>
 */
class UnitFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        $units = [
            ['Tablet', 'tab'],
            ['Capsule', 'cap'],
            ['Bottle', 'btl'],
            ['Box', 'box'],
            ['Strip', 'strip'],
            ['Milliliter', 'ml'],
            ['Gram', 'g'],
            ['Kilogram', 'kg'],
            ['Piece', 'pcs'],
            ['Vial', 'vial'],
            ['Ampoule', 'amp'],
            ['Sachet', 'sach'],
        ];

        [$name, $short] = $this->faker->randomElement($units);

        return [
            'name' => $name.' '.$this->faker->unique()->numberBetween(100, 999),
            'short_name' => $short.$this->faker->unique()->numberBetween(10, 99),
            'is_active' => true,
        ];
    }
}
