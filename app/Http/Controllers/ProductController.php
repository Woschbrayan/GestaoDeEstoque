<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProductRequest;
use App\Http\Resources\MovementResource;
use App\Http\Resources\ProductResource;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'integer'],
            'show' => ['nullable', 'in:low,archived'],
        ]);
        $show = $filters['show'] ?? null;

        $products = Product::with('category')
            ->search($filters['search'] ?? null)
            ->when($filters['category'] ?? null, fn ($query, $id) => $query->where('category_id', $id))
            ->when($show === null, fn ($query) => $query->active())
            ->when($show === 'low', fn ($query) => $query->low())
            ->when($show === 'archived', fn ($query) => $query->whereNotNull('archived_at'))
            ->orderBy('name')->orderBy('id')
            ->paginate(20)->withQueryString();

        return Inertia::render('Products/Index', [
            'products' => ProductResource::collection($products),
            'categories' => $this->categories(),
            'filters' => (object) array_filter($filters),
        ]);
    }

    public function show(Product $product): Response
    {
        return Inertia::render('Products/Show', [
            'product' => ProductResource::make($product->load('category')),
            'movements' => MovementResource::collection($product->movements()->with('user')->latest('id')->paginate(15)),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Products/Form', ['product' => null, 'categories' => $this->categories()]);
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        $product = Product::create($request->product());

        return redirect()->route('products.show', $product)->with('status', 'Product created.');
    }

    public function edit(Product $product): Response
    {
        return Inertia::render('Products/Form', ['product' => ProductResource::make($product->load('category')), 'categories' => $this->categories()]);
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        $product->update($request->product());

        return redirect()->route('products.show', $product)->with('status', 'Product saved.');
    }

    /** Products are archived, not deleted, because the ledger refers to them. */
    public function archive(Product $product): RedirectResponse
    {
        $archiving = $product->archived_at === null;
        if ($archiving && $product->stock > 0) {
            return back()->withErrors(['archive' => 'Issue the remaining stock before archiving this product.']);
        }
        $product->forceFill(['archived_at' => $archiving ? now() : null])->save();

        return back()->with('status', $archiving ? 'Product archived.' : 'Product restored.');
    }

    private function categories()
    {
        return Category::orderBy('name')->get(['id', 'name']);
    }
}
