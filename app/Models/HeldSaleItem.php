<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HeldSaleItem extends Model
{
    use HasFactory;

    protected $fillable = ['held_sale_id', 'product_id', 'quantity', 'unit_price', 'discount_amount'];

    protected function casts(): array
    {
        return ['quantity' => 'decimal:2', 'unit_price' => 'decimal:2', 'discount_amount' => 'decimal:2'];
    }

    public function heldSale(): BelongsTo
    {
        return $this->belongsTo(HeldSale::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
