<?php

namespace App\Http\Controllers\Api;

use App\Actions\RecordMovement;
use App\Http\Controllers\Controller;
use App\Http\Requests\MovementRequest;
use App\Http\Resources\MovementResource;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class StockController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'low' => ['nullable', 'boolean'],
            'per_page' => ['nullable', 'integer', 'between:1,100'],
        ]);

        return ProductResource::collection(
            Product::active()->with('category')
                ->search($filters['search'] ?? null)
                ->when($request->boolean('low'), fn ($query) => $query->low())
                ->orderBy('id')->paginate($filters['per_page'] ?? 50)->withQueryString()
        );
    }

    public function show(Product $product): ProductResource
    {
        return ProductResource::make($product->load('category'));
    }

    public function store(MovementRequest $request, Product $product, RecordMovement $record): JsonResponse
    {
        $request->merge(['idempotency_key' => $request->header('Idempotency-Key')]);
        $key = $request->validate(['idempotency_key' => ['required', 'string', 'max:80']])['idempotency_key'];

        $movement = $record($request->user(), $product->id, $request->type(), $request->integer('quantity'), $request->validated('note'), $key);

        return MovementResource::make($movement->load(['product', 'user']))
            ->response()->setStatusCode($movement->wasRecentlyCreated ? 201 : 200);
    }
}
