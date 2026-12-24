<?php

namespace Database\Factories;

use App\Models\Supplier;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Supplier>
 */
class SupplierFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        $suppliers = [
            'ABC Medical Distributors',
            'HealthCare Pharmaceuticals',
            'MediSupply Distributors',
            'National Medical Suppliers',
            'PharmaLink Distribution',
            'City Medical Traders',
        ];

        $suffix = $this->faker->unique()->numberBetween(100, 999);

        return [
            'name' => $this->faker->unique()->randomElement($suppliers).' '.$suffix,
            'contact_person' => $this->faker->name(),
            'phone' => '+92-3'.$this->faker->unique()->numberBetween(10000000, 99999999),
            'email' => 'sales'.$suffix.'@example.com',
            'address' => $this->faker->streetAddress().', '.$this->faker->city(),
            'city' => $this->faker->randomElement(['Lahore', 'Karachi', 'Islamabad', 'Rawalpindi', 'Faisalabad', 'Multan']),
            'notes' => $this->faker->sentence(),
            'is_active' => true,
        ];
    }
}
