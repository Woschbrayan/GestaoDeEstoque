<?php

namespace App\Http\Controllers;

use App\Actions\RecordMovement;
use App\Enums\MovementType;
use App\Http\Requests\MovementRequest;
use App\Http\Resources\MovementResource;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class MovementController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate(['type' => ['nullable', Rule::enum(MovementType::class)]]);

        return Inertia::render('Movements', [
            'movements' => MovementResource::collection(
                StockMovement::with(['product', 'user'])
                    ->when($filters['type'] ?? null, fn ($query, $type) => $query->where('type', $type))
                    ->latest('id')->paginate(25)->withQueryString()
            ),
            'type' => $filters['type'] ?? '',
        ]);
    }

    public function store(MovementRequest $request, Product $product, RecordMovement $record): RedirectResponse
    {
        // The form sends a new key for each movement, so a double click is recorded once.
        $key = $request->validate(['key' => ['required', 'uuid']])['key'];
        $record($request->user(), $product->id, $request->type(), $request->integer('quantity'), $request->validated('note'), $key);

        return back()->with('status', 'Movement recorded.');
    }
}
