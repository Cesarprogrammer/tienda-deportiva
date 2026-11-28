<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    public $timestamps = false;
    public $incrementing = false;
    protected $primaryKey = 'key';
    protected $keyType = 'string';
    protected $fillable = ['key', 'value'];

    public const DEFAULTS = [
        'store_name' => 'Tienda Deportiva',
        'tagline' => 'Equípate para ganar',
        'email' => 'hola@tiendadeportiva.mx',
        'phone' => '55 1234 5678',
        'whatsapp' => '',
        'address' => 'Av. Insurgentes Sur 1234, CDMX',
        'shipping_cost' => '149',
        'free_shipping_from' => '1499',
        'hero_title' => 'Supera tus límites',
        'hero_subtitle' => 'Calzado, ropa y equipo para cada deporte. Envío gratis en compras desde $1,499.',
        'announcement' => 'Envío gratis desde $1,499 · Cambios sin costo en 30 días',
        'bank_info' => 'BBVA · CLABE 012 180 0000 0000 0000 · Tienda Deportiva SA de CV',
    ];

    /** Todos los valores (los guardados sobre los de fábrica). */
    public static function values(): array
    {
        return Cache::rememberForever('settings', fn () => array_merge(
            self::DEFAULTS,
            self::query()->pluck('value', 'key')->all(),
        ));
    }

    public static function value(string $key): ?string
    {
        return self::values()[$key] ?? null;
    }

    public static function put(array $values): void
    {
        foreach ($values as $k => $v) {
            self::updateOrCreate(['key' => $k], ['value' => $v]);
        }
        Cache::forget('settings');
    }
}
