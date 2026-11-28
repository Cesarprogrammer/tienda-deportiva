<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $f = $request->validate([
            'q' => 'nullable|string|max:100',
            'category_id' => 'nullable|integer',
            'brand_id' => 'nullable|integer',
            'status' => 'nullable|in:active,inactive,featured,low,out',
            'sort' => 'nullable|string|max:30',
            'desc' => 'nullable|boolean',
            'per_page' => 'nullable|integer|min:5|max:100',
        ]);

        $q = Product::query()
            ->with(['images', 'category:id,name,color,icon', 'brand:id,name'])
            ->withSum('variants as stock', 'stock')
            ->withCount('variants')
            ->when($f['q'] ?? null, fn ($q, $t) => $q->where(fn ($w) => $w->where('name', 'like', "%$t%")->orWhere('sku', 'like', "%$t%")))
            ->when($f['category_id'] ?? null, fn ($q, $c) => $q->where('category_id', $c))
            ->when($f['brand_id'] ?? null, fn ($q, $b) => $q->where('brand_id', $b));

        match ($f['status'] ?? null) {
            'active' => $q->where('is_active', true),
            'inactive' => $q->where('is_active', false),
            'featured' => $q->where('is_featured', true),
            'low' => $q->whereHas('variants', fn ($v) => $v->whereBetween('stock', [1, 3])),
            'out' => $q->whereDoesntHave('variants', fn ($v) => $v->where('stock', '>', 0)),
            default => null,
        };

        $sort = in_array($f['sort'] ?? null, ['name', 'price', 'stock', 'sold_count', 'created_at'], true) ? $f['sort'] : 'id';
        $q->orderBy($sort, ($f['desc'] ?? ($sort === 'id')) ? 'desc' : 'asc');

        return $q->paginate($f['per_page'] ?? 15);
    }

    public function show(Product $product)
    {
        return $product->load('images', 'variants', 'category:id,name', 'brand:id,name');
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $product = DB::transaction(function () use ($data) {
            $product = Product::create($data + ['slug' => $this->uniqueSlug($data['name'])]);
            $this->syncVariants($product, $data['variants']);
            return $product;
        });
        return response()->json($product->load('images', 'variants'), 201);
    }

    public function update(Request $request, Product $product)
    {
        $data = $this->validated($request, $product);
        DB::transaction(function () use ($product, $data) {
            if ($product->name !== $data['name']) $data['slug'] = $this->uniqueSlug($data['name'], $product->id);
            $product->update($data);
            $this->syncVariants($product, $data['variants']);
        });
        return $product->fresh()->load('images', 'variants');
    }

    /** Cambios rápidos desde la tabla (activo / destacado). */
    public function toggle(Request $request, Product $product)
    {
        $data = $request->validate(['field' => 'required|in:is_active,is_featured']);
        $product->update([$data['field'] => ! $product->{$data['field']}]);
        return $product;
    }

    public function destroy(Product $product)
    {
        // Borrado lógico: los pedidos anteriores conservan la referencia
        $product->update(['is_active' => false]);
        $product->delete();
        return response()->noContent();
    }

    public function uploadImages(Request $request, Product $product)
    {
        $request->validate([
            'images' => 'required|array|max:10',
            'images.*' => 'image|mimes:jpg,jpeg,png,webp|max:4096',
        ], [], ['images.*' => 'imagen']);

        $next = (int) $product->images()->max('sort_order') + 1;
        foreach ($request->file('images') as $file) {
            $product->images()->create(['path' => $file->store("products/{$product->id}", 'public'), 'sort_order' => $next++]);
        }
        return $product->images()->get();
    }

    public function sortImages(Request $request, Product $product)
    {
        $data = $request->validate(['ids' => 'required|array', 'ids.*' => 'integer']);
        foreach ($data['ids'] as $i => $id) {
            $product->images()->whereKey($id)->update(['sort_order' => $i]);
        }
        return $product->images()->get();
    }

    public function destroyImage(Product $product, ProductImage $image)
    {
        abort_unless($image->product_id === $product->id, 404);
        Storage::disk('public')->delete($image->path);
        $image->delete();
        return response()->noContent();
    }

    private function validated(Request $request, ?Product $product = null): array
    {
        return $request->validate([
            'name' => 'required|string|max:150',
            'category_id' => 'required|exists:categories,id',
            'brand_id' => 'nullable|exists:brands,id',
            'sku' => 'nullable|string|max:60',
            'description' => 'nullable|string|max:5000',
            'price' => 'required|numeric|min:0|max:999999',
            'compare_price' => 'nullable|numeric|gt:price|max:999999',
            'sport' => 'nullable|string|max:40',
            'gender' => ['required', Rule::in(Product::GENDERS)],
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
            'variants' => 'required|array|min:1|max:60',
            'variants.*.id' => 'nullable|integer',
            'variants.*.size' => 'nullable|string|max:20',
            'variants.*.color' => 'nullable|string|max:40',
            'variants.*.sku' => 'nullable|string|max:60',
            'variants.*.stock' => 'required|integer|min:0|max:99999',
        ], [
            'compare_price.gt' => 'El precio anterior debe ser mayor que el precio de venta.',
            'variants.required' => 'Agrega al menos una talla o variante.',
        ], [
            'name' => 'nombre', 'category_id' => 'categoría', 'price' => 'precio', 'gender' => 'género',
            'variants.*.stock' => 'existencia',
        ]);
    }

    private function syncVariants(Product $product, array $variants): void
    {
        $keep = [];
        foreach ($variants as $v) {
            $attrs = ['size' => $v['size'] ?? null, 'color' => $v['color'] ?? null, 'sku' => $v['sku'] ?? null, 'stock' => $v['stock']];
            $model = ! empty($v['id']) ? $product->variants()->find($v['id']) : null;
            $model ? $model->update($attrs) : $model = $product->variants()->create($attrs);
            $keep[] = $model->id;
        }
        $product->variants()->whereNotIn('id', $keep)->delete();
    }

    private function uniqueSlug(string $name, ?int $ignore = null): string
    {
        $base = Str::slug($name) ?: 'producto';
        $slug = $base;
        $i = 2;
        while (Product::withTrashed()->where('slug', $slug)->when($ignore, fn ($q) => $q->whereKeyNot($ignore))->exists()) {
            $slug = $base.'-'.$i++;
        }
        return $slug;
    }
}
