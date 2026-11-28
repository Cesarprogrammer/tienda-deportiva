<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    public $timestamps = false;

    protected $fillable = ['order_id', 'product_id', 'variant_id', 'product_name', 'variant_label', 'price', 'qty', 'total'];

    protected $casts = ['order_id' => 'integer', 'product_id' => 'integer', 'variant_id' => 'integer', 'price' => 'float', 'total' => 'float', 'qty' => 'integer'];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }
}
