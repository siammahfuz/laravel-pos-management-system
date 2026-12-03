<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PaymentMethod extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'code', 'is_cash', 'status'];

    protected function casts(): array
    {
        return ['is_cash' => 'boolean'];
    }

    public function salePayments(): HasMany
    {
        return $this->hasMany(SalePayment::class);
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }
}
