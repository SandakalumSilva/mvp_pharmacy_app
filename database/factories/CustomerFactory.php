<?php

namespace Database\Factories;

use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Customer>
 */
class CustomerFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        $suffix = $this->faker->unique()->numberBetween(100, 999);

        return [
            'name' => $this->faker->randomElement([
                'John Silva',
                'David Perera',
                'Michael Fernando',
                'Sarah Williams',
                'Emma Johnson',
                'Olivia Brown',
                'James Martin',
                'Daniel Thomas',
            ]).' '.$suffix,
            'phone' => '+92-3'.$this->faker->unique()->numberBetween(10000000, 99999999),
            'email' => 'customer'.$suffix.'@example.com',
            'date_of_birth' => $this->faker->dateTimeBetween('-70 years', '-18 years')->format('Y-m-d'),
            'address' => $this->faker->streetAddress().', '.$this->faker->city(),
            'city' => $this->faker->randomElement(['Lahore', 'Karachi', 'Islamabad', 'Rawalpindi', 'Faisalabad', 'Multan']),
            'notes' => $this->faker->sentence(),
            'is_active' => true,
        ];
    }
}
