<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Asigna a cada producto las fotos de database/seeders/photos/{slug}-N.jpg
 * (descargadas con `php artisan tienda:fotos`). Reemplaza las fotos de ejemplo anteriores.
 */
class ProductPhotoSeeder extends Seeder
{
    public function run(): void
    {
        $dir = database_path('seeders/photos');
        if (! is_dir($dir)) return;
        $credits = is_file("$dir/credits.json") ? json_decode(file_get_contents("$dir/credits.json"), true) : [];
        $disk = Storage::disk('public');

        foreach (Product::all() as $product) {
            // Solo {slug}-N.jpg (evita que «producto-1» tome las de «producto-mujer-1»)
            $files = array_filter(glob("$dir/{$product->slug}-*.jpg"), fn ($f) => preg_match("/^".preg_quote($product->slug, "/").'-\d+\.jpg$/', basename($f)));
            if (! $files) continue;
            natsort($files);

            // Solo se reemplazan las fotos de ejemplo (las que tienen crédito); las subidas a mano se respetan
            foreach ($product->images()->whereNotNull('credit')->get() as $old) {
                $disk->delete($old->path);
                $old->delete();
            }
            foreach (array_values($files) as $i => $file) {
                $name = basename($file);
                $path = "products/{$product->id}/{$name}";
                $disk->put($path, file_get_contents($file));
                $c = $credits[$name] ?? null;
                $product->images()->create([
                    'path' => $path,
                    'sort_order' => $i,
                    // Algunos autores escriben notas largas en Commons: solo la primera línea
                    'credit' => $c ? Str::limit(trim(strtok($c['creator'], "\n")), 120).' · '.$c['license'] : 'Foto de ejemplo',
                    'credit_url' => $c['source'] ?? null,
                ]);
            }
        }
    }
}
