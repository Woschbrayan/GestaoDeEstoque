<?php

namespace App\Models;

use App\Enums\MovementType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/** Ledger entry. Mistakes are fixed with a new movement, never by editing an old one. */
class StockMovement extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = [];

    protected static function booted(): void
    {
        $refuse = fn () => throw new LogicException('Stock movements cannot be changed or deleted.');
        static::updating($refuse);
        static::deleting($refuse);
    }

    protected function casts(): array
    {
        return ['type' => MovementType::class, 'quantity' => 'integer', 'balance_after' => 'integer', 'created_at' => 'datetime'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
