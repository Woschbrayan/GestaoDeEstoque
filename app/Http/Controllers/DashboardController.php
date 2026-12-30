<?php

namespace App\Http\Controllers;

use App\Http\Resources\MovementResource;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Models\StockMovement;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('Dashboard', [
            'totals' => [
                'products' => Product::active()->count(),
                'low' => Product::low()->count(),
                'valueCents' => (int) Product::active()->selectRaw('sum(stock * cost_cents) as total')->value('total'),
                'movementsToday' => StockMovement::where('created_at', '>=', now()->startOfDay())->count(),
            ],
            'low' => ProductResource::collection(Product::low()->with('category')->orderByRaw('stock * 1.0 / min_stock')->orderBy('name')->limit(8)->get())->resolve(),
            'recent' => MovementResource::collection(StockMovement::with(['product', 'user'])->latest('id')->limit(8)->get())->resolve(),
        ]);
    }
}
