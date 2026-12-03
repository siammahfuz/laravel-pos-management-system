<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CashRegister extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'warehouse_id', 'opened_at', 'closed_at', 'opening_balance',
        'expected_balance', 'closing_balance', 'difference', 'total_cash_sales',
        'total_expenses', 'total_collections', 'total_supplier_payments', 'status', 'note',
    ];

    protected function casts(): array
    {
        return [
            'opened_at' => 'datetime',
            'closed_at' => 'datetime',
            'opening_balance' => 'decimal:2',
            'expected_balance' => 'decimal:2',
            'closing_balance' => 'decimal:2',
            'difference' => 'decimal:2',
            'total_cash_sales' => 'decimal:2',
            'total_expenses' => 'decimal:2',
            'total_collections' => 'decimal:2',
            'total_supplier_payments' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(CashTransaction::class);
    }

    public function getIsOpenAttribute(): bool
    {
        return $this->status === 'open';
    }
}
