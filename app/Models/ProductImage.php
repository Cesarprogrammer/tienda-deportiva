<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductImage extends Model
{
    protected $fillable = ['product_id', 'path', 'sort_order', 'credit', 'credit_url'];

    // SQL Server entrega los bigint como texto
    protected $casts = ['product_id' => 'integer', 'sort_order' => 'integer'];

    protected $appends = ['url'];

    protected $hidden = ['path', 'created_at', 'updated_at'];

    /** Ruta relativa para no depender de APP_URL (funciona con cualquier host/puerto). */
    public function getUrlAttribute(): string
    {
        return '/storage/'.$this->path;
    }
}
