<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        mt_srand(2026);
        $password = Hash::make('password');

        User::create(['name' => 'Administrador', 'email' => 'admin@tienda.test', 'password' => $password, 'role' => 'admin', 'phone' => '55 1000 0001']);
        User::create(['name' => 'Laura Méndez', 'email' => 'empleado@tienda.test', 'password' => $password, 'role' => 'empleado', 'phone' => '55 1000 0002']);

        $customers = collect([
            ['Carlos Ramírez', 'cliente@tienda.test'], ['Ana Torres', 'ana.torres@correo.mx'], ['Miguel Herrera', 'miguel.h@correo.mx'],
            ['Sofía Castillo', 'sofia.c@correo.mx'], ['Diego Navarro', 'diego.n@correo.mx'], ['Valeria Ruiz', 'vale.ruiz@correo.mx'],
            ['Jorge Salinas', 'jsalinas@correo.mx'], ['Fernanda López', 'fer.lopez@correo.mx'], ['Ricardo Vega', 'rvega@correo.mx'],
            ['Paola Gutiérrez', 'paola.g@correo.mx'],
        ])->map(fn ($c, $i) => User::create([
            'name' => $c[0], 'email' => $c[1], 'password' => $password, 'role' => 'cliente',
            'phone' => '55 2'.str_pad((string) ($i * 137 % 1000), 3, '0').' '.str_pad((string) ($i * 4211 % 10000), 4, '0'),
            'created_at' => now()->subDays(80 - $i * 7),
        ]));

        $categories = collect([
            ['Calzado', 'mdi-shoe-sneaker', '#FF5A1F', 'Tenis para correr, entrenar y jugar'],
            ['Ropa', 'mdi-tshirt-crew', '#2563EB', 'Playeras, shorts, leggings y chamarras'],
            ['Balones', 'mdi-soccer', '#16A34A', 'Fútbol, básquetbol y voleibol'],
            ['Fitness', 'mdi-dumbbell', '#9333EA', 'Pesas, ligas y equipo para entrenar en casa'],
            ['Ciclismo', 'mdi-bike', '#0891B2', 'Cascos, guantes y accesorios para rodar'],
            ['Natación', 'mdi-swim', '#0EA5E9', 'Goggles, gorras y trajes de baño'],
            ['Raqueta', 'mdi-tennis', '#CA8A04', 'Tenis, pádel y bádminton'],
            ['Accesorios', 'mdi-bag-personal', '#DB2777', 'Mochilas, botellas, gorras y más'],
        ])->mapWithKeys(fn ($c, $i) => [$c[0] => Category::create([
            'name' => $c[0], 'slug' => Str::slug($c[0]), 'icon' => $c[1], 'color' => $c[2], 'description' => $c[3], 'sort_order' => $i,
        ])]);

        $brands = collect(['Velox', 'Atlas Sport', 'Kinetik', 'Andes Pro', 'Marea', 'Trueno', 'Zenit'])
            ->mapWithKeys(fn ($b) => [$b => Brand::create(['name' => $b, 'slug' => Str::slug($b)])]);

        $shoeSizes = ['24', '25', '25.5', '26', '26.5', '27', '28', '29'];
        $clothSizes = ['CH', 'M', 'G', 'XG'];

        // [nombre, categoría, marca, deporte, género, precio, precio anterior, destacado, tallas, colores]
        $catalog = [
            ['Tenis Velox Air Run 3', 'Calzado', 'Velox', 'Running', 'hombre', 2199, 2599, true, $shoeSizes, ['Negro', 'Azul']],
            ['Tenis Velox Air Run 3 Mujer', 'Calzado', 'Velox', 'Running', 'mujer', 2199, null, true, ['22', '23', '23.5', '24', '25', '26'], ['Rosa', 'Blanco']],
            ['Tenis Kinetik Trail Pro', 'Calzado', 'Kinetik', 'Trail', 'unisex', 2799, null, true, $shoeSizes, ['Verde olivo']],
            ['Tenis Atlas Court Classic', 'Calzado', 'Atlas Sport', 'Tenis', 'unisex', 1599, 1899, false, $shoeSizes, ['Blanco']],
            ['Tachos Trueno Strike FG', 'Calzado', 'Trueno', 'Fútbol', 'hombre', 1899, null, true, $shoeSizes, ['Naranja', 'Negro']],
            ['Tachos Trueno Strike Junior', 'Calzado', 'Trueno', 'Fútbol', 'ninos', 899, 1099, false, ['18', '19', '20', '21', '22'], ['Naranja']],
            ['Tenis Zenit Cross Trainer', 'Calzado', 'Zenit', 'Entrenamiento', 'mujer', 1749, null, false, ['22', '23', '24', '25', '26'], ['Gris', 'Lila']],
            ['Tenis Andes Hoops Elevate', 'Calzado', 'Andes Pro', 'Básquetbol', 'hombre', 2499, 2999, true, $shoeSizes, ['Rojo']],
            ['Playera Velox DryFit', 'Ropa', 'Velox', 'Running', 'hombre', 449, null, false, $clothSizes, ['Negro', 'Blanco', 'Azul']],
            ['Playera Velox DryFit Mujer', 'Ropa', 'Velox', 'Running', 'mujer', 449, 549, false, $clothSizes, ['Coral', 'Negro']],
            ['Short Kinetik 2 en 1', 'Ropa', 'Kinetik', 'Running', 'hombre', 599, null, false, $clothSizes, ['Negro', 'Gris']],
            ['Leggings Zenit Sculpt', 'Ropa', 'Zenit', 'Yoga', 'mujer', 799, 999, true, $clothSizes, ['Negro', 'Vino']],
            ['Top deportivo Zenit Flow', 'Ropa', 'Zenit', 'Yoga', 'mujer', 549, null, false, $clothSizes, ['Negro', 'Menta']],
            ['Chamarra rompevientos Andes', 'Ropa', 'Andes Pro', 'Trail', 'unisex', 1299, 1599, true, $clothSizes, ['Amarillo', 'Negro']],
            ['Jersey local Trueno 26/27', 'Ropa', 'Trueno', 'Fútbol', 'hombre', 1199, null, true, $clothSizes, ['Verde']],
            ['Sudadera Atlas Club', 'Ropa', 'Atlas Sport', 'Entrenamiento', 'unisex', 899, null, false, $clothSizes, ['Gris jaspe', 'Marino']],
            ['Pants Kinetik Tech Fleece', 'Ropa', 'Kinetik', 'Entrenamiento', 'hombre', 999, 1199, false, $clothSizes, ['Negro']],
            ['Conjunto deportivo infantil Atlas', 'Ropa', 'Atlas Sport', 'Entrenamiento', 'ninos', 649, null, false, ['4', '6', '8', '10', '12'], ['Azul']],
            ['Balón Trueno Pro Match #5', 'Balones', 'Trueno', 'Fútbol', 'unisex', 899, null, true, ['5'], [null]],
            ['Balón Trueno Training #4', 'Balones', 'Trueno', 'Fútbol', 'ninos', 349, 449, false, ['4'], [null]],
            ['Balón Andes Hoops Indoor/Outdoor', 'Balones', 'Andes Pro', 'Básquetbol', 'unisex', 699, null, false, ['6', '7'], [null]],
            ['Balón Marea Beach Volley', 'Balones', 'Marea', 'Voleibol', 'unisex', 549, null, false, ['5'], [null]],
            ['Mancuernas hexagonales 2 × 5 kg', 'Fitness', 'Atlas Sport', 'Entrenamiento', 'unisex', 1099, 1299, true, [null], [null]],
            ['Kettlebell de hierro 12 kg', 'Fitness', 'Atlas Sport', 'Entrenamiento', 'unisex', 899, null, false, [null], [null]],
            ['Tapete de yoga Zenit 6 mm', 'Fitness', 'Zenit', 'Yoga', 'unisex', 599, 749, false, [null], ['Morado', 'Verde', 'Gris']],
            ['Set de ligas de resistencia (5)', 'Fitness', 'Kinetik', 'Entrenamiento', 'unisex', 399, null, false, [null], [null]],
            ['Cuerda para saltar con rodamientos', 'Fitness', 'Kinetik', 'Entrenamiento', 'unisex', 249, null, false, [null], [null]],
            ['Casco de ruta Velox Aero', 'Ciclismo', 'Velox', 'Ciclismo', 'unisex', 1499, 1799, true, ['S', 'M', 'L'], ['Blanco', 'Negro']],
            ['Guantes de ciclismo Andes Grip', 'Ciclismo', 'Andes Pro', 'Ciclismo', 'unisex', 399, null, false, ['S', 'M', 'L'], ['Negro']],
            ['Luz delantera LED recargable', 'Ciclismo', 'Andes Pro', 'Ciclismo', 'unisex', 459, null, false, [null], [null]],
            ['Goggles Marea Clear Vision', 'Natación', 'Marea', 'Natación', 'unisex', 329, 399, false, [null], ['Azul', 'Transparente']],
            ['Gorra de natación de silicón', 'Natación', 'Marea', 'Natación', 'unisex', 179, null, false, [null], ['Negro', 'Rosa', 'Azul']],
            ['Traje de baño Marea Competition', 'Natación', 'Marea', 'Natación', 'mujer', 899, null, false, ['30', '32', '34', '36'], ['Azul marino']],
            ['Raqueta de tenis Atlas Power 100', 'Raqueta', 'Atlas Sport', 'Tenis', 'unisex', 2299, 2699, true, ['G2', 'G3'], [null]],
            ['Pala de pádel Trueno Carbon', 'Raqueta', 'Trueno', 'Pádel', 'unisex', 2899, null, false, [null], [null]],
            ['Tubo de pelotas de tenis (3)', 'Raqueta', 'Atlas Sport', 'Tenis', 'unisex', 189, null, false, [null], [null]],
            ['Mochila Kinetik Gym 30 L', 'Accesorios', 'Kinetik', 'Entrenamiento', 'unisex', 899, 1099, false, [null], ['Negro', 'Gris']],
            ['Botella térmica Andes 750 ml', 'Accesorios', 'Andes Pro', 'Trail', 'unisex', 449, null, false, [null], ['Acero', 'Negro', 'Verde']],
            ['Gorra Velox Running Cap', 'Accesorios', 'Velox', 'Running', 'unisex', 349, null, false, [null], ['Negro', 'Blanco']],
            ['Calcetas deportivas (3 pares)', 'Accesorios', 'Velox', 'Running', 'unisex', 249, null, false, ['CH', 'M', 'G'], ['Blanco']],
            ['Espinilleras Trueno Shield', 'Accesorios', 'Trueno', 'Fútbol', 'unisex', 299, null, false, ['S', 'M', 'L'], [null]],
        ];

        $descriptions = [
            'Calzado' => "Diseñado para darte amortiguación y respuesta en cada paso. Parte superior de malla transpirable, plantilla acolchada y suela con excelente tracción.\n\n• Malla ligera y transpirable\n• Amortiguación de espuma de alto rebote\n• Suela de hule resistente",
            'Ropa' => "Prenda técnica que absorbe el sudor y seca rápido para que te mantengas fresco durante el entrenamiento.\n\n• Tela elástica en 4 direcciones\n• Costuras planas que evitan rozaduras\n• Detalles reflejantes",
            'Balones' => "Construcción duradera con excelente agarre y vuelo estable. Ideal para entrenamientos y partidos.\n\n• Cámara de butilo que retiene el aire\n• Costura reforzada",
            'Fitness' => "Equipo resistente para entrenar en casa o en el gimnasio. Fácil de guardar y de usar.\n\n• Materiales de alta resistencia\n• Agarre antiderrapante",
            'Ciclismo' => "Accesorio pensado para rodar con seguridad y comodidad en carretera o montaña.\n\n• Ligero y resistente\n• Ajuste cómodo",
            'Natación' => "Diseñado para el agua: cómodo, resistente al cloro y con ajuste seguro.\n\n• Material resistente al cloro\n• Ajuste hidrodinámico",
            'Raqueta' => "Control y potencia para tu juego. Balance pensado para jugadores de nivel intermedio a avanzado.\n\n• Marco ligero\n• Excelente control",
            'Accesorios' => "El complemento ideal para tu rutina deportiva. Práctico, resistente y con estilo.",
        ];

        $products = collect($catalog)->map(function ($p, $i) use ($categories, $brands, $descriptions) {
            [$name, $cat, $brand, $sport, $gender, $price, $compare, $featured, $sizes, $colors] = $p;
            $product = Product::create([
                'category_id' => $categories[$cat]->id,
                'brand_id' => $brands[$brand]->id,
                'name' => $name,
                'slug' => Str::slug($name),
                'sku' => 'TD-'.str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT),
                'description' => $descriptions[$cat],
                'price' => $price,
                'compare_price' => $compare,
                'sport' => $sport,
                'gender' => $gender,
                'is_featured' => $featured,
                'created_at' => now()->subDays(90 - $i * 2),
            ]);
            foreach ($colors as $color) {
                foreach ($sizes as $size) {
                    $r = mt_rand(0, 100);
                    $product->variants()->create(['size' => $size, 'color' => $color, 'stock' => $r < 8 ? 0 : ($r < 18 ? mt_rand(1, 3) : mt_rand(4, 25))]);
                }
            }
            return $product->load('variants');
        });

        Coupon::create(['code' => 'BIENVENIDA10', 'type' => 'percent', 'value' => 10, 'min_total' => 0]);
        Coupon::create(['code' => 'RUNNER200', 'type' => 'fixed', 'value' => 200, 'min_total' => 1500, 'expires_at' => now()->addMonths(2)]);
        Coupon::create(['code' => 'VERANO25', 'type' => 'percent', 'value' => 25, 'min_total' => 2000, 'expires_at' => now()->subDays(10), 'is_active' => false]);

        // Pedidos de los últimos 60 días para que el panel tenga historia
        $streets = ['Av. Reforma 222', 'Calle Morelos 45', 'Av. Juárez 1010', 'Insurgentes Sur 890', 'Calle Hidalgo 12 int. 3', 'Blvd. Kukulcán km 9'];
        $cities = [['Ciudad de México', 'CDMX', '06600'], ['Guadalajara', 'Jalisco', '44100'], ['Monterrey', 'Nuevo León', '64000'], ['Puebla', 'Puebla', '72000'], ['Querétaro', 'Querétaro', '76000'], ['Mérida', 'Yucatán', '97000']];
        for ($n = 0; $n < 70; $n++) {
            $daysAgo = (int) floor(60 * (mt_rand(0, 1000) / 1000) ** 1.4);
            $at = now()->subDays($daysAgo)->setTime(mt_rand(8, 22), mt_rand(0, 59));
            $customer = mt_rand(0, 100) < 75 ? $customers->random() : null;
            $lines = $products->random(mt_rand(1, 3))->map(function ($p) {
                $v = $p->variants->random();
                $qty = mt_rand(1, 100) < 80 ? 1 : 2;
                return ['p' => $p, 'v' => $v, 'qty' => $qty, 'total' => $p->price * $qty];
            });
            $subtotal = $lines->sum('total');
            $shipping = $subtotal >= 1499 ? 0 : 149;
            $status = match (true) {
                $daysAgo <= 1 => ['pendiente', 'pagado'][mt_rand(0, 1)],
                $daysAgo <= 5 => ['pagado', 'enviado', 'enviado', 'pendiente'][mt_rand(0, 3)],
                default => mt_rand(0, 100) < 8 ? 'cancelado' : 'entregado',
            };
            $city = $cities[array_rand($cities)];
            $name = $customer?->name ?? ['Luis Ortega', 'María José Pérez', 'Andrés Cruz', 'Daniela Flores'][mt_rand(0, 3)];
            $order = Order::create([
                'user_id' => $customer?->id,
                'token' => Str::random(32),
                'customer_name' => $name,
                'email' => $customer?->email ?? Str::slug($name, '.').'@correo.mx',
                'phone' => $customer?->phone ?? '55 3000 '.mt_rand(1000, 9999),
                'street' => $streets[array_rand($streets)],
                'city' => $city[0], 'state' => $city[1], 'zip' => $city[2],
                'subtotal' => $subtotal, 'discount' => 0, 'shipping' => $shipping, 'total' => $subtotal + $shipping,
                'payment_method' => ['tarjeta', 'tarjeta', 'tarjeta', 'transferencia', 'contra_entrega'][mt_rand(0, 4)],
                'status' => $status,
                'tracking_number' => in_array($status, ['enviado', 'entregado']) ? 'MX'.mt_rand(100000000, 999999999) : null,
                'created_at' => $at, 'updated_at' => $at,
            ]);
            foreach ($lines as $l) {
                $order->items()->create([
                    'product_id' => $l['p']->id, 'variant_id' => $l['v']->id, 'product_name' => $l['p']->name,
                    'variant_label' => $l['v']->label, 'price' => $l['p']->price, 'qty' => $l['qty'], 'total' => $l['total'],
                ]);
                if ($status !== 'cancelado') $l['p']->increment('sold_count', $l['qty']);
            }
        }

        // Fotos de los productos (database/seeders/photos)
        $this->call(ProductPhotoSeeder::class);
    }
}
