<?php

namespace App\Actions;

use App\Enums\MovementType;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** The only place that changes a product's stock. */
class RecordMovement
{
    public const MAX_STOCK = 2_000_000_000;

    /**
     * `$amount` is the quantity received or issued or, for a count, the quantity found.
     * Repeating an idempotency key returns the first movement instead of a new one.
     */
    public function __invoke(User $user, int $productId, MovementType $type, int $amount, ?string $note = null, ?string $key = null): StockMovement
    {
        if ($key !== null && $existing = $this->findByKey($user, $key)) {
            return $this->sameRequest($existing, $productId, $type, $amount);
        }

        try {
            return DB::transaction(function () use ($user, $productId, $type, $amount, $note, $key) {
                // The lock makes simultaneous issues wait for each other, so stock never goes negative.
                $product = Product::query()->lockForUpdate()->findOrFail($productId);
                $change = match ($type) {
                    MovementType::Receipt => $amount,
                    MovementType::Issue => -$amount,
                    MovementType::Count => $amount - $product->stock,
                };
                $balance = $product->stock + $change;

                $error = match (true) {
                    $product->archived_at !== null => 'This product is archived.',
                    $amount < 0 || ($amount === 0 && $type !== MovementType::Count) => 'The quantity must be greater than zero.',
                    $balance < 0 => "Only {$product->stock} {$product->unit} in stock.",
                    $balance > self::MAX_STOCK => 'The resulting stock is too large.',
                    default => null,
                };
                if ($error) {
                    throw ValidationException::withMessages(['quantity' => $error]);
                }

                $movement = StockMovement::create([
                    'product_id' => $product->id,
                    'user_id' => $user->id,
                    'type' => $type,
                    'quantity' => $change,
                    'balance_after' => $balance,
                    'note' => $note,
                    'idempotency_key' => $key,
                ]);
                $product->forceFill(['stock' => $balance])->save();

                return $movement;
            });
        } catch (UniqueConstraintViolationException $e) {
            // Two requests with the same key arrived together: the other one won.
            $existing = $key === null ? null : $this->findByKey($user, $key);

            return $existing ? $this->sameRequest($existing, $productId, $type, $amount) : throw $e;
        }
    }

    private function findByKey(User $user, string $key): ?StockMovement
    {
        return StockMovement::query()->where('user_id', $user->id)->where('idempotency_key', $key)->first();
    }

    private function sameRequest(StockMovement $movement, int $productId, MovementType $type, int $amount): StockMovement
    {
        $previous = $movement->type === MovementType::Count ? $movement->balance_after : abs($movement->quantity);
        if ($movement->product_id !== $productId || $movement->type !== $type || $previous !== $amount) {
            throw ValidationException::withMessages(['idempotency_key' => 'This key was already used for a different movement.']);
        }

        return $movement;
    }
}
