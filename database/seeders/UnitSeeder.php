<?php

namespace Database\Seeders;

use App\Models\Unit;
use Illuminate\Database\Seeder;

/** Seeds realistic pharmacy measurement units. */
final class UnitSeeder extends Seeder
{
    public function run(): void
    {
        $units = [
            ['name' => 'Tablet', 'short_name' => 'tab'],
            ['name' => 'Capsule', 'short_name' => 'cap'],
            ['name' => 'Bottle', 'short_name' => 'btl'],
            ['name' => 'Box', 'short_name' => 'box'],
            ['name' => 'Strip', 'short_name' => 'strip'],
            ['name' => 'Milliliter', 'short_name' => 'ml'],
            ['name' => 'Gram', 'short_name' => 'g'],
            ['name' => 'Kilogram', 'short_name' => 'kg'],
            ['name' => 'Piece', 'short_name' => 'pcs'],
            ['name' => 'Vial', 'short_name' => 'vial'],
            ['name' => 'Ampoule', 'short_name' => 'amp'],
            ['name' => 'Sachet', 'short_name' => 'sach'],
        ];

        foreach ($units as $unit) {
            // Skip if either unique key is already in use so existing data is preserved.
            if (Unit::query()->where('short_name', $unit['short_name'])->exists()) {
                continue;
            }

            Unit::firstOrCreate(
                ['name' => $unit['name']],
                ['short_name' => $unit['short_name'], 'is_active' => true]
            );
        }
    }
}
