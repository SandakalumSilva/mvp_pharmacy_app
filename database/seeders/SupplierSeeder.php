<?php

namespace Database\Seeders;

use App\Models\Supplier;
use Illuminate\Database\Seeder;

/** Seeds realistic pharmacy supplier demo records without modifying existing data. */
final class SupplierSeeder extends Seeder
{
    public function run(): void
    {
        $suppliers = [
            [
                'name' => 'ABC Medical Distributors',
                'contact_person' => 'Ahmed Khan',
                'phone' => '+92-300-4567890',
                'email' => 'sales@abcmedical.example.com',
                'address' => '42 Commercial Avenue, Gulberg III',
                'city' => 'Lahore',
                'notes' => 'Net 30 payment terms; weekly delivery.',
            ],
            [
                'name' => 'HealthCare Pharmaceuticals',
                'contact_person' => 'Sara Malik',
                'phone' => '+92-321-7890123',
                'email' => 'orders@healthcarepharma.example.com',
                'address' => '18 Industrial Estate, Sector 12',
                'city' => 'Karachi',
                'notes' => 'Cold-chain available for temperature-sensitive items.',
            ],
            [
                'name' => 'MediSupply Distributors',
                'contact_person' => 'Bilal Hussain',
                'phone' => '+92-333-2345678',
                'email' => 'contact@medisupply.example.com',
                'address' => '7 Market Road, F-10 Markaz',
                'city' => 'Islamabad',
                'notes' => 'Preferred supplier for generic medicines.',
            ],
            [
                'name' => 'National Medical Suppliers',
                'contact_person' => 'Usman Tariq',
                'phone' => '+92-345-6789012',
                'email' => 'info@nationalmedical.example.com',
                'address' => '101 Main Boulevard, Saddar',
                'city' => 'Rawalpindi',
                'notes' => 'Bulk order discounts available.',
            ],
            [
                'name' => 'PharmaLink Distribution',
                'contact_person' => 'Ayesha Siddiqui',
                'phone' => '+92-302-3456789',
                'email' => 'supply@pharmalink.example.com',
                'address' => '25 D ground, New Garden Town',
                'city' => 'Lahore',
                'notes' => 'Delivers twice weekly.',
            ],
            [
                'name' => 'City Medical Traders',
                'contact_person' => 'Imran Ali',
                'phone' => '+92-312-8901234',
                'email' => 'traders@citymedical.example.com',
                'address' => '9 Clinic Plaza, Jail Road',
                'city' => 'Faisalabad',
                'notes' => 'Cash on delivery for initial orders.',
            ],
        ];

        foreach ($suppliers as $supplier) {
            Supplier::firstOrCreate(
                ['name' => $supplier['name']],
                [...$supplier, 'is_active' => true]
            );
        }
    }
}
