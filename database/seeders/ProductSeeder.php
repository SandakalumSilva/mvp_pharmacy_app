<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\Unit;
use Illuminate\Database\Seeder;

/** Seeds realistic demo products using existing categories and units. */
final class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $categories = Category::query()->where('is_active', true)->orderBy('id')->get()->keyBy('name');
        $units = Unit::query()->where('is_active', true)->orderBy('id')->get()->keyBy('name');

        $defaultCategory = $categories->first();
        $defaultUnit = $units->first();

        $products = [
            [
                'name' => 'Paracetamol 500mg',
                'generic_name' => 'Paracetamol',
                'brand_name' => 'Panadol',
                'sku' => 'PCM-500-TAB',
                'barcode' => '990000000001',
                'category' => 'Analgesics',
                'unit' => 'Tablet',
                'prescription_required' => false,
                'reorder_level' => 50.000,
            ],
            [
                'name' => 'Amoxicillin 500mg',
                'generic_name' => 'Amoxicillin',
                'brand_name' => 'Amoxil',
                'sku' => 'AMX-500-CAP',
                'barcode' => '990000000002',
                'category' => 'Antibiotics',
                'unit' => 'Capsule',
                'prescription_required' => true,
                'reorder_level' => 30.000,
            ],
            [
                'name' => 'Cetirizine 10mg',
                'generic_name' => 'Cetirizine',
                'brand_name' => 'Zyrtec',
                'sku' => 'CTZ-010-TAB',
                'barcode' => '990000000003',
                'category' => 'Antihistamines',
                'unit' => 'Tablet',
                'prescription_required' => false,
                'reorder_level' => 25.000,
            ],
            [
                'name' => 'Omeprazole 20mg',
                'generic_name' => 'Omeprazole',
                'brand_name' => 'Prilosec',
                'sku' => 'OMP-020-CAP',
                'barcode' => '990000000004',
                'category' => 'Gastrointestinal',
                'unit' => 'Capsule',
                'prescription_required' => false,
                'reorder_level' => 20.000,
            ],
            [
                'name' => 'Vitamin C 500mg',
                'generic_name' => 'Ascorbic Acid',
                'brand_name' => 'Redoxon',
                'sku' => 'VTC-500-TAB',
                'barcode' => '990000000005',
                'category' => 'Vitamins & Supplements',
                'unit' => 'Tablet',
                'prescription_required' => false,
                'reorder_level' => 40.000,
            ],
            [
                'name' => 'Ibuprofen 400mg',
                'generic_name' => 'Ibuprofen',
                'brand_name' => 'Brufen',
                'sku' => 'IBU-400-TAB',
                'barcode' => '990000000006',
                'category' => 'Analgesics',
                'unit' => 'Tablet',
                'prescription_required' => false,
                'reorder_level' => 35.000,
            ],
            [
                'name' => 'Metformin 500mg',
                'generic_name' => 'Metformin',
                'brand_name' => 'Glucophage',
                'sku' => 'MTF-500-TAB',
                'barcode' => '990000000007',
                'category' => 'Antidiabetics',
                'unit' => 'Tablet',
                'prescription_required' => true,
                'reorder_level' => 25.000,
            ],
        ];

        foreach ($products as $item) {
            $category = $categories->first(fn ($candidate) => str_contains(strtolower($candidate->name), strtolower(explode(' ', $item['category'])[0])))
                ?? $defaultCategory;
            $unit = $units->first(fn ($candidate) => str_contains(strtolower($candidate->name), strtolower($item['unit'])))
                ?? $defaultUnit;

            $barcode = Product::where('barcode', $item['barcode'])->exists()
                ? '99'.str_pad((string) random_int(0, 9999999999), 10, '0', STR_PAD_LEFT)
                : $item['barcode'];

            Product::firstOrCreate(
                ['sku' => $item['sku']],
                [
                    'category_id' => $category?->id,
                    'unit_id' => $unit?->id,
                    'name' => $item['name'],
                    'generic_name' => $item['generic_name'],
                    'brand_name' => $item['brand_name'],
                    'barcode' => $barcode,
                    'prescription_required' => $item['prescription_required'],
                    'reorder_level' => $item['reorder_level'],
                    'is_active' => true,
                ]
            );
        }
    }
}
