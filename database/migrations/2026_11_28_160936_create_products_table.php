<?php

use App\Models\Category;
use App\Models\Unit;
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
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignIdFor(Category::class)->nullable()->constrained()->restrictOnDelete();
            $table->foreignIdFor(Unit::class)->nullable()->constrained()->restrictOnDelete();
            $table->string('name', 200);
            $table->string('generic_name', 200)->nullable();
            $table->string('brand_name', 150)->nullable();
            $table->string('sku', 60)->unique();
            $table->string('barcode', 100)->nullable()->unique();
            $table->boolean('prescription_required')->default(false);
            $table->decimal('reorder_level', 14, 3)->default(0);
            $table->boolean('is_active')->default(true)->index();

            $table->timestamps();
            $table->index(['name', 'generic_name']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
