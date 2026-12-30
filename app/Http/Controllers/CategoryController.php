<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CategoryController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Categories', [
            'categories' => Category::withCount('products')->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Category::create($this->data($request));

        return back()->with('status', 'Category created.');
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $category->update($this->data($request, $category));

        return back()->with('status', 'Category saved.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        if ($category->products()->exists()) {
            return back()->withErrors(['category' => 'Move the products of this category before deleting it.']);
        }
        $category->delete();

        return back()->with('status', 'Category deleted.');
    }

    private function data(Request $request, ?Category $category = null): array
    {
        return $request->validate(['name' => ['required', 'string', 'max:80', Rule::unique('categories')->ignore($category)]]);
    }
}
