<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CategoryController extends Controller
{
    public function index()
    {
        return Category::withCount('products')->orderBy('sort_order')->orderBy('name')->get();
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['sort_order'] ??= (int) Category::max('sort_order') + 1;
        return response()->json(Category::create($data), 201);
    }

    public function update(Request $request, Category $category)
    {
        $category->update($this->validated($request, $category));
        return $category;
    }

    public function destroy(Category $category)
    {
        if ($category->products()->withTrashed()->exists()) {
            throw ValidationException::withMessages(['category' => 'La categoría tiene productos. Muévelos a otra o desactívala.']);
        }
        $category->delete();
        return response()->noContent();
    }

    private function validated(Request $request, ?Category $category = null): array
    {
        $request->merge(['slug' => Str::slug($request->input('slug') ?: $request->input('name', ''))]);
        return $request->validate([
            'name' => 'required|string|max:80',
            'slug' => ['required', 'string', 'max:100', Rule::unique('categories')->ignore($category?->id)],
            'icon' => 'required|string|max:60',
            'color' => 'required|string|max:20',
            'description' => 'nullable|string|max:255',
            'sort_order' => 'nullable|integer|min:0',
            'is_active' => 'boolean',
        ], ['slug.unique' => 'Ya existe una categoría con ese nombre.'], ['name' => 'nombre']);
    }
}
