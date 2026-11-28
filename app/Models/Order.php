<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    public const STATUSES = ['pendiente', 'pagado', 'enviado', 'entregado', 'cancelado'];
    public const PAYMENT_METHODS = ['tarjeta', 'transferencia', 'contra_entrega'];

    protected $fillable = [
        'user_id', 'token', 'customer_name', 'email', 'phone', 'street', 'city', 'state', 'zip', 'notes',
        'subtotal', 'discount', 'shipping', 'total', 'coupon_code', 'payment_method', 'status', 'tracking_number',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'subtotal' => 'float',
        'discount' => 'float',
        'shipping' => 'float',
        'total' => 'float',
    ];

    protected $appends = ['folio'];

    protected $hidden = ['token'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function getFolioAttribute(): string
    {
        return 'TD-'.str_pad((string) $this->id, 6, '0', STR_PAD_LEFT);
    }
}
