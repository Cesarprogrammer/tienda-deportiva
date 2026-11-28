<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class BrandController extends Controller
{
    public function index()
    {
        return Brand::withCount('products')->orderBy('name')->get();
    }

    public function store(Request $request)
    {
        return response()->json(Brand::create($this->validated($request)), 201);
    }

    public function update(Request $request, Brand $brand)
    {
        $brand->update($this->validated($request, $brand));
        return $brand;
    }

    public function destroy(Brand $brand)
    {
        $brand->delete(); // los productos quedan sin marca (nullOnDelete)
        return response()->noContent();
    }

    private function validated(Request $request, ?Brand $brand = null): array
    {
        $request->merge(['slug' => Str::slug($request->input('name', ''))]);
        return $request->validate([
            'name' => 'required|string|max:80',
            'slug' => ['required', Rule::unique('brands')->ignore($brand?->id)],
            'is_active' => 'boolean',
        ], ['slug.unique' => 'Esa marca ya existe.'], ['name' => 'nombre']);
    }
}
