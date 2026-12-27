<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\ProductBatch;
use Illuminate\Database\Seeder;

class ProductBatchSeeder extends Seeder
{
    public function run(): void
    {
        $products = Product::query()->orderBy('id')->get();
        if ($products->isEmpty()) {
            $products = Product::factory()->count(5)->create();
        }

        foreach ($products as $index => $product) {
            $base = 'PB-'.str_pad((string) $product->id, 4, '0', STR_PAD_LEFT);

            $definitions = [
                [
                    'batch_number' => $base.'-A',
                    'manufacturing_date' => now()->subMonths(6)->toDateString(),
                    'expiry_date' => now()->addMonths(10)->toDateString(),
                    'purchase_price' => 10.00 + $index,
                    'selling_price' => 15.00 + $index,
                    'is_active' => true,
                ],
                [
                    'batch_number' => $base.'-SOON',
                    'manufacturing_date' => now()->subMonths(3)->toDateString(),
                    'expiry_date' => now()->addDays(25)->toDateString(),
                    'purchase_price' => 9.50 + $index,
                    'selling_price' => 14.00 + $index,
                    'is_active' => true,
                ],
                [
                    'batch_number' => $base.'-EXP',
                    'manufacturing_date' => now()->subYear()->toDateString(),
                    'expiry_date' => now()->subDays(10)->toDateString(),
                    'purchase_price' => 8.00 + $index,
                    'selling_price' => 12.00 + $index,
                    'is_active' => false,
                ],
            ];

            foreach ($definitions as $attrs) {
                ProductBatch::query()->firstOrCreate(
                    ['product_id' => $product->id, 'batch_number' => $attrs['batch_number']],
                    $attrs + ['product_id' => $product->id]
                );
            }
        }
    }
}
