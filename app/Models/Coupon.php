<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Coupon extends Model
{
    protected $fillable = ['code', 'type', 'value', 'min_total', 'expires_at', 'usage_limit', 'is_active'];

    protected $casts = [
        'value' => 'float',
        'min_total' => 'float',
        'expires_at' => 'date:Y-m-d',
        'usage_limit' => 'integer',
        'used_count' => 'integer',
        'is_active' => 'boolean',
    ];

    /** Por qué no aplica el cupón a ese subtotal, o null si sí aplica. */
    public function problemFor(float $subtotal): ?string
    {
        if (! $this->is_active) return 'El cupón no está activo.';
        if ($this->expires_at && $this->expires_at->copy()->endOfDay()->isPast()) return 'El cupón ya venció.';
        if ($this->usage_limit && $this->used_count >= $this->usage_limit) return 'El cupón ya alcanzó su límite de usos.';
        if ($subtotal < $this->min_total) return 'El cupón aplica en compras desde $'.number_format($this->min_total, 2).'.';
        return null;
    }

    public function discountFor(float $subtotal): float
    {
        $d = $this->type === 'percent' ? $subtotal * $this->value / 100 : $this->value;
        return round(min($d, $subtotal), 2);
    }
}
