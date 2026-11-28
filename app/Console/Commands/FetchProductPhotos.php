<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

/**
 * Fotos con licencia libre (Wikimedia Commons) para el catálogo de ejemplo.
 * Solo licencias que permiten uso comercial con atribución: CC BY, CC BY-SA, CC0 y dominio público.
 *
 * Paso 1: `php artisan tienda:fotos --candidates=10`  → descarga candidatas a database/seeders/photos/_candidates
 * Paso 2: `php artisan tienda:fotos --pick=seleccion.json` → copia las elegidas ({"slug": [3, 7], ...})
 *          a database/seeders/photos/{slug}-N.jpg con su crédito en credits.json
 * Paso 3: `php artisan db:seed --class=ProductPhotoSeeder` → las asigna a los productos
 */
class FetchProductPhotos extends Command
{
    protected $signature = 'tienda:fotos
        {--candidates=10 : Candidatas a descargar por producto}
        {--only= : Solo estos slugs (separados por coma)}
        {--pick= : JSON con la selección {"slug": [n, n]} para copiar las elegidas}';

    protected $description = 'Descarga fotos candidatas con licencia Creative Commons y aplica la selección';

    /** Búsquedas (en inglés, hay más resultados) por producto del catálogo de ejemplo. */
    public const QUERIES = [
        'tenis-velox-air-run-3' => 'running shoe',
        'tenis-velox-air-run-3-mujer' => 'running shoes pink',
        'tenis-kinetik-trail-pro' => 'trail running shoe',
        'tenis-atlas-court-classic' => 'white sneakers',
        'tachos-trueno-strike-fg' => 'football boots',
        'tachos-trueno-strike-junior' => 'soccer cleats',
        'tenis-zenit-cross-trainer' => 'sneakers',
        'tenis-andes-hoops-elevate' => 'basketball sneakers',
        'playera-velox-dryfit' => 'sports shirt',
        'playera-velox-dryfit-mujer' => 'running top women',
        'short-kinetik-2-en-1' => 'sport shorts',
        'leggings-zenit-sculpt' => 'leggings',
        'top-deportivo-zenit-flow' => 'sports bra',
        'chamarra-rompevientos-andes' => 'windbreaker jacket',
        'jersey-local-trueno-2627' => 'football shirt',
        'sudadera-atlas-club' => 'hoodie',
        'pants-kinetik-tech-fleece' => 'sweatpants',
        'conjunto-deportivo-infantil-atlas' => 'tracksuit',
        'balon-trueno-pro-match-5' => 'soccer ball',
        'balon-trueno-training-4' => 'football ball',
        'balon-andes-hoops-indooroutdoor' => 'basketball ball',
        'balon-marea-beach-volley' => 'volleyball ball',
        'mancuernas-hexagonales-2-5-kg' => 'dumbbell',
        'kettlebell-de-hierro-12-kg' => 'kettlebell',
        'tapete-de-yoga-zenit-6-mm' => 'yoga mat',
        'set-de-ligas-de-resistencia-5' => 'resistance band',
        'cuerda-para-saltar-con-rodamientos' => 'skipping rope',
        'casco-de-ruta-velox-aero' => 'cycling helmet',
        'guantes-de-ciclismo-andes-grip' => 'cycling glove',
        'luz-delantera-led-recargable' => 'bicycle headlight',
        'goggles-marea-clear-vision' => 'swim goggles',
        'gorra-de-natacion-de-silicon' => 'swim cap silicone',
        'traje-de-bano-marea-competition' => 'swimsuit',
        'raqueta-de-tenis-atlas-power-100' => 'tennis racquet',
        'pala-de-padel-trueno-carbon' => 'padel racket',
        'tubo-de-pelotas-de-tenis-3' => 'tennis balls',
        'mochila-kinetik-gym-30-l' => 'backpack',
        'botella-termica-andes-750-ml' => 'water bottle',
        'gorra-velox-running-cap' => 'baseball cap',
        'calcetas-deportivas-3-pares' => 'socks',
        'espinilleras-trueno-shield' => 'shin guard',
    ];

    

    public function handle(): int
    {
        if (! function_exists('imagecreatefromstring')) {
            $this->error('Se necesita la extensión GD de PHP.');
            return self::FAILURE;
        }
        return $this->option('pick') ? $this->pick($this->option('pick')) : $this->candidates();
    }

    private function candidates(): int
    {
        $dir = database_path('seeders/photos/_candidates');
        if (! is_dir($dir)) mkdir($dir, 0755, true);
        $metaFile = "$dir/candidates.json";
        $meta = is_file($metaFile) ? json_decode(file_get_contents($metaFile), true) : [];
        $n = max(1, (int) $this->option('candidates'));
        $only = array_filter(explode(',', (string) $this->option('only')));

        foreach (self::QUERIES as $slug => $query) {
            if ($only && ! in_array($slug, $only, true)) continue;
            $saved = 0;
            foreach ($this->search($query) as $r) {
                if ($saved >= $n) break;
                $file = "$slug-c".($saved + 1).'.jpg';
                if ($this->download($r['url'], "$dir/$file")) {
                    $meta[$file] = ['title' => $r['title'], 'creator' => $r['creator'], 'license' => $r['license'], 'source' => $r['source']];
                    $saved++;
                }
            }
            $this->line(($saved ? '✓' : '✗')." $slug ($query): $saved");
            file_put_contents($metaFile, json_encode($meta, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            sleep(1); // no saturar la API pública
        }
        return self::SUCCESS;
    }

    private function pick(string $file): int
    {
        $sel = json_decode((string) @file_get_contents($file), true);
        if (! is_array($sel)) {
            $this->error("No se pudo leer $file");
            return self::FAILURE;
        }
        $cand = database_path('seeders/photos/_candidates');
        $meta = json_decode((string) @file_get_contents("$cand/candidates.json"), true) ?: [];
        $dir = database_path('seeders/photos');
        $creditsFile = "$dir/credits.json";
        $credits = is_file($creditsFile) ? json_decode(file_get_contents($creditsFile), true) : [];

        foreach ($sel as $slug => $nums) {
            foreach (array_filter(glob("$dir/$slug-*.jpg"), fn ($f) => preg_match("/^".preg_quote($slug, "/").'-\d+\.jpg$/', basename($f))) as $old) {
                unset($credits[basename($old)]);
                unlink($old);
            }
            foreach (array_values($nums) as $i => $num) {
                $src = "$cand/$slug-c$num.jpg";
                if (! is_file($src)) { $this->warn("Falta $src"); continue; }
                $dst = "$slug-".($i + 1).'.jpg';
                copy($src, "$dir/$dst");
                $credits[$dst] = $meta["$slug-c$num.jpg"] ?? null;
            }
            $this->line("✓ $slug: ".count($nums));
        }
        ksort($credits);
        file_put_contents($creditsFile, json_encode($credits, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        return self::SUCCESS;
    }

    /**
     * Busca en Wikimedia Commons. Devuelve [url de miniatura 800 px, título, autor, licencia, página de origen].
     * Licencias aceptadas: CC BY, CC BY-SA (las fotos recortadas quedan bajo la misma licencia), CC0 y dominio público.
     */
    private function search(string $query): array
    {
        $res = Http::connectTimeout(8)->timeout(30)->withUserAgent(self::UA)->get('https://commons.wikimedia.org/w/api.php', [
            'action' => 'query',
            'format' => 'json',
            'generator' => 'search',
            'gsrsearch' => "$query filetype:bitmap",
            'gsrnamespace' => 6,
            'gsrlimit' => 30,
            'prop' => 'imageinfo',
            'iiprop' => 'url|size|extmetadata',
            'iiurlwidth' => 800,
            'iiextmetadatafilter' => 'LicenseShortName|Artist|ObjectName',
        ]);
        if (! $res->ok()) {
            $this->warn("  Commons respondió {$res->status()} para «{$query}»");
            return [];
        }

        return collect($res->json('query.pages', []))
            ->sortBy('index')
            ->map(function ($p) {
                $i = $p['imageinfo'][0] ?? [];
                $m = $i['extmetadata'] ?? [];
                $license = trim($m['LicenseShortName']['value'] ?? '');
                return [
                    'url' => $i['thumburl'] ?? null,
                    'width' => $i['width'] ?? 0,
                    'height' => $i['height'] ?? 0,
                    'title' => trim(strip_tags($m['ObjectName']['value'] ?? $p['title'] ?? '')),
                    'creator' => trim(html_entity_decode(strip_tags($m['Artist']['value'] ?? ''))) ?: 'Autor desconocido',
                    'license' => preg_match('/^public domain|^pd/i', $license) ? 'Dominio público' : $license,
                    'source' => $i['descriptionurl'] ?? null,
                ];
            })
            ->filter(fn ($r) => $r['url'] && $r['width'] >= 500 && $r['height'] >= 500)
            ->filter(fn ($r) => preg_match('/^(CC BY(-SA)? [0-9.]+|CC0|Dominio público)$/i', $r['license']))
            ->values()->all();
    }

    private const UA = 'tienda-deportiva-demo/1.0 (proyecto educativo; Laravel)';

    /** Descarga, comprueba que sea imagen y la deja cuadrada (máx. 900 px) en JPG. */
    private function download(string $url, string $target): bool
    {
        try {
            $res = Http::connectTimeout(8)->timeout(20)->withUserAgent(self::UA)->get($url);
            if (! $res->ok() || strlen($res->body()) > 15_000_000) return false;
            $info = @getimagesizefromstring($res->body());
            if (! $info || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) return false;
            $src = @imagecreatefromstring($res->body());
            if (! $src) return false;

            $w = imagesx($src);
            $h = imagesy($src);
            $side = min($w, $h);
            $size = min(900, $side);
            $dst = imagecreatetruecolor($size, $size);
            imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
            imagecopyresampled($dst, $src, 0, 0, (int) (($w - $side) / 2), (int) (($h - $side) / 2), $size, $size, $side, $side);
            return imagejpeg($dst, $target, 85);
        } catch (\Throwable $e) {
            $this->warn('  No se pudo descargar: '.$e->getMessage());
            return false;
        }
    }
}
