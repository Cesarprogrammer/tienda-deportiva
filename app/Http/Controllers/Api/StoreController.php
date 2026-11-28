<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Setting;
use App\Services\OrderService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** API pública de la tienda (no requiere sesión). */
class StoreController extends Controller
{
    /** Datos para el menú, el pie de página y los filtros. */
    public function meta()
    {
        $s = Setting::values();
        return [
            'settings' => collect($s)->except(['bank_info'])->all() + ['bank_info' => $s['bank_info']],
            'categories' => Category::where('is_active', true)->orderBy('sort_order')->orderBy('name')
                ->withCount(['products' => fn ($q) => $q->where('is_active', true)])
                ->get(['id', 'name', 'slug', 'icon', 'color', 'description']),
            'brands' => Brand::where('is_active', true)->orderBy('name')->get(['id', 'name', 'slug']),
        ];
    }

    public function home()
    {
        $base = fn () => Product::visible()->forCard();
        return [
            'featured' => $base()->where('is_featured', true)->latest('id')->take(8)->get(),
            'new' => $base()->latest('id')->take(8)->get(),
            'best' => $base()->orderByDesc('sold_count')->take(8)->get(),
            'sale' => $base()->whereNotNull('compare_price')->whereColumn('compare_price', '>', 'price')->latest('id')->take(8)->get(),
        ];
    }

    /** Catálogo con filtros, orden y facetas para el panel lateral. */
    public function products(Request $request)
    {
        $f = $request->validate([
            'q' => 'nullable|string|max:100',
            'slugs' => 'nullable|string|max:3000', // favoritos
            'category' => 'nullable|string|max:100',
            'brands' => 'nullable|string|max:300',
            'gender' => 'nullable|string|max:60',
            'sport' => 'nullable|string|max:60',
            'size' => 'nullable|string|max:20',
            'min' => 'nullable|numeric|min:0',
            'max' => 'nullable|numeric|min:0',
            'sale' => 'nullable|boolean',
            'sort' => 'nullable|in:relevance,newest,price_asc,price_desc,popular',
            'per_page' => 'nullable|integer|min:1|max:48',
        ]);

        // Base: búsqueda + categoría. Las facetas se calculan sobre esta base para que no se "vacíen" al filtrar.
        $base = Product::visible()
            ->when($f['q'] ?? null, function (Builder $q, $term) {
                $q->where(fn ($w) => $w->where('name', 'like', "%{$term}%")
                    ->orWhere('sport', 'like', "%{$term}%")
                    ->orWhere('description', 'like', "%{$term}%")
                    ->orWhereHas('brand', fn ($b) => $b->where('name', 'like', "%{$term}%"))
                    ->orWhereHas('category', fn ($c) => $c->where('name', 'like', "%{$term}%")));
            })
            ->when($f['category'] ?? null, fn ($q, $slug) => $q->whereHas('category', fn ($c) => $c->where('slug', $slug)))
            ->when($f['slugs'] ?? null, fn ($q, $s) => $q->whereIn('slug', array_slice(explode(',', $s), 0, 100)));

        $ids = (clone $base)->pluck('id');
        $facets = [
            'brands' => Brand::whereHas('products', fn ($p) => $p->whereIn('id', $ids))->orderBy('name')->get(['id', 'name', 'slug']),
            'sports' => Product::whereIn('id', $ids)->whereNotNull('sport')->distinct()->orderBy('sport')->pluck('sport'),
            'genders' => Product::whereIn('id', $ids)->distinct()->pluck('gender'),
            'sizes' => $this->sortSizes(ProductVariant::whereIn('product_id', $ids)->where('stock', '>', 0)->whereNotNull('size')->distinct()->pluck('size')),
            'price' => ['min' => (float) Product::whereIn('id', $ids)->min('price'), 'max' => (float) Product::whereIn('id', $ids)->max('price')],
        ];

        $query = (clone $base)->forCard()
            ->when($f['brands'] ?? null, fn ($q, $b) => $q->whereHas('brand', fn ($w) => $w->whereIn('slug', explode(',', $b))))
            ->when($f['gender'] ?? null, fn ($q, $g) => $q->whereIn('gender', explode(',', $g)))
            ->when($f['sport'] ?? null, fn ($q, $s) => $q->whereIn('sport', explode(',', $s)))
            ->when($f['size'] ?? null, fn ($q, $s) => $q->whereHas('variants', fn ($v) => $v->where('size', $s)->where('stock', '>', 0)))
            ->when(isset($f['min']), fn ($q) => $q->where('price', '>=', $f['min']))
            ->when(isset($f['max']), fn ($q) => $q->where('price', '<=', $f['max']))
            ->when($f['sale'] ?? false, fn ($q) => $q->whereNotNull('compare_price')->whereColumn('compare_price', '>', 'price'));

        match ($f['sort'] ?? 'relevance') {
            'newest' => $query->latest('id'),
            'price_asc' => $query->orderBy('price'),
            'price_desc' => $query->orderByDesc('price'),
            'popular' => $query->orderByDesc('sold_count'),
            default => $query->orderByDesc('is_featured')->orderByDesc('sold_count'),
        };
        $query->orderBy('id');

        return ['facets' => $facets] + $query->paginate($f['per_page'] ?? 12)->toArray();
    }

    public function product(string $slug)
    {
        $product = Product::visible()->forCard()->with('variants')->where('slug', $slug)->firstOrFail();
        $related = Product::visible()->forCard()
            ->where('category_id', $product->category_id)->whereKeyNot($product->id)
            ->orderByDesc('sold_count')->take(4)->get();

        return ['product' => $product, 'related' => $related];
    }

    /** Recalcula el carrito (precios, existencias, cupón y envío) sin crear el pedido. */
    public function quote(Request $request, OrderService $orders)
    {
        $data = $request->validate([
            'items' => 'present|array|max:50',
            'items.*.variant_id' => 'required|integer',
            'items.*.qty' => 'required|integer|min:1|max:99',
            'coupon_code' => 'nullable|string|max:40',
        ]);
        $q = $orders->quote($data['items'], $data['coupon_code'] ?? null);

        return [
            'items' => collect($q['lines'])->map(fn ($l) => [
                'variant_id' => $l['variant']->id, 'qty' => $l['qty'], 'price' => $l['price'], 'stock' => $l['variant']->stock,
            ])->values(),
            'problems' => $q['problems'],
            'coupon' => $q['coupon'] ? ['code' => $q['coupon']->code, 'type' => $q['coupon']->type, 'value' => $q['coupon']->value] : null,
            'coupon_error' => $q['coupon_error'],
            'subtotal' => $q['subtotal'],
            'discount' => $q['discount'],
            'shipping' => $q['shipping'],
            'total' => $q['total'],
        ];
    }

    /** Variantes actualizadas para refrescar el carrito guardado en el navegador. */
    public function variants(Request $request)
    {
        $ids = collect(explode(',', (string) $request->query('ids')))->filter(fn ($i) => ctype_digit($i))->take(50);
        return ProductVariant::whereIn('id', $ids)
            ->with(['product' => fn ($p) => $p->forCard()])
            ->get()
            ->filter(fn ($v) => $v->product?->is_active)
            ->values();
    }

    public function checkout(Request $request, OrderService $orders)
    {
        $data = $request->validate([
            'items' => 'required|array|min:1|max:50',
            'items.*.variant_id' => 'required|integer',
            'items.*.qty' => 'required|integer|min:1|max:99',
            'customer_name' => 'required|string|max:150',
            'email' => 'required|email|max:150',
            'phone' => 'required|string|max:30',
            'street' => 'required|string|max:200',
            'city' => 'required|string|max:100',
            'state' => 'required|string|max:100',
            'zip' => 'required|string|max:10',
            'notes' => 'nullable|string|max:500',
            'coupon_code' => 'nullable|string|max:40',
            'payment_method' => ['required', Rule::in(Order::PAYMENT_METHODS)],
        ], [], [
            'customer_name' => 'nombre', 'email' => 'correo', 'phone' => 'teléfono', 'street' => 'calle y número',
            'city' => 'ciudad', 'state' => 'estado', 'zip' => 'código postal', 'payment_method' => 'forma de pago',
        ]);

        // La sesión es opcional: si hay token, el pedido queda ligado a la cuenta
        $user = auth('sanctum')->user();
        $order = $orders->place($data, $user);

        return response()->json(['order' => $order->load('items'), 'token' => $order->token], 201);
    }

    /** Seguimiento de un pedido con el enlace privado (invitados). */
    public function order(string $token)
    {
        return Order::with('items.product.images', 'items.product.category:id,icon,color')->where('token', $token)->firstOrFail();
    }

    private function sortSizes($sizes)
    {
        $order = ['XS', 'CH', 'S', 'M', 'MD', 'L', 'G', 'XL', 'XG', 'XXL', 'XXG'];
        return $sizes->sort(function ($a, $b) use ($order) {
            $na = is_numeric($a); $nb = is_numeric($b);
            if ($na && $nb) return $a <=> $b;
            if ($na !== $nb) return $na ? 1 : -1;
            $ia = array_search(strtoupper($a), $order); $ib = array_search(strtoupper($b), $order);
            return ($ia === false ? 99 : $ia) <=> ($ib === false ? 99 : $ib) ?: strcmp($a, $b);
        })->values();
    }
}
