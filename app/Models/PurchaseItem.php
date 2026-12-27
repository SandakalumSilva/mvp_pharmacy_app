<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseItem extends Model
{
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'purchase_id',
        'product_id',
        'produt_batch_id',
        'quantity',
        'received_quantity',
        'unit_cost',
        'discount_amount',
        'tax_amount',
        'line_total',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3',
            'received_quantity' => 'decimal:3',
            'unit_cost' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'line_total' => 'decimal:2',
        ];
    }

    public function purchase(): BelongsTo
    {
        return $this->belongsTo(Purchase::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function batch(): BelongsTo
    {
        // Migration uses foreignIdFor(ProdutBatch::class) on produt_batches table.
        return $this->belongsTo(ProdutBatch::class, 'produt_batch_id');
    }
}
