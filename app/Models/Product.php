<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use SoftDeletes;

    public const GENDERS = ['hombre', 'mujer', 'unisex', 'ninos'];

    protected $fillable = [
        'category_id', 'brand_id', 'name', 'slug', 'sku', 'description', 'price', 'compare_price',
        'sport', 'gender', 'is_featured', 'is_active',
    ];

    protected $casts = [
        'category_id' => 'integer', // SQL Server entrega los bigint como texto
        'brand_id' => 'integer',
        'price' => 'float',
        'compare_price' => 'float',
        'is_featured' => 'boolean',
        'is_active' => 'boolean',
        'sold_count' => 'integer',
        'stock' => 'integer',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order')->orderBy('id');
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)->orderBy('id');
    }

    public function scopeVisible(Builder $q): Builder
    {
        return $q->where('is_active', true)->whereHas('category', fn ($c) => $c->where('is_active', true));
    }

    /** Lo que necesita una tarjeta de producto: imágenes, categoría, marca y existencias totales. */
    public function scopeForCard(Builder $q): Builder
    {
        return $q->with(['images', 'category:id,name,slug,icon,color', 'brand:id,name,slug'])
            ->withSum('variants as stock', 'stock');
    }
}
