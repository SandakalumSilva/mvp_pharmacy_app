<?php

use App\Models\Branch;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\User;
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
        Schema::create('all_returns', function (Blueprint $table) {
            $table->id();
            $table->foreignIdFor(Branch::class)->constrained()->restrictOnDelete();
            $table->foreignIdFor(User::class)->constrained()->restrictOnDelete();
            $table->foreignIdFor(Sale::class)->nullable()->constrained()->restrictOnDelete();
            $table->foreignIdFor(Purchase::class)->nullable()->constrained()->restrictOnDelete();
            $table->string('return_number', 50)->unique();
            $table->string('return_type', 20);
            $table->string('status', 30)->default('draft')->index();
            $table->string('reason', 255)->nullable();
            $table->decimal('total_amount', 14, 2)->default(0);
            $table->timestamp('returned_at')->nullable();
            $table->timestamps();

            $table->index(['branch_id', 'returned_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('all_returns');
    }
};
