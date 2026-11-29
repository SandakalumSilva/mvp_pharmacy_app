<?php

use App\Models\AllReturn;
use App\Models\Product;
use App\Models\ProdutBatch;
use App\Models\PurchaseItem;
use App\Models\SaleItem;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('all_return_items', function (Blueprint $table) {
            $table->id();
            $table->foreignIdFor(AllReturn::class)->constrained()->cascadeOnDelete();
            $table->foreignIdFor(Product::class)->constrained()->restrictOnDelete();
            $table->foreignIdFor(ProdutBatch::class)->constrained()->restrictOnDelete();
            $table->foreignIdFor(SaleItem::class)->nullable()->constrained()->restrictOnDelete();
            $table->foreignIdFor(PurchaseItem::class)->nullable()->constrained()->restrictOnDelete();
            $table->decimal('quantity', 14, 3);
            $table->decimal('unit_price', 14, 2);
            $table->decimal('line_total', 14, 2);
            $table->text('condition_notes')->nullable();
            $table->boolean('restock')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('all_return_items');
    }
};
