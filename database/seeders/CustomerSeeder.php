<?php

namespace Database\Seeders;

use App\Models\Customer;
use Illuminate\Database\Seeder;

/** Seeds the default Walk-in Customer and optional demo customers safely. */
final class CustomerSeeder extends Seeder
{
    public function run(): void
    {
        Customer::firstOrCreate(
            [
                'name' => Customer::WALK_IN_NAME,
                'phone' => null,
                'email' => null,
            ],
            [
                'date_of_birth' => null,
                'address' => null,
                'city' => null,
                'notes' => 'Default customer for POS sales',
                'is_active' => true,
            ]
        );

        $customers = [
            ['name' => 'John Silva', 'phone' => '+92-300-1000001', 'email' => 'john.silva@example.com', 'date_of_birth' => '1988-04-12', 'address' => '12 Main Street', 'city' => 'Lahore', 'notes' => 'Regular customer.'],
            ['name' => 'David Perera', 'phone' => '+92-300-1000002', 'email' => 'david.perera@example.com', 'date_of_birth' => '1990-09-03', 'address' => '45 Garden Road', 'city' => 'Karachi', 'notes' => null],
            ['name' => 'Michael Fernando', 'phone' => '+92-300-1000003', 'email' => 'michael.fernando@example.com', 'date_of_birth' => '1985-01-21', 'address' => '8 Canal View', 'city' => 'Islamabad', 'notes' => null],
            ['name' => 'Sarah Williams', 'phone' => '+92-300-1000004', 'email' => 'sarah.williams@example.com', 'date_of_birth' => '1993-07-15', 'address' => '22 Mall Road', 'city' => 'Rawalpindi', 'notes' => null],
            ['name' => 'Emma Johnson', 'phone' => '+92-300-1000005', 'email' => 'emma.johnson@example.com', 'date_of_birth' => '1996-11-30', 'address' => '90 City Center', 'city' => 'Faisalabad', 'notes' => null],
            ['name' => 'Olivia Brown', 'phone' => '+92-300-1000006', 'email' => 'olivia.brown@example.com', 'date_of_birth' => '1992-02-18', 'address' => '5 Lake Avenue', 'city' => 'Multan', 'notes' => null],
            ['name' => 'James Martin', 'phone' => '+92-300-1000007', 'email' => 'james.martin@example.com', 'date_of_birth' => '1982-06-09', 'address' => '77 Hill Street', 'city' => 'Lahore', 'notes' => null],
            ['name' => 'Daniel Thomas', 'phone' => '+92-300-1000008', 'email' => 'daniel.thomas@example.com', 'date_of_birth' => '1998-12-01', 'address' => '3 Park Lane', 'city' => 'Karachi', 'notes' => null],
        ];

        foreach ($customers as $customer) {
            Customer::firstOrCreate(['name' => $customer['name']], [...$customer, 'is_active' => true]);
        }
    }
}
